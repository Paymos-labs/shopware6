<?php

declare(strict_types=1);

namespace PaymosPayments\Service;

use Paymos\Client;
use Paymos\Exception\ApiException;
use Paymos\Exception\NotFoundException;
use Paymos\Exception\ValidationException;
use Paymos\Plugin\AmountGuard;
use Paymos\Plugin\InvoicePresentation;
use Paymos\Plugin\InvoiceRenewal;
use Paymos\Plugin\InvoiceReplacement;
use Paymos\Plugin\InvoiceReplacementBlockedException;
use Paymos\Plugin\StatusMapper;

/**
 * Flow A — checkout to invoice. Framework-agnostic: the Shopware payment
 * handler hands it a plain order array (transaction id, order number, amount,
 * currency, customer id), it talks to the Paymos API through the SDK, snapshots
 * the invoice on the order, and returns the hosted payment URL to redirect to.
 *
 * The crypto-critical path (signing, retry) is 100% SDK. This class only owns
 * the Shopware-to-Paymos payload translation, the deterministic external order
 * id, and the snapshot.
 */
final class CheckoutProcessor
{
    /** @var InvoiceStoreInterface */
    private $store;

    /** @var callable|null */
    private $clientFactory;

    public function __construct(InvoiceStoreInterface $store, ?callable $clientFactory = null)
    {
        $this->store = $store;
        $this->clientFactory = $clientFactory;
    }

    /**
     * @param array<string, mixed> $order
     * @param array<string, mixed> $settings
     * @return array<string, string> invoice_id, payment_url, reused
     */
    public function start(array $order, array $settings)
    {
        // The external order id is per order number, not per transaction, and
        // Shopware can give one order several transactions (A47-H01). Checkouts
        // of the same order are therefore serialized on the order number first.
        return $this->store->synchronized('order:' . $this->field($order, 'order_number'), function () use ($order, $settings) {
            return $this->store->synchronized($this->field($order, 'transaction_id'), function () use ($order, $settings) {
                return $this->startLocked($order, $settings);
            });
        });
    }

    /**
     * Whether an external order id "{orderNumber}_{renewCount}" was cut for
     * this order number.
     */
    public static function belongsToOrder($externalOrderId, $orderNumber)
    {
        $prefix = (string) $orderNumber . '_';
        $externalOrderId = (string) $externalOrderId;

        return (string) $orderNumber !== ''
            && strncmp($externalOrderId, $prefix, strlen($prefix)) === 0
            && ctype_digit(substr($externalOrderId, strlen($prefix)));
    }

    private function startLocked(array $order, array $settings)
    {
        $config = Config::fromSettings($settings);

        $transactionId = $this->field($order, 'transaction_id');
        if ($transactionId === '') {
            throw new \RuntimeException('Shopware order transaction id is missing.');
        }

        $orderNumber = $this->field($order, 'order_number');
        if ($orderNumber === '') {
            throw new \RuntimeException('Shopware order number is missing.');
        }

        // The order transaction amount is the figure the buyer must pay; it is
        // already denominated in the order currency.
        $rawAmount = array_key_exists('amount', $order) ? self::formatDecimal($order['amount']) : '';
        $amount = $this->formatAmount($rawAmount);
        $currency = strtoupper($this->field($order, 'currency'));
        if ($currency === '') {
            throw new \RuntimeException('Shopware order currency is missing.');
        }

        $existing = $this->store->findByTransactionId($transactionId);
        if (is_array($existing) && self::isPendingIntent($existing)) {
            $existing = $this->recoverPendingIntent($order, $existing, $config, $transactionId);
        }
        if (is_array($existing) && (string) ($existing['status'] ?? '') !== 'create_failed'
            && $this->snapshotMatches($existing, $amount, $currency, $config)
            && $this->keepsExistingInvoice($existing, $config)) {
            // Reuse the existing invoice, but refresh the Shopware return URL:
            // an afterOrderEnabled retry calls pay() again with a FRESH
            // _sw_payment_token, and the return bridge must hand back the latest
            // token. Re-save the row (upsert key external_order_id) with the new
            // return_url only when it actually changed.
            $returnUrl = $this->field($order, 'return_url');
            if ($returnUrl !== '' && $returnUrl !== (isset($existing['return_url']) ? (string) $existing['return_url'] : '')) {
                $refreshed = $existing;
                $refreshed['return_url'] = $returnUrl;
                $this->store->assertLocked($transactionId);
                $this->store->save($refreshed);
            }

            return array(
                'invoice_id' => (string) $existing['paymos_invoice_id'],
                'payment_url' => (string) $existing['payment_url'],
                'reused' => '1',
            );
        }

        if (is_array($existing) && (string) ($existing['status'] ?? '') !== 'create_failed') {
            $this->closeBeforeReplacing($existing, $config);
        }

        // Shopware cancels the previous transaction and creates a new one for
        // the same order when the buyer changes the payment method after the
        // order or the order total changed (SetPaymentOrderRoute). That
        // transaction has no snapshot yet, but the order's latest invoice
        // belongs to the previous one: it is closed first (it may still be
        // payable) and stays bound to its own transaction (A47-H01).
        $latest = $this->store->findLatestByOrderNumber($orderNumber);
        if (is_array($latest) && (string) $latest['transaction_id'] !== $transactionId) {
            $this->store->synchronized((string) $latest['transaction_id'], function () use ($order, $latest, $config) {
                $rowToClose = self::isPendingIntent($latest)
                    ? $this->recoverPendingIntent($order, $latest, $config, (string) $latest['transaction_id'])
                    : $latest;
                if ((string) ($rowToClose['status'] ?? '') !== 'create_failed') {
                    $this->closeBeforeReplacing($rowToClose, $config);
                }
            });
        }

        // Deterministic, version-bumped external order id: reuse while the
        // amount snapshot holds, bump a suffix when the order changed so a
        // changed order gets a fresh invoice (the server keys on this id).
        // The next suffix follows the order's latest invoice, whichever
        // transaction it belongs to, so a key is never reused across them.
        $previous = is_array($latest) ? $latest : $existing;
        $renewCount = is_array($previous) && isset($previous['renew_count']) ? ((int) $previous['renew_count'] + 1) : 0;
        $externalOrderId = $orderNumber . '_' . $renewCount;

        $payload = $this->createPayload($order, $config, $amount, $currency, $externalOrderId);

        $pendingRow = array(
            'transaction_id' => $transactionId,
            'paymos_invoice_id' => 'pending:' . $externalOrderId,
            'external_order_id' => $externalOrderId,
            'environment' => $config->environment(),
            'project_id' => $config->projectId(),
            'amount' => $amount,
            'currency' => $currency,
            'payment_url' => '',
            'return_url' => $this->field($order, 'return_url'),
            'status' => 'creating',
            'renew_count' => $renewCount,
        );
        // Persist the pending create intent BEFORE HTTP POST so a lost response
        // or process crash replays this exact tuple instead of minting a new key.
        $this->store->assertLocked($transactionId);
        $this->store->save($pendingRow);

        try {
            $response = $this->client($config)->invoices()->create($payload);
        } catch (ApiException $e) {
            if (self::isDefinitiveCreateRejection($e)) {
                $pendingRow['status'] = 'create_failed';
                $this->store->assertLocked($transactionId);
                $this->store->save($pendingRow);
            }
            // Surface the server's own message (detail/field), never a generic
            // "payment failed", so the merchant can act on a real validation
            // error (e.g. wrong currency, project mismatch).
            $detail = $e->detail();
            $field = $e->field();
            $message = 'Paymos could not create the invoice: '
                . ($detail !== null && $detail !== '' ? $detail : $e->getMessage());
            if ($field !== null && $field !== '') {
                $message .= ' (field: ' . $field . ')';
            }
            throw new \RuntimeException($message, 0, $e);
        } catch (\Throwable $e) {
            if (self::isDefinitiveCreateRejection($e)) {
                $pendingRow['status'] = 'create_failed';
                $this->store->assertLocked($transactionId);
                $this->store->save($pendingRow);
            }
            throw $e;
        }

        $saved = $this->bindCreatedInvoice($pendingRow, $response, $transactionId);

        return array(
            'invoice_id' => (string) $saved['paymos_invoice_id'],
            'payment_url' => (string) $saved['payment_url'],
            'reused' => '0',
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function isPendingIntent(array $row): bool
    {
        return (string) ($row['status'] ?? '') === 'creating'
            || strpos((string) ($row['paymos_invoice_id'] ?? ''), 'pending:') === 0;
    }

    private static function isDefinitiveCreateRejection(\Throwable $e): bool
    {
        return $e instanceof ValidationException
            || ($e instanceof ApiException && $e->statusCode() === 422);
    }

    /**
     * @param array<string, mixed> $order
     * @param array<string, mixed> $intent
     * @return array<string, mixed>
     */
    private function recoverPendingIntent(array $order, array $intent, Config $currentConfig, string $lockTransactionId): array
    {
        $payload = array(
            'project_id' => (string) $intent['project_id'],
            'amount' => (string) $intent['amount'],
            'currency' => (string) $intent['currency'],
            'external_order_id' => (string) $intent['external_order_id'],
        );
        $clientId = $this->field($order, 'customer_id');
        if ($clientId !== '' && $clientId !== '0') {
            $payload['client_id'] = $clientId;
        }
        $products = $this->normalizeProducts($order);
        if ($products !== null) {
            $payload['products'] = $products;
        }

        try {
            $response = $this->client($currentConfig, (string) $intent['environment'])->invoices()->create($payload);
        } catch (\Throwable $e) {
            if (self::isDefinitiveCreateRejection($e)) {
                $intent['status'] = 'create_failed';
                $this->store->assertLocked($lockTransactionId);
                $this->store->save($intent);
                return $intent;
            }
            throw $e;
        }

        return $this->bindCreatedInvoice($intent, $response, $lockTransactionId);
    }

    /**
     * @param array<string, mixed> $intent
     * @param array<string, mixed> $response
     * @return array<string, mixed>
     */
    private function bindCreatedInvoice(array $intent, array $response, string $lockTransactionId): array
    {
        $paymosInvoiceId = $this->responseField($response, array('invoice_id'));
        if ($paymosInvoiceId === '') {
            $paymosInvoiceId = $this->responseField($response, array('id'));
        }

        $paymentUrl = $this->responseField($response, array('payment_url'));
        if ($paymentUrl === '') {
            $paymentUrl = $this->responseField($response, array('checkout_url'));
        }
        if ($paymentUrl === '') {
            $paymentUrl = $this->responseField($response, array('url'));
        }

        if ($paymosInvoiceId === '' || $paymentUrl === '') {
            throw new \RuntimeException('Paymos invoice create response is missing invoice id or payment URL.');
        }

        $saved = $intent;
        $saved['paymos_invoice_id'] = $paymosInvoiceId;
        $saved['payment_url'] = $paymentUrl;
        // An idempotent retry after a lost create response can return an
        // invoice that is already terminal on the server (A47-01). That is an
        // observation, not an applied native payment.
        $saved['status'] = $this->snapshotStatus($this->responseField($response, array('status')));

        $this->store->assertLocked($lockTransactionId);
        $this->store->save($saved);

        return $saved;
    }

    /**
     * Whether the Paymos invoice behind a matching snapshot is still the one to
     * send the buyer to.
     *
     * A matching amount is not enough: the server answers a repeated
     * external_order_id with the same invoice whatever became of it, and a buyer
     * returning after it ended would land on an expired checkout. Its deadline is
     * the server's, not a copy kept here: confirming a network moves expires_at to
     * now + InvoiceOptions.PaymentTtl and sends no webhook. So: a row that already
     * ended unpaid is renewed at once (that final status came from the server and
     * never changes again); a paid one is kept (a second invoice would invite a
     * second payment); anything else is read back from the server (one GET) and
     * renewed only if the server says it ended unpaid or was never started before
     * its deadline (InvoiceRenewal). An invoice the server holds open — network
     * picked, funds confirming, part paid — is kept. When the server cannot be
     * reached the existing link is kept — the checkout it leads to is down just the
     * same. A 404 is not proof the invoice is gone (see closeBeforeReplacing), so
     * it goes on to the replacement, which refuses it.
     *
     * @param array<string, mixed> $row
     */
    private function keepsExistingInvoice(array $row, Config $config)
    {
        if (InvoiceRenewal::isRequired($row)) {
            return false;
        }
        if (StatusMapper::isFinalStatus(isset($row['status']) ? (string) $row['status'] : '')) {
            return true;
        }

        try {
            $invoice = $this->client($config)->invoices()->get((string) $row['paymos_invoice_id']);
        } catch (NotFoundException $e) {
            return false;
        } catch (\Exception $e) {
            return true;
        }

        if (!is_array($invoice) || !InvoiceRenewal::isRequired($invoice)) {
            return true;
        }

        $status = $this->responseField($invoice, array('status'));
        if ($status !== '') {
            $this->store->assertLocked($row['transaction_id']);
            $this->store->updateStatus((string) $row['paymos_invoice_id'], $status);
        }

        return false;
    }

    /**
     * @param array<string, mixed> $order
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private function createPayload(array $order, Config $config, $amount, $currency, $externalOrderId)
    {
        // Only the fields CreateInvoiceRequest accepts. MerchantId is NEVER
        // sent (the server derives it from project_id). No lifetime/TTL field
        // (server-side config only).
        $payload = array(
            'project_id' => $config->projectId(),
            'amount' => $amount,
            'currency' => $currency,
            'external_order_id' => $externalOrderId,
        );

        $clientId = $this->field($order, 'customer_id');
        if ($clientId !== '' && $clientId !== '0') {
            // Native Shopware customer id — never the email.
            $payload['client_id'] = $clientId;
        }

        $products = $this->normalizeProducts($order);
        if ($products !== null) {
            $payload['products'] = $products;
        }

        return $payload;
    }

    /**
     * Build a normalized product candidate from Shopware line-item attributes.
     *
     * @param mixed $title
     * @param mixed $description
     * @param mixed $quantity
     * @param mixed $unitAmount
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public static function buildProductCandidate($title, $description, $quantity, $unitAmount, array $payload = array())
    {
        $resolvedTitle = is_string($title) ? self::appendVariationOptions($title, $payload) : null;
        return array(
            'title' => $resolvedTitle,
            'description' => is_string($description) ? $description : null,
            'quantity' => $quantity,
            'unit_amount' => $unitAmount,
        );
    }

    /**
     * Whether a line item is a product nested under a line item of another
     * type (Custom Products puts the product under `customized-products`).
     * The container is not a product and the nested product is skipped as a
     * child, so a list built from the order would miss the item: the caller
     * then sends the invoice amount-only (all or nothing).
     *
     * @param mixed                 $parentId
     * @param array<string, string> $typesById type of every line item of the order, by id
     */
    public static function isProductInsideContainer(string $type, $parentId, array $typesById): bool
    {
        if ($type !== 'product' || !is_string($parentId) || $parentId === '' || !isset($typesById[$parentId])) {
            return false;
        }

        return $typesById[$parentId] !== 'product';
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function appendVariationOptions($title, array $payload)
    {
        if (trim($title) === '' || !isset($payload['options']) || !is_array($payload['options'])) {
            return $title;
        }

        $suffixes = array();
        foreach ($payload['options'] as $option) {
            if (!is_array($option) || !isset($option['option']) || !is_scalar($option['option'])) {
                continue;
            }
            $val = trim((string) $option['option']);
            if ($val !== '' && stripos($title, $val) === false && !in_array($val, $suffixes, true)) {
                $suffixes[] = $val;
            }
        }

        if ($suffixes === array()) {
            return $title;
        }

        $withOptions = $title . ' · ' . implode(' · ', $suffixes);
        $chars = preg_split('//u', $withOptions, 201, PREG_SPLIT_NO_EMPTY);
        if (is_array($chars) && count($chars) <= 200) {
            return $withOptions;
        }

        return $title;
    }

    /**
     * @param array<string, mixed> $order
     * @return array<int, array<string, mixed>>|null
     */
    private function normalizeProducts(array $order)
    {
        if (!isset($order['products']) || !is_iterable($order['products'])) {
            return null;
        }
        if (!class_exists(InvoicePresentation::class)
            || !method_exists(InvoicePresentation::class, 'normalizeProducts')
        ) {
            return null;
        }

        $candidates = array();
        foreach ($order['products'] as $candidate) {
            if (!is_array($candidate)) {
                return null;
            }
            $candidates[] = $this->prepareProductCandidate($candidate);
        }

        return InvoicePresentation::normalizeProducts($candidates);
    }

    /**
     * @param array<string, mixed> $candidate
     * @return array<string, mixed>
     */
    private function prepareProductCandidate(array $candidate)
    {
        return array(
            'title' => isset($candidate['title']) && is_string($candidate['title'])
                ? $candidate['title']
                : null,
            'description' => isset($candidate['description']) && is_string($candidate['description'])
                ? $candidate['description']
                : null,
            'quantity' => array_key_exists('quantity', $candidate) ? $candidate['quantity'] : null,
            'unit_amount' => array_key_exists('unit_amount', $candidate)
                ? $this->normalizeUnitAmountInput($candidate['unit_amount'])
                : null,
        );
    }

    /**
     * Format a string/int/float monetary amount into a plain decimal string
     * without scientific notation (PHP casts floats < 1e-4 to e.g. "5.0E-5").
     *
     * @param mixed $amount
     */
    public static function formatDecimal($amount): string
    {
        if (is_string($amount)) {
            $trimmed = trim($amount);
            if ($trimmed === '') {
                return '';
            }
            if (stripos($trimmed, 'e') !== false && is_numeric($trimmed)) {
                return self::expandScientificDecimal($trimmed);
            }
            return $trimmed;
        }
        if (is_int($amount)) {
            return (string) $amount;
        }
        if (is_float($amount) && is_finite($amount)) {
            $str = (string) $amount;
            if (stripos($str, 'e') === false) {
                return $str;
            }
            return self::expandScientificDecimal($str);
        }

        return '';
    }

    private static function expandScientificDecimal(string $value): string
    {
        if (!preg_match('/^([+-]?)([0-9]+)(?:\.([0-9]*))?[eE]([+-]?[0-9]+)$/D', $value, $matches)) {
            return $value;
        }
        $sign = $matches[1] === '-' ? '-' : '';
        $intPart = $matches[2];
        $fracPart = $matches[3];
        $exp = (int) $matches[4] - strlen($fracPart);
        if (abs($exp) > 100) {
            return '';
        }

        $digits = ltrim($intPart . $fracPart, '0');
        if ($digits === '') {
            return '0';
        }

        if ($exp >= 0) {
            return $sign . $digits . str_repeat('0', $exp);
        }

        $pointPos = strlen($digits) + $exp;
        if ($pointPos > 0) {
            $whole = substr($digits, 0, $pointPos);
            $frac = rtrim(substr($digits, $pointPos), '0');
        } else {
            $whole = '0';
            $frac = rtrim(str_repeat('0', -$pointPos) . $digits, '0');
        }

        return $frac === '' ? ($sign . $whole) : ($sign . $whole . '.' . $frac);
    }

    /**
     * @param mixed $unitAmount
     * @return string|null
     */
    private function normalizeUnitAmountInput($unitAmount)
    {
        if (is_string($unitAmount)) {
            return $unitAmount;
        }
        if (is_int($unitAmount)) {
            return (string) $unitAmount;
        }
        if (is_float($unitAmount) && is_finite($unitAmount)) {
            $formatted = self::formatDecimal($unitAmount);
            return $formatted === '' ? null : $formatted;
        }

        return null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function snapshotMatches(array $row, $amount, $currency, Config $config)
    {
        return AmountGuard::amountsEqual($row['amount'], $amount)
            && strtoupper((string) $row['currency']) === strtoupper((string) $currency)
            && (string) $row['project_id'] === $config->projectId()
            && (string) $row['environment'] === $config->environment()
            && trim((string) $row['payment_url']) !== '';
    }

    /**
     * The transaction's invoice is about to be replaced (the order changed, or
     * the invoice can no longer be paid). Cancel it on the server first, or the
     * buyer could pay both (BUG-166): the SDK cancels it, or confirms from the
     * server that it ended unpaid. Anything else — paid, still payable, 404,
     * no answer — keeps the old invoice and stops the checkout; the payment
     * handler logs the summary for manual review. A payment that still lands on
     * the old invoice reopens the transaction and goes through the amount guard
     * (OrderMapper).
     *
     * @param array<string, mixed> $row
     */
    private function closeBeforeReplacing(array $row, Config $config)
    {
        $environment = (string) $row['environment'];
        $recorded = isset($row['status']) ? (string) $row['status'] : '';
        $result = (new InvoiceReplacement(function () use ($config, $environment) {
            return $this->client($config, $environment);
        }))->close((string) $row['paymos_invoice_id'], $recorded);

        if (!$result->isClosed()) {
            throw new InvoiceReplacementBlockedException($result);
        }

        // Record the final status before the new row exists, so the old
        // invoice's own webhook (invoice.cancelled after our cancel) finds a
        // final row and is ignored as stale.
        if ($result->status() !== '' && $result->status() !== $recorded) {
            $this->store->assertLocked($row['transaction_id']);
            $this->store->updateStatus((string) $row['paymos_invoice_id'], $result->status());
        }
    }

    /**
     * @param string|null $environment The environment the invoice lives in; the selected mode by default.
     */
    private function client(Config $config, $environment = null)
    {
        if ($this->clientFactory !== null) {
            return call_user_func($this->clientFactory, $config, $environment);
        }

        return new Client($environment === null
            ? $config->clientConfig()
            : $config->clientConfigForEnvironment($environment));
    }

    /**
     * The status a new snapshot starts with: the server's non-final status, or
     * 'created' when it reported none or a final one that no native transition
     * has applied yet.
     */
    private function snapshotStatus($observedStatus)
    {
        return $observedStatus === '' || StatusMapper::isFinalStatus($observedStatus) ? 'created' : $observedStatus;
    }

    private function formatAmount($amount)
    {
        $normalized = AmountGuard::normalizeDecimal($amount);
        if ($normalized === null || $normalized === '0' || $normalized[0] === '-') {
            throw new \RuntimeException('Shopware order amount must be a positive decimal.');
        }
        return $normalized;
    }

    /**
     * @param array<string, mixed> $source
     */
    private function field(array $source, $key)
    {
        return isset($source[$key]) && is_scalar($source[$key]) ? trim((string) $source[$key]) : '';
    }

    /**
     * @param array<string, mixed> $source
     * @param array<int, string> $path
     */
    private function responseField(array $source, array $path)
    {
        $current = $source;
        foreach ($path as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return '';
            }
            $current = $current[$segment];
        }

        return is_scalar($current) ? (string) $current : '';
    }
}
