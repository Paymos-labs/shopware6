<?php

declare(strict_types=1);

use PaymosPayments\Service\InMemoryInvoiceStore;
use PaymosPayments\Service\Reconciler;

/**
 * The missed-webhook recovery path: re-pull open invoices and re-apply them
 * through the SAME mapper (so AmountGuard + roll-back guard still apply), while
 * skipping the signature reverse-verify (the GET is already authenticated) and
 * respecting the grace window + terminal-status skip.
 */

function sw_reconcile_store(array $rows = array())
{
    $store = new InMemoryInvoiceStore();
    foreach ($rows as $row) {
        $store->save($row);
    }

    return $store;
}

function sw_reconcile_row(array $overrides = array())
{
    return array_merge(array(
        'transaction_id' => 'txn_1',
        'paymos_invoice_id' => 'inv_123',
        'external_order_id' => '10001_0',
        'environment' => 'sandbox',
        'project_id' => 'prj_123',
        'amount' => '100.00',
        'currency' => 'USD',
        'payment_url' => 'https://pay.paymos.test/inv_123',
        'status' => 'confirming',
        'renew_count' => 0,
        // Created two hours ago: outside the 30-minute grace window.
        'created_at' => date('Y-m-d H:i:s', 1709000000 - 7200),
    ), $overrides);
}

function test_sw_reconcile_marks_paid_for_open_invoice_now_paid()
{
    sw_write_generated_config();

    $gateway = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
    $store = sw_reconcile_store(array(sw_reconcile_row()));

    $reconciler = new Reconciler($gateway, $store, static function () {
        // The live invoice has since become paid.
        return sw_reverse_client(array(
            'invoice_id' => 'inv_123',
            'project_id' => 'prj_123',
            'status' => 'paid',
            'is_test' => true,
            'order' => array('external_id' => '10001_0', 'amount' => '100', 'currency' => 'USD'),
        ));
    });

    $count = $reconciler->run(sw_settings(), 1709000000);

    assertSameValue(1, $count, 'A now-paid open invoice is reconciled to paid.');
    assertSameValue('paid', $gateway->states['txn_1'], 'The transaction is marked paid by reconcile.');
}

function test_sw_reconcile_skips_invoice_inside_grace_window()
{
    sw_write_generated_config();

    $gateway = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
    // Created 5 minutes ago: still inside the 30-minute grace window, so the
    // webhook is still expected and reconcile must not touch it.
    $store = sw_reconcile_store(array(sw_reconcile_row(array(
        'created_at' => date('Y-m-d H:i:s', 1709000000 - 300),
    ))));

    $reconciler = new Reconciler($gateway, $store, static function () {
        return sw_reverse_client(array(
            'invoice_id' => 'inv_123',
            'project_id' => 'prj_123',
            'status' => 'paid',
            'is_test' => true,
            'order' => array('external_id' => '10001_0', 'amount' => '100', 'currency' => 'USD'),
        ));
    });

    $count = $reconciler->run(sw_settings(), 1709000000);

    assertSameValue(0, $count, 'An invoice still inside the grace window is not reconciled.');
    assertSameValue('in_progress', $gateway->states['txn_1'], 'The transaction is left untouched inside the grace window.');
}

function test_sw_reconcile_does_not_roll_back_a_paid_transaction()
{
    sw_write_generated_config();

    // The transaction is already paid; the live invoice reports cancelled. The
    // roll-back guard must still protect it through the reconcile path.
    $gateway = new FakeShopwareGateway(array('txn_1' => 'paid'));
    $store = sw_reconcile_store(array(sw_reconcile_row(array('status' => 'confirming'))));

    $reconciler = new Reconciler($gateway, $store, static function () {
        return sw_reverse_client(array(
            'invoice_id' => 'inv_123',
            'project_id' => 'prj_123',
            'status' => 'cancelled',
            'is_test' => true,
            'order' => array('external_id' => '10001_0', 'amount' => '100', 'currency' => 'USD'),
        ));
    });

    $count = $reconciler->run(sw_settings(), 1709000000);

    assertSameValue(0, $count, 'Nothing is marked paid.');
    assertSameValue('paid', $gateway->states['txn_1'], 'A paid transaction is not downgraded by reconcile.');
    assertSameValue(0, count($gateway->transitions), 'No transition happens on a guarded reconcile.');
}

function test_sw_reconcile_recovers_manual_review_after_amount_correction()
{
    sw_write_generated_config();
    $gateway = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
    $gateway->orderContexts['txn_1']['amount'] = '120';
    $store = sw_reconcile_store(array(sw_reconcile_row()));
    $reconciler = new Reconciler($gateway, $store, static function () { return sw_reverse_client(); });
    assertSameValue(0, $reconciler->run(sw_settings(), 1709000000), 'Mismatch is not applied.');
    $gateway->orderContexts['txn_1']['amount'] = '100';
    assertSameValue(1, $reconciler->run(sw_settings(), 1709000000), 'Corrected payment is applied.');
    assertSameValue(0, $reconciler->run(sw_settings(), 1709000000), 'Completed payment leaves the queue.');
    assertSameValue(1, count($gateway->transitions), 'Only one native payment.');
}

function test_sw_reconcile_snapshot_matches_fails_closed_on_empty_fields_missing_is_test_or_foreign_invoice_id()
{
    sw_write_generated_config();

    $badResponses = array(
        'empty_project_id' => array(
            'invoice_id' => 'inv_123', 'project_id' => '', 'status' => 'paid', 'is_test' => true,
            'order' => array('external_id' => '10001_0', 'amount' => '100', 'currency' => 'USD'),
        ),
        'empty_external_order_id' => array(
            'invoice_id' => 'inv_123', 'project_id' => 'prj_123', 'status' => 'paid', 'is_test' => true,
            'order' => array('external_id' => '', 'amount' => '100', 'currency' => 'USD'),
        ),
        'empty_amount' => array(
            'invoice_id' => 'inv_123', 'project_id' => 'prj_123', 'status' => 'paid', 'is_test' => true,
            'order' => array('external_id' => '10001_0', 'amount' => '', 'currency' => 'USD'),
        ),
        'empty_currency' => array(
            'invoice_id' => 'inv_123', 'project_id' => 'prj_123', 'status' => 'paid', 'is_test' => true,
            'order' => array('external_id' => '10001_0', 'amount' => '100', 'currency' => ''),
        ),
        'foreign_invoice_id' => array(
            'invoice_id' => 'inv_FOREIGN', 'project_id' => 'prj_123', 'status' => 'paid', 'is_test' => true,
            'order' => array('external_id' => '10001_0', 'amount' => '100', 'currency' => 'USD'),
        ),
        'empty_invoice_id' => array(
            'invoice_id' => '', 'project_id' => 'prj_123', 'status' => 'paid', 'is_test' => true,
            'order' => array('external_id' => '10001_0', 'amount' => '100', 'currency' => 'USD'),
        ),
        'missing_is_test' => array(
            'invoice_id' => 'inv_123', 'project_id' => 'prj_123', 'status' => 'paid',
            'order' => array('external_id' => '10001_0', 'amount' => '100', 'currency' => 'USD'),
        ),
        'null_is_test' => array(
            'invoice_id' => 'inv_123', 'project_id' => 'prj_123', 'status' => 'paid', 'is_test' => null,
            'order' => array('external_id' => '10001_0', 'amount' => '100', 'currency' => 'USD'),
        ),
        'string_is_test' => array(
            'invoice_id' => 'inv_123', 'project_id' => 'prj_123', 'status' => 'paid', 'is_test' => 'true',
            'order' => array('external_id' => '10001_0', 'amount' => '100', 'currency' => 'USD'),
        ),
        'wrong_is_test' => array(
            'invoice_id' => 'inv_123', 'project_id' => 'prj_123', 'status' => 'paid', 'is_test' => false,
            'order' => array('external_id' => '10001_0', 'amount' => '100', 'currency' => 'USD'),
        ),
    );

    foreach ($badResponses as $case => $response) {
        $gateway = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
        $store = sw_reconcile_store(array(sw_reconcile_row()));
        $reconciler = new Reconciler($gateway, $store, static function () use ($response) {
            return sw_reverse_client($response);
        });

        $count = $reconciler->run(sw_settings(), 1709000000);
        assertSameValue(0, $count, 'Reconciler must fail closed on ' . $case);
        assertSameValue('in_progress', $gateway->states['txn_1'], 'Transaction must stay unpaid on ' . $case);
        assertSameValue(0, count($gateway->transitions), 'No transition on ' . $case);
    }
}

function test_sw_reconcile_blocks_sandbox_order_when_mode_is_live()
{
    sw_write_generated_config(array(
        'environments' => array(
            'live' => array(
                'base_url' => 'https://api.paymos.test',
                'api_key' => 'pk_live_123',
                'api_secret' => 'sk_live_123',
                'project_id' => 'prj_live_123',
                'webhook_secret' => 'whsec_live',
            ),
        ),
    ));

    $gateway = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
    $store = sw_reconcile_store(array(sw_reconcile_row(array('environment' => 'sandbox'))));

    $reconciler = new Reconciler($gateway, $store, static function () {
        return sw_reverse_client(array(
            'invoice_id' => 'inv_123',
            'project_id' => 'prj_123',
            'status' => 'paid',
            'is_test' => true,
            'order' => array('external_id' => '10001_0', 'amount' => '100', 'currency' => 'USD'),
        ));
    });

    $count = $reconciler->run(sw_settings(array('mode' => 'live')), 1709000000);
    assertSameValue(0, $count, 'Reconciler must not settle sandbox invoice while active mode is live.');
    assertSameValue('in_progress', $gateway->states['txn_1'], 'Transaction must not become paid.');
    assertSameValue(0, count($gateway->transitions), 'Zero state transitions on sandbox-in-live.');
    assertTrueValue(isset($gateway->reviews['txn_1']), 'Payment review records the mismatch.');
    assertContainsValue('sandbox', $gateway->reviews['txn_1']['reason'], 'Review reason names sandbox.');
    assertContainsValue('live', $gateway->reviews['txn_1']['reason'], 'Review reason names live.');
}

function test_sw_reconcile_holds_live_order_when_mode_is_sandbox()
{
    sw_write_generated_config(array(
        'environments' => array(
            'live' => array(
                'base_url' => 'https://api.paymos.test',
                'api_key' => 'pk_live_123',
                'api_secret' => 'sk_live_123',
                'project_id' => 'prj_live_123',
                'webhook_secret' => 'whsec_live',
            ),
        ),
    ));

    $gateway = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
    $store = sw_reconcile_store(array(sw_reconcile_row(array(
        'environment' => 'live',
        'project_id' => 'prj_live_123',
        'paymos_invoice_id' => 'inv_live_1',
    ))));

    $reconciler = new Reconciler($gateway, $store, static function () {
        return sw_reverse_client(array(
            'invoice_id' => 'inv_live_1',
            'project_id' => 'prj_live_123',
            'status' => 'paid',
            'is_test' => false,
            'order' => array('external_id' => '10001_0', 'amount' => '100', 'currency' => 'USD'),
        ));
    });

    $count = $reconciler->run(sw_settings(array('mode' => 'sandbox')), 1709000000);
    assertSameValue(0, $count, 'Reconciler must hold live invoice when active mode is sandbox.');
    assertSameValue('in_progress', $gateway->states['txn_1'], 'Transaction remains unpaid in sandbox mode.');
    assertTrueValue(isset($gateway->reviews['txn_1']), 'Payment review recorded for live-in-sandbox.');
}

function test_sw_reconcile_enforces_per_sales_channel_mode_resolver()
{
    sw_write_generated_config();

    $gateway = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
    $gateway->orderContexts['txn_1'] = array('amount' => '100.00', 'currency' => 'USD', 'sales_channel_id' => 'sc_live');
    $store = sw_reconcile_store(array(sw_reconcile_row(array('environment' => 'sandbox'))));

    $reconciler = new Reconciler(
        $gateway,
        $store,
        static function () {
            return sw_reverse_client(array(
                'invoice_id' => 'inv_123',
                'project_id' => 'prj_123',
                'status' => 'paid',
                'is_test' => true,
                'order' => array('external_id' => '10001_0', 'amount' => '100', 'currency' => 'USD'),
            ));
        },
        static function (?string $salesChannelId): string {
            return $salesChannelId === 'sc_live' ? 'live' : 'sandbox';
        }
    );

    // Global settings say sandbox, but sc_live overrides mode to live.
    $count = $reconciler->run(sw_settings(array('mode' => 'sandbox')), 1709000000);
    assertSameValue(0, $count, 'Reconciler enforces per-sales-channel live mode.');
    assertSameValue('in_progress', $gateway->states['txn_1'], 'Live sales channel transaction is not paid from sandbox.');
}
