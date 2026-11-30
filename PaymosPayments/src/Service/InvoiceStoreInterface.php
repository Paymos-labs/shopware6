<?php

declare(strict_types=1);

namespace PaymosPayments\Service;

/**
 * Persistence for the per-order Paymos invoice snapshot. The snapshot is the
 * amount+currency the invoice was created for; the webhook AmountGuard and the
 * reverse-verifier compare against it, never against a live order total that a
 * later edit might have changed.
 */
interface InvoiceStoreInterface
{
    /** Serialize checkout, webhook and reconciliation for a native transaction. */
    public function synchronized($transactionId, callable $action);

    /** Fail closed if the database session lost its order mutex. */
    public function assertLocked($transactionId);

    /**
     * Latest snapshot for a Shopware order transaction id, or null.
     *
     * @param string $transactionId
     * @return array<string, mixed>|null
     */
    public function findByTransactionId($transactionId);

    /**
     * Latest snapshot of any transaction of the order, found by its external
     * order id "{orderNumber}_{renewCount}", or null.
     *
     * @param string $orderNumber
     * @return array<string, mixed>|null
     */
    public function findLatestByOrderNumber($orderNumber);

    /**
     * Snapshot whose external order id matches the webhook payload, or null.
     *
     * @param string $externalOrderId
     * @return array<string, mixed>|null
     */
    public function findByExternalOrderId($externalOrderId);

    /**
     * Insert or update a snapshot. Upsert key is external_order_id.
     *
     * @param array<string, mixed> $row
     */
    public function save(array $row);

    /**
     * Record the latest Paymos status against an invoice id (diagnostic only —
     * order state is driven by the StatusMapper action, not this column).
     *
     * @param string $paymosInvoiceId
     * @param string $status
     */
    public function updateStatus($paymosInvoiceId, $status);

    /**
     * Clear any snapshotted return_url for a transaction once the storefront
     * return bridge has consumed it so single-use payment tokens are not replayed.
     *
     * @param string $transactionId
     */
    public function clearReturnUrl($transactionId);

    /**
     * Snapshots that are not in a terminal Paymos status and were created before
     * the given cutoff — candidates for reconciliation.
     *
     * @param int $limit
     * @param int $createdBeforeUnix
     * @return array<int, array<string, mixed>>
     */
    public function findUnpaidRecent($limit, $createdBeforeUnix);
}
