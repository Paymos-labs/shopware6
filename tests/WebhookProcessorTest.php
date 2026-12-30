<?php

declare(strict_types=1);

use Paymos\Webhook\InMemoryEventStore;
use PaymosPayments\Service\InMemoryInvoiceStore;
use PaymosPayments\Service\WebhookProcessor;

function sw_seeded_store(array $overrides = array())
{
    $store = new InMemoryInvoiceStore();
    $store->save(array_merge(array(
        'transaction_id' => 'txn_1',
        'paymos_invoice_id' => 'inv_123',
        'external_order_id' => '10001_0',
        'environment' => 'sandbox',
        'project_id' => 'prj_123',
        'amount' => '100.00',
        'currency' => 'USD',
        'payment_url' => 'https://pay.paymos.test/inv_123',
        'status' => 'awaiting_client',
        'renew_count' => 0,
    ), $overrides));

    return $store;
}

function test_sw_webhook_marks_paid_after_verify_and_reverse_lookup()
{
    sw_write_generated_config();

    $gateway = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
    $store = sw_seeded_store();

    $processor = new WebhookProcessor(
        $gateway,
        $store,
        new InMemoryEventStore(),
        static function () {
            // Reverse-verify GET returns "100" (server trims "100.00") — must
            // compare equal to the "100.00" snapshot.
            return sw_reverse_client();
        }
    );

    $body = json_encode(sw_invoice_event('evt_paid', 'invoice.paid', 'paid'));
    $result = $processor->handle($body, sw_signed_header('whsec_sandbox', $body, 1709000000), sw_settings(), 1709000000);

    assertSameValue(200, $result->statusCode(), 'A verified paid webhook returns 200.');
    assertSameValue('paid', $gateway->states['txn_1'], 'The transaction is marked paid.');
}

function test_sw_webhook_reverse_verify_accepts_server_trimmed_amount()
{
    // Explicit decimal-safety case: snapshot "100.00", live invoice "100".
    sw_write_generated_config();

    $gateway = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
    $store = sw_seeded_store(array('amount' => '100.00'));

    $processor = new WebhookProcessor(
        $gateway,
        $store,
        new InMemoryEventStore(),
        static function () {
            return sw_reverse_client(array(
                'invoice_id' => 'inv_123',
                'project_id' => 'prj_123',
                'status' => 'paid',
                'is_test' => true,
                'order' => array(
                    'external_id' => '10001_0',
                    'amount' => '100', // trimmed
                    'currency' => 'USD',
                ),
            ));
        }
    );

    $body = json_encode(sw_invoice_event('evt_trim', 'invoice.paid', 'paid'));
    $result = $processor->handle($body, sw_signed_header('whsec_sandbox', $body, 1709000000), sw_settings(), 1709000000);

    assertSameValue(200, $result->statusCode(), 'Trimmed-amount reverse-verify must pass.');
    assertSameValue('paid', $gateway->states['txn_1'], 'Order is paid despite "100" vs "100.00".');
}

function test_sw_webhook_is_idempotent_for_duplicate_events()
{
    sw_write_generated_config();

    $gateway = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
    $store = sw_seeded_store();
    $eventStore = new InMemoryEventStore();

    $processor = new WebhookProcessor($gateway, $store, $eventStore, static function () {
        return sw_reverse_client();
    });

    $body = json_encode(sw_invoice_event('evt_dup', 'invoice.paid', 'paid'));
    $sig = sw_signed_header('whsec_sandbox', $body, 1709000000);

    $first = $processor->handle($body, $sig, sw_settings(), 1709000000);
    $second = $processor->handle($body, $sig, sw_settings(), 1709000000);

    assertSameValue(200, $first->statusCode(), 'First delivery returns 200.');
    assertSameValue(200, $second->statusCode(), 'Duplicate delivery still returns 200.');
    assertTrueValue($second->isDuplicate(), 'Second delivery is flagged duplicate.');

    $paidTransitions = array_filter($gateway->transitions, static function ($t) {
        return $t['action'] === 'paid';
    });
    assertSameValue(1, count($paidTransitions), 'Duplicate must not mark the order paid twice.');
}

function test_sw_webhook_rejects_bad_signature_with_401()
{
    sw_write_generated_config();

    $processor = new WebhookProcessor(
        new FakeShopwareGateway(array('txn_1' => 'in_progress')),
        sw_seeded_store(),
        new InMemoryEventStore(),
        static function () {
            return sw_reverse_client();
        }
    );

    $body = json_encode(sw_invoice_event('evt_bad', 'invoice.paid', 'paid'));
    $result = $processor->handle($body, sw_signed_header('whsec_WRONG', $body, 1709000000), sw_settings(), 1709000000);

    assertSameValue(401, $result->statusCode(), 'A bad signature returns 401.');
}

function test_sw_webhook_amount_mismatch_holds_for_manual_review()
{
    sw_write_generated_config();

    $gateway = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
    $store = sw_seeded_store(array('amount' => '100.00'));

    // The signed payload contradicts both the saved invoice and fresh API proof.
    // It must fail reverse verification before any order transition or ACK.
    $processor = new WebhookProcessor($gateway, $store, new InMemoryEventStore(), static function () {
        return sw_reverse_client();
    });

    $event = sw_invoice_event('evt_mismatch', 'invoice.paid', 'paid', array(
        'data' => array('order' => array('amount' => '90.00')),
    ));
    $body = json_encode($event);
    $result = $processor->handle($body, sw_signed_header('whsec_sandbox', $body, 1709000000), sw_settings(), 1709000000);

    assertSameValue(400, $result->statusCode(), 'A contradictory signed amount must fail reverse verification.');
    assertSameValue('in_progress', $gateway->states['txn_1'], 'A mismatch must not mark the order paid.');
}

function test_sw_verified_paid_invoice_with_changed_local_total_holds_for_manual_review()
{
    sw_write_generated_config();
    $gateway = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
    $gateway->orderContexts['txn_1'] = array('amount' => '120.00', 'currency' => 'USD');
    $store = sw_seeded_store();
    $processor = new WebhookProcessor($gateway, $store, new PaymosPayments\Service\EventStore(new FakeDbalConnection()), static function () { return sw_reverse_client(); });
    $body = json_encode(sw_invoice_event('evt_local_total_changed', 'invoice.paid', 'paid'));
    $signature = sw_signed_header('whsec_sandbox', $body, 1709000000);
    assertSameValue(500, $processor->handle($body, $signature, sw_settings(), 1709000000)->statusCode(), 'Review remains retryable.');
    assertSameValue('in_progress', $gateway->states['txn_1'], 'Mismatched payment cannot complete the order.');
    assertSameValue('payment_review', $store->findByExternalOrderId('10001_0')['status'], 'Review stays eligible for reconciliation.');
    assertTrueValue(strpos($gateway->reviews['txn_1']['reason'], '120') !== false, 'Merchant review records the amount discrepancy.');
    assertSameValue('paid', $gateway->reviews['txn_1']['status'], 'Observed invoice status is separate.');
    $stale = json_encode(sw_invoice_event('evt_stale_review', 'invoice.confirming', 'confirming'));
    $processor->handle($stale, sw_signed_header('whsec_sandbox', $stale, 1709000000), sw_settings(), 1709000000);
    assertSameValue('payment_review', $store->findByExternalOrderId('10001_0')['status'], 'Stale event cannot erase review.');
    $gateway->orderContexts['txn_1']['amount'] = '100';
    assertSameValue(200, $processor->handle($body, $signature, sw_settings(), 1709000000)->statusCode(), 'Same event recovers after correction.');
    assertSameValue('paid', $store->findByExternalOrderId('10001_0')['status'], 'Applied payment finalizes snapshot.');
    assertSameValue('', $gateway->reviews['txn_1']['reason'], 'Active review clears after native payment.');
    $processor->handle($body, $signature, sw_settings(), 1709000000);
    assertSameValue(1, count($gateway->transitions), 'No second payment transition.');
}

function test_sw_webhook_does_not_roll_back_paid_order_on_late_cancel()
{
    sw_write_generated_config();

    $gateway = new FakeShopwareGateway(array('txn_1' => 'paid'));
    $store = sw_seeded_store(array('status' => 'paid'));

    $processor = new WebhookProcessor(
        $gateway,
        $store,
        new InMemoryEventStore(),
        static function () {
            // Reverse-verify sees the invoice as cancelled, but the roll-back
            // guard must still protect the already-paid transaction.
            return sw_reverse_client(array(
                'invoice_id' => 'inv_123',
                'project_id' => 'prj_123',
                'status' => 'cancelled',
                'is_test' => true,
                'order' => array('external_id' => '10001_0', 'amount' => '100', 'currency' => 'USD'),
            ));
        }
    );

    $body = json_encode(sw_invoice_event('evt_late_cancel', 'invoice.cancelled', 'cancelled'));
    $result = $processor->handle($body, sw_signed_header('whsec_sandbox', $body, 1709000000), sw_settings(), 1709000000);

    assertSameValue(200, $result->statusCode(), 'Late cancel still acks with 200.');
    assertSameValue('paid', $gateway->states['txn_1'], 'A paid order must not be downgraded by a late cancel.');
    assertSameValue(0, count($gateway->transitions), 'No transition happens on a guarded roll-back.');
}

function test_sw_webhook_ignores_non_invoice_event()
{
    sw_write_generated_config();

    $gateway = new FakeShopwareGateway();
    $processor = new WebhookProcessor($gateway, new InMemoryInvoiceStore(), new InMemoryEventStore(), static function () {
        return sw_reverse_client();
    });

    $event = array(
        'event_id' => 'evt_wd',
        'event_type' => 'withdrawal.completed',
        'version' => 1,
        'occurred_at' => 1709000000,
        'data' => array('status' => 'completed'),
    );
    $body = json_encode($event);
    $result = $processor->handle($body, sw_signed_header('whsec_sandbox', $body, 1709000000), sw_settings(), 1709000000);

    assertSameValue(200, $result->statusCode(), 'A non-invoice event is acknowledged with 200.');
    assertSameValue(0, count($gateway->transitions), 'A non-invoice event triggers no transition.');
}

function test_sw_webhook_missing_config_returns_500()
{
    // No webhook secrets configured -> the verifier construction throws
    // InvalidArgumentException -> 500 (configuration error).
    sw_reset_test_state();
    PaymosPayments\Service\Config::useConfigForTests(array());

    $processor = new WebhookProcessor(
        new FakeShopwareGateway(),
        new InMemoryInvoiceStore(),
        new InMemoryEventStore(),
        static function () {
            return sw_reverse_client();
        }
    );

    $body = json_encode(sw_invoice_event('evt_noconf', 'invoice.paid', 'paid'));
    $result = $processor->handle($body, sw_signed_header('whsec_sandbox', $body, 1709000000), sw_settings(), 1709000000);

    assertSameValue(500, $result->statusCode(), 'Missing config returns 500.');
}

function test_sw_webhook_ignores_a_stale_event_after_a_final_status()
{
    // BUG-135: the invoice already ended expired and the transaction is
    // cancelled. A delayed confirming for the same invoice must not reopen the
    // transaction — nothing leaves a final status on the server.
    sw_write_generated_config();

    $gateway = new FakeShopwareGateway(array('txn_1' => 'cancelled'));
    $store = sw_seeded_store(array('status' => 'expired'));
    $processor = new WebhookProcessor($gateway, $store, new InMemoryEventStore());

    $body = json_encode(sw_invoice_event('evt_stale', 'invoice.confirming', 'confirming'));
    $result = $processor->handle($body, sw_signed_header('whsec_sandbox', $body, 1709000000), sw_settings(), 1709000000);

    assertSameValue(200, $result->statusCode(), 'a stale event is acknowledged, not retried.');
    assertSameValue('cancelled', $gateway->states['txn_1'], 'a stale event after a final status must not reopen the transaction.');
    assertSameValue('expired', $store->findByExternalOrderId('10001_0')['status'], 'the final status must stay recorded.');
}

function test_sw_webhook_answers_409_while_the_event_is_still_being_processed()
{
    // BUG-103: another delivery of this event holds the lock and has not
    // finished. A 200 "duplicate" would mark it delivered — lost if that
    // delivery then fails. Answer 409 and leave the lock alone.
    sw_write_generated_config();

    $connection = new FakeDbalConnection();
    assertTrueValue((new PaymosPayments\Service\EventStore($connection))->remember('evt_inflight', 604800), 'the first delivery holds the lock.');
    $gateway = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
    $processor = new WebhookProcessor($gateway, sw_seeded_store(), new PaymosPayments\Service\EventStore($connection), static function () {
        return sw_reverse_client();
    });

    $body = json_encode(sw_invoice_event('evt_inflight', 'invoice.paid', 'paid'));
    $result = $processor->handle($body, sw_signed_header('whsec_sandbox', $body, 1709000000), sw_settings(), 1709000000);

    assertSameValue(409, $result->statusCode(), 'an event still in flight must be answered non-2xx so the server retries.');
    assertTrueValue(isset($connection->rows['evt_inflight']), 'the retry must not release the lock the first delivery still holds.');
    assertSameValue('in_progress', $gateway->states['txn_1'], 'nothing may be applied while the event is in flight.');
}

function sw_dual_env_config()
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
}

function test_sw_webhook_blocks_sandbox_paid_when_mode_is_live_non_5xx()
{
    sw_dual_env_config();

    $gateway = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
    $store = sw_seeded_store(array('environment' => 'sandbox'));
    $events = new InMemoryEventStore();

    $processor = new WebhookProcessor($gateway, $store, $events, static function () {
        throw new RuntimeException('reverse-verify client must not be invoked to settle sandbox invoice while live.');
    });

    $body = json_encode(sw_invoice_event('evt_sw_sbx_live', 'invoice.paid', 'paid'));
    $sig = sw_signed_header('whsec_sandbox', $body, 1709000000);
    $liveSettings = sw_settings(array('mode' => 'live'));

    $first = $processor->handle($body, $sig, $liveSettings, 1709000000);
    assertSameValue(200, $first->statusCode(), 'environment_mismatch must return clean non-5xx HTTP 200.');
    assertSameValue('in_progress', $gateway->states['txn_1'], 'sandbox invoice must never mark a live-mode transaction paid.');
    assertSameValue(0, count($gateway->transitions), 'no payment transition may execute on mismatch.');
    assertTrueValue(isset($gateway->reviews['txn_1']), 'mismatch records merchant-visible payment review.');
    assertContainsValue('sandbox', $gateway->reviews['txn_1']['reason'], 'review reason names sandbox attempt.');
    assertContainsValue('live', $gateway->reviews['txn_1']['reason'], 'review reason names live active mode.');
    assertSameValue('awaiting_client', $store->findByExternalOrderId('10001_0')['status'], 'snapshot status must not become paid.');

    // Dedup must be committed so redelivery does not trigger a retry storm.
    $second = $processor->handle($body, $sig, $liveSettings, 1709000000);
    assertSameValue(200, $second->statusCode(), 'redelivery returns 200.');
    assertTrueValue($second->isDuplicate(), 'dedup was committed on environment_mismatch.');
}

function test_sw_webhook_holds_live_paid_when_mode_is_sandbox()
{
    sw_dual_env_config();

    $gateway = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
    $store = sw_seeded_store(array(
        'environment' => 'live',
        'project_id' => 'prj_live_123',
        'paymos_invoice_id' => 'inv_live_1',
    ));

    $processor = new WebhookProcessor($gateway, $store, new InMemoryEventStore());
    $body = json_encode(sw_invoice_event('evt_sw_live_sbx', 'invoice.paid', 'paid', array(
        'data' => array(
            'invoice_id' => 'inv_live_1',
            'project_id' => 'prj_live_123',
            'is_test' => false,
        ),
    )));
    $result = $processor->handle($body, sw_signed_header('whsec_live', $body, 1709000000), sw_settings(array('mode' => 'sandbox')), 1709000000);

    assertSameValue(200, $result->statusCode(), 'live-in-sandbox returns non-5xx HTTP 200.');
    assertSameValue('in_progress', $gateway->states['txn_1'], 'live payment must not auto-complete in sandbox mode.');
    assertSameValue(0, count($gateway->transitions), 'no transition happens on live-in-sandbox hold.');
    assertTrueValue(isset($gateway->reviews['txn_1']), 'payment review is recorded for live-in-sandbox.');
    assertContainsValue('live', $gateway->reviews['txn_1']['reason'], 'review names live attempt.');
    assertContainsValue('sandbox', $gateway->reviews['txn_1']['reason'], 'review names sandbox active mode.');
}

function test_sw_webhook_resolves_mode_per_sales_channel()
{
    sw_dual_env_config();

    $gateway = new FakeShopwareGateway(array('txn_live_sc' => 'in_progress', 'txn_sbx_sc' => 'in_progress'));
    $gateway->orderContexts['txn_live_sc'] = array('amount' => '100.00', 'currency' => 'USD', 'sales_channel_id' => 'sc_live');
    $gateway->orderContexts['txn_sbx_sc'] = array('amount' => '100.00', 'currency' => 'USD', 'sales_channel_id' => 'sc_sandbox');

    $store = new InMemoryInvoiceStore();
    $store->save(array(
        'transaction_id' => 'txn_live_sc',
        'paymos_invoice_id' => 'inv_sc_1',
        'external_order_id' => '20001_0',
        'environment' => 'sandbox',
        'project_id' => 'prj_123',
        'amount' => '100.00',
        'currency' => 'USD',
        'payment_url' => 'https://pay.paymos.test/inv_sc_1',
        'status' => 'awaiting_client',
        'renew_count' => 0,
    ));
    $store->save(array(
        'transaction_id' => 'txn_sbx_sc',
        'paymos_invoice_id' => 'inv_sc_2',
        'external_order_id' => '20002_0',
        'environment' => 'sandbox',
        'project_id' => 'prj_123',
        'amount' => '100.00',
        'currency' => 'USD',
        'payment_url' => 'https://pay.paymos.test/inv_sc_2',
        'status' => 'awaiting_client',
        'renew_count' => 0,
    ));

    $resolvedChannels = array();
    $settings = sw_settings(array(
        'mode' => 'sandbox',
        'mode_resolver' => static function (?string $salesChannelId) use (&$resolvedChannels): string {
            $resolvedChannels[] = $salesChannelId;

            return $salesChannelId === 'sc_live' ? 'live' : 'sandbox';
        },
    ));

    $processor = new WebhookProcessor($gateway, $store, new InMemoryEventStore(), static function () {
        return sw_reverse_client(array(
            'invoice_id' => 'inv_sc_2',
            'project_id' => 'prj_123',
            'status' => 'paid',
            'is_test' => true,
            'order' => array('external_id' => '20002_0', 'amount' => '100', 'currency' => 'USD'),
        ));
    });

    // Global mode is sandbox, but txn_live_sc belongs to sales channel sc_live (mode=live) -> MUST block!
    $body1 = json_encode(sw_invoice_event('evt_sc_1', 'invoice.paid', 'paid', array(
        'data' => array('invoice_id' => 'inv_sc_1', 'order' => array('external_id' => '20001_0')),
    )));
    $res1 = $processor->handle($body1, sw_signed_header('whsec_sandbox', $body1, 1709000000), $settings, 1709000000);
    assertSameValue(200, $res1->statusCode(), 'live sales channel blocks sandbox payment with HTTP 200.');
    assertSameValue('in_progress', $gateway->states['txn_live_sc'], 'live sales channel order must not settle from sandbox.');
    assertSameValue(array('sc_live'), $resolvedChannels, 'mode_resolver was called with order sales_channel_id.');

    // Sales channel sc_sandbox (mode=sandbox) still settles normally.
    $body2 = json_encode(sw_invoice_event('evt_sc_2', 'invoice.paid', 'paid', array(
        'data' => array('invoice_id' => 'inv_sc_2', 'order' => array('external_id' => '20002_0')),
    )));
    $res2 = $processor->handle($body2, sw_signed_header('whsec_sandbox', $body2, 1709000000), $settings, 1709000000);
    assertSameValue(200, $res2->statusCode(), 'sandbox sales channel settles matching sandbox payment.');
    assertSameValue('paid', $gateway->states['txn_sbx_sc'], 'sandbox sales channel order moves to paid.');
}

function test_sw_webhook_rejects_null_missing_or_non_boolean_is_test()
{
    sw_write_generated_config();

    $cases = array(
        'null' => sw_invoice_event('evt_null_is_test', 'invoice.paid', 'paid', array('data' => array('is_test' => null))),
        'string_true' => sw_invoice_event('evt_str_is_test', 'invoice.paid', 'paid', array('data' => array('is_test' => 'true'))),
        'int_one' => sw_invoice_event('evt_int_is_test', 'invoice.paid', 'paid', array('data' => array('is_test' => 1))),
    );
    $missing = sw_invoice_event('evt_missing_is_test', 'invoice.paid', 'paid');
    unset($missing['data']['is_test']);
    $cases['missing'] = $missing;

    foreach ($cases as $name => $payload) {
        $gateway = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
        $processor = new WebhookProcessor($gateway, sw_seeded_store(), new InMemoryEventStore());
        $body = json_encode($payload);
        $res = $processor->handle($body, sw_signed_header('whsec_sandbox', $body, 1709000000), sw_settings(), 1709000000);

        assertSameValue(400, $res->statusCode(), 'is_test ' . $name . ' must fail closed with HTTP 400.');
        assertSameValue('in_progress', $gateway->states['txn_1'], 'is_test ' . $name . ' must not mutate transaction.');
    }
}

function test_sw_webhook_rejects_empty_binding_fields_fail_closed()
{
    sw_write_generated_config();

    foreach (array('project_id', 'invoice_id') as $emptyField) {
        $gateway = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
        $processor = new WebhookProcessor($gateway, sw_seeded_store(), new InMemoryEventStore());
        $body = json_encode(sw_invoice_event('evt_empty_' . $emptyField, 'invoice.confirming', 'confirming', array(
            'data' => array($emptyField => ''),
        )));
        $res = $processor->handle($body, sw_signed_header('whsec_sandbox', $body, 1709000000), sw_settings(), 1709000000);
        assertSameValue(400, $res->statusCode(), 'Empty ' . $emptyField . ' in event must be rejected fail-closed.');
        assertSameValue(0, count($gateway->transitions), 'Empty ' . $emptyField . ' must not transition transaction.');
    }

    // Stored snapshot with empty paymos_invoice_id must also fail closed.
    $gatewayRow = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
    $processorRow = new WebhookProcessor($gatewayRow, sw_seeded_store(array('paymos_invoice_id' => '')), new InMemoryEventStore());
    $bodyRow = json_encode(sw_invoice_event('evt_empty_row_inv', 'invoice.confirming', 'confirming'));
    $resRow = $processorRow->handle($bodyRow, sw_signed_header('whsec_sandbox', $bodyRow, 1709000000), sw_settings(), 1709000000);
    assertSameValue(400, $resRow->statusCode(), 'Snapshot with empty paymos_invoice_id must fail closed.');
}

function test_sw_webhook_reverse_verify_checks_environment_and_invoice_id()
{
    sw_write_generated_config();

    // API returns is_test=false while webhook is sandbox -> reverse verification must reject (environment passed to verifier).
    $gatewayEnv = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
    $procEnv = new WebhookProcessor($gatewayEnv, sw_seeded_store(), new InMemoryEventStore(), static function () {
        return sw_reverse_client(array(
            'invoice_id' => 'inv_123',
            'project_id' => 'prj_123',
            'status' => 'paid',
            'is_test' => false,
            'order' => array('external_id' => '10001_0', 'amount' => '100', 'currency' => 'USD'),
        ));
    });
    $bodyEnv = json_encode(sw_invoice_event('evt_rv_env', 'invoice.paid', 'paid'));
    $resEnv = $procEnv->handle($bodyEnv, sw_signed_header('whsec_sandbox', $bodyEnv, 1709000000), sw_settings(), 1709000000);
    assertSameValue(400, $resEnv->statusCode(), 'Reverse verify must reject API is_test mismatch.');
    assertSameValue('in_progress', $gatewayEnv->states['txn_1'], 'Reverse verify mismatch must not mark paid.');

    // API returns a different invoice_id -> reverse verification must reject (invoice_id passed to verifier).
    $gatewayInv = new FakeShopwareGateway(array('txn_1' => 'in_progress'));
    $procInv = new WebhookProcessor($gatewayInv, sw_seeded_store(), new InMemoryEventStore(), static function () {
        return sw_reverse_client(array(
            'invoice_id' => 'inv_OTHER',
            'project_id' => 'prj_123',
            'status' => 'paid',
            'is_test' => true,
            'order' => array('external_id' => '10001_0', 'amount' => '100', 'currency' => 'USD'),
        ));
    });
    $bodyInv = json_encode(sw_invoice_event('evt_rv_inv', 'invoice.paid', 'paid'));
    $resInv = $procInv->handle($bodyInv, sw_signed_header('whsec_sandbox', $bodyInv, 1709000000), sw_settings(), 1709000000);
    assertSameValue(400, $resInv->statusCode(), 'Reverse verify must reject mismatched invoice_id.');
    assertSameValue('in_progress', $gatewayInv->states['txn_1'], 'Mismatched invoice_id must not mark paid.');
}

function test_sw_webhook_refused_terminal_reopen_returns_non_5xx_and_commits_dedup()
{
    sw_write_generated_config();

    foreach (array('cancelled', 'failed') as $terminalState) {
        $gateway = new FakeShopwareGateway(array('txn_1' => $terminalState));
        $store = sw_seeded_store();
        $events = new InMemoryEventStore();
        $processor = new WebhookProcessor($gateway, $store, $events, static function () {
            return sw_reverse_client();
        });

        $body = json_encode(sw_invoice_event('evt_term_' . $terminalState, 'invoice.paid', 'paid'));
        $sig = sw_signed_header('whsec_sandbox', $body, 1709000000);

        $first = $processor->handle($body, $sig, sw_settings(), 1709000000);
        assertSameValue(200, $first->statusCode(), $terminalState . ': refused reopen must return non-5xx HTTP 200.');
        assertSameValue($terminalState, $gateway->states['txn_1'], $terminalState . ': transaction remains terminal.');
        assertSameValue(0, count($gateway->transitions), $terminalState . ': neither reopen nor markPaid runs.');
        assertSameValue('payment_review', $store->findByExternalOrderId('10001_0')['status'], $terminalState . ': snapshot records payment_review.');
        assertTrueValue(isset($gateway->reviews['txn_1']), $terminalState . ': review note recorded.');

        $second = $processor->handle($body, $sig, sw_settings(), 1709000000);
        assertSameValue(200, $second->statusCode(), $terminalState . ': redelivery returns 200.');
        assertTrueValue($second->isDuplicate(), $terminalState . ': dedup was committed without retry storm.');
    }
}

function test_sw_webhook_ignores_foreign_refund_with_200_and_commits_dedup()
{
    sw_write_generated_config();

    list($db, $store, $native, $credentials, $http, $adapter) = sw_refunds();
    $apiCalls = 0;
    $strictAdapter = new \PaymosPayments\Service\RefundAdapter(
        $store,
        $native,
        $credentials,
        static function () use (&$apiCalls) {
            $apiCalls++;
            throw new RuntimeException('Foreign refund must never call Paymos API.');
        }
    );

    $dbal = new FakeDbalConnection();
    $events = new \PaymosPayments\Service\EventStore($dbal);
    $processor = new WebhookProcessor(
        new FakeShopwareGateway(),
        new InMemoryInvoiceStore(),
        $events,
        null,
        $strictAdapter
    );

    $payload = array(
        'event_id' => 'evt_sw_foreign_refund_1',
        'event_type' => 'withdrawal.completed',
        'version' => 1,
        'occurred_at' => 1709000000,
        'data' => array(
            'withdrawal_id' => 'wdr_foreign_sw_99',
            'invoice_id' => 'inv_other_platform_99',
            'project_id' => 'prj_123',
            'mode' => 'full',
            'external_order_id' => 'ps_999_0',
            'status' => 'completed',
            'is_test' => true,
        ),
    );
    $body = json_encode($payload);
    $sig = sw_signed_header('whsec_sandbox', $body, 1709000000);

    $first = $processor->handle($body, $sig, sw_settings(), 1709000000);
    assertSameValue(200, $first->statusCode(), 'R8-A4-05: foreign refund returns HTTP 200.');
    assertFalseValue($first->isDuplicate(), 'First delivery is not marked duplicate.');
    assertSameValue(0, $apiCalls, 'Foreign refund performs zero outbound API calls.');
    assertSameValue(array(), $db->tables['paymos_refund_observation'] ?? array(), 'Foreign refund persists no observation.');

    $second = $processor->handle($body, $sig, sw_settings(), 1709000000);
    assertSameValue(200, $second->statusCode(), 'Redelivered foreign refund returns HTTP 200.');
    assertTrueValue($second->isDuplicate(), 'Dedup was committed for foreign refund.');
    assertSameValue(0, $apiCalls, 'Redelivery performs zero API calls.');

    // Duplicate local mapping still rejects without committing dedup.
    $db->tables['paymos_payment_invoice'] = array(
        array('transaction_id' => str_repeat('a', 32), 'paymos_invoice_id' => 'inv_ambig_sw'),
        array('transaction_id' => str_repeat('e', 32), 'paymos_invoice_id' => 'inv_ambig_sw'),
    );
    $ambigPayload = $payload;
    $ambigPayload['event_id'] = 'evt_sw_ambig_refund_1';
    $ambigPayload['data']['invoice_id'] = 'inv_ambig_sw';
    $ambigBody = json_encode($ambigPayload);
    $ambigSig = sw_signed_header('whsec_sandbox', $ambigBody, 1709000000);

    $ambigFirst = $processor->handle($ambigBody, $ambigSig, sw_settings(), 1709000000);
    $ambigSecond = $processor->handle($ambigBody, $ambigSig, sw_settings(), 1709000000);
    assertSameValue(500, $ambigFirst->statusCode(), 'Ambiguous local mapping fails closed.');
    assertSameValue(500, $ambigSecond->statusCode(), 'Ambiguous local mapping does not commit dedup.');
    assertSameValue(0, $apiCalls, 'Ambiguous local mapping performs zero API calls.');
}
