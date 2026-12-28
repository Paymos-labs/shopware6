<?php

declare(strict_types=1);

namespace PaymosPayments\Service;

use Paymos\Client;
use Paymos\Plugin\AmountGuard;
use Paymos\Plugin\EnvironmentGuard;
use Paymos\Plugin\StatusMapper;
use Paymos\Webhook\InMemoryEventStore;

/**
 * Recovery for missed webhooks. Selects order transactions still open past a
 * grace window, pulls each invoice from the API, and funnels the result through
 * the SAME {@see WebhookProcessor}/{@see OrderMapper} path so reverse-verify
 * snapshot matching, AmountGuard and the roll-back guard all still apply.
 *
 * Throttled by the caller (a Shopware scheduled task); terminal snapshots are
 * skipped by the store query.
 */
final class Reconciler
{
    /** @var ShopwareGatewayInterface */
    private $gateway;

    /** @var InvoiceStoreInterface */
    private $store;

    /** @var callable|null */
    private $clientFactory;

    /** @var callable|null */
    private $modeResolver;

    public function __construct(
        ShopwareGatewayInterface $gateway,
        InvoiceStoreInterface $store,
        ?callable $clientFactory = null,
        ?callable $modeResolver = null
    ) {
        $this->gateway = $gateway;
        $this->store = $store;
        $this->clientFactory = $clientFactory;
        $this->modeResolver = $modeResolver;
    }

    /**
     * @param array<string, mixed> $settings
     * @return int Number of orders moved to paid.
     */
    public function run(array $settings, $now = null)
    {
        $now = $now === null ? time() : (int) $now;
        $count = 0;

        // Only invoices older than a 30-minute grace window (younger ones are
        // still in their normal payment flow and the webhook is expected).
        foreach ($this->store->findUnpaidRecent(50, $now - 1800) as $row) {
            try {
                $invoice = $this->client((string) $row['environment'], $settings)
                    ->invoices()
                    ->get((string) $row['paymos_invoice_id']);

                if (!$this->snapshotMatches($row, $invoice)) {
                    $this->gateway->log('Paymos reconcile skipped: invoice snapshot mismatch.', array(
                        'paymos_invoice_id' => (string) $row['paymos_invoice_id'],
                    ));
                    continue;
                }

                $salesChannelMode = $this->activeModeForTransaction((string) ($row['transaction_id'] ?? ''), $settings);
                $action = StatusMapper::invoiceAction('', $this->field($invoice, array('status')));
                if (!EnvironmentGuard::isSettlementAllowed($row['environment'] ?? null, $salesChannelMode)
                    && $action !== StatusMapper::ACTION_PAYMENT_COMPLETE) {
                    $this->gateway->log('Paymos reconcile skipped non-paid invoice due to environment mismatch.', array(
                        'reason' => 'environment_mismatch',
                        'paymos_invoice_id' => (string) $row['paymos_invoice_id'],
                        'attempt_environment' => EnvironmentGuard::normalize($row['environment'] ?? null),
                        'active_environment' => $salesChannelMode !== '' ? $salesChannelMode : 'disconnected',
                    ));
                    continue;
                }

                // The reconcile path bypasses signature verification and dedup
                // (the GET is already authenticated), so the in-flight event
                // store is never exercised; any EventStoreInterface satisfies
                // the WebhookProcessor constructor.
                $applied = (new WebhookProcessor(
                    $this->gateway,
                    $this->store,
                    new InMemoryEventStore(),
                    $this->clientFactory,
                    null,
                    $this->modeResolver
                ))->applyTrustedInvoice($invoice, $row, $settings, $now);

                if ($applied) {
                    $count++;
                }
            } catch (\Throwable $e) {
                $this->gateway->log('Paymos reconcile failed.', array(
                    'error' => $e->getMessage(),
                    'paymos_invoice_id' => isset($row['paymos_invoice_id']) ? (string) $row['paymos_invoice_id'] : '',
                ));
            }
        }

        return $count;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $invoice
     */
    private function snapshotMatches(array $row, array $invoice)
    {
        if (!array_key_exists('is_test', $invoice)
            || !EnvironmentGuard::matchesIsTest($invoice['is_test'], $row['environment'] ?? null)) {
            return false;
        }

        return $this->matches($row['paymos_invoice_id'] ?? '', $this->field($invoice, array('invoice_id')))
            && $this->matches($row['project_id'] ?? '', $this->field($invoice, array('project_id')))
            && $this->matches($row['external_order_id'] ?? '', $this->field($invoice, array('order', 'external_id')))
            && $this->amountMatches($row['amount'] ?? '', $this->field($invoice, array('order', 'amount')))
            && $this->matches(strtoupper((string) ($row['currency'] ?? '')), strtoupper($this->field($invoice, array('order', 'currency'))))
            && StatusMapper::invoiceAction('', $this->field($invoice, array('status'))) !== StatusMapper::ACTION_IGNORE;
    }

    private function matches($expected, $actual)
    {
        $expected = trim((string) $expected);
        $actual = trim((string) $actual);

        return $expected !== '' && $actual !== '' && $expected === $actual;
    }

    /**
     * Fail-closed decimal-safe positive amount comparison. The server trims
     * trailing zeros on the wire ("100.00" -> "100").
     */
    private function amountMatches($expected, $actual)
    {
        $expectedNorm = AmountGuard::normalizeDecimal(trim((string) $expected));
        $actualNorm = AmountGuard::normalizeDecimal(trim((string) $actual));
        if ($expectedNorm === null || $expectedNorm === '0' || $expectedNorm[0] === '-') {
            return false;
        }
        if ($actualNorm === null || $actualNorm === '0' || $actualNorm[0] === '-') {
            return false;
        }

        return $expectedNorm === $actualNorm;
    }

    /**
     * @param array<string, mixed> $settings
     */
    private function activeModeForTransaction(string $transactionId, array $settings): string
    {
        $salesChannelId = null;
        if ($transactionId !== '') {
            $orderContext = $this->gateway->orderContext($transactionId);
            if (is_array($orderContext) && isset($orderContext['sales_channel_id']) && is_string($orderContext['sales_channel_id'])) {
                $trimmed = trim($orderContext['sales_channel_id']);
                if ($trimmed !== '') {
                    $salesChannelId = $trimmed;
                }
            }
        }

        $resolver = $this->modeResolver;
        if ($resolver === null && isset($settings['mode_resolver']) && is_callable($settings['mode_resolver'])) {
            $resolver = $settings['mode_resolver'];
        }

        if ($resolver !== null) {
            return EnvironmentGuard::normalize(call_user_func($resolver, $salesChannelId));
        }

        if (array_key_exists('mode', $settings)) {
            return EnvironmentGuard::normalize($settings['mode']);
        }

        return EnvironmentGuard::normalize(Config::fromSettings($settings)->environment());
    }

    /**
     * @param array<string, mixed> $settings
     */
    private function client($environment, array $settings)
    {
        if ($this->clientFactory !== null) {
            return call_user_func($this->clientFactory, $environment);
        }

        return new Client(Config::fromSettings($settings)->clientConfigForEnvironment($environment));
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<int, string> $path
     */
    private function field(array $payload, array $path)
    {
        $current = $payload;
        foreach ($path as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return '';
            }

            $current = $current[$segment];
        }

        return is_scalar($current) ? (string) $current : '';
    }
}
