<?php

declare(strict_types=1);

namespace PaymosPayments\Service;

use Paymos\Plugin\AmountGuard;
use Paymos\Plugin\StatusMapper;
use Paymos\Webhook\WebhookEvent;

/**
 * Maps a verified Paymos invoice event onto a Shopware order transaction state
 * transition. The transition is driven ONLY by
 * {@see StatusMapper::invoiceAction()} -> ACTION_* — never by hardcoded status
 * strings — and is protected by a roll-back guard and the SDK AmountGuard.
 *
 * Shopware order-transaction states the mapper drives (via the gateway):
 *   ACTION_PAYMENT_COMPLETE (invoice.paid / paid_over) -> paid
 *   ACTION_CONFIRMING / ACTION_AWAITING_PAYMENT        -> reopen (stays open)
 *   ACTION_FAIL_ORDER (invoice.underpaid)              -> failed
 *   ACTION_CANCEL_ORDER (invoice.expired / cancelled)  -> cancelled
 *   ACTION_MANUAL_REVIEW                               -> hold + log (no paid)
 *   ACTION_IGNORE                                      -> leave unchanged
 */
final class OrderMapper
{
    /** Shopware technical state names that mean "at or past paid". */
    private const PAID_STATES = array('paid', 'refunded', 'refunded_partially', 'chargeback');

    /**
     * All terminal order-transaction states. The Shopware state machine has no
     * transition between two terminal states (e.g. failed->cancel, cancelled->fail,
     * cancelled->paid all throw IllegalTransitionException), so a webhook that would
     * move the transaction from one terminal state to a DIFFERENT one must be
     * handled explicitly — never blindly forwarded to the state handler (that 400s
     * and the server retries forever).
     */
    private const TERMINAL_STATES = array('paid', 'refunded', 'refunded_partially', 'chargeback', 'cancelled', 'failed');

    /** @var ShopwareGatewayInterface */
    private $gateway;

    public function __construct(ShopwareGatewayInterface $gateway)
    {
        $this->gateway = $gateway;
    }

    /**
     * Apply a verified event to the order transaction described by $row.
     *
     * @param array<string, mixed> $row    The persisted invoice snapshot.
     * @param bool                 $debug  Whether routine diagnostics are logged.
     * @return bool                        True when the order was marked paid.
     */
    public function apply(WebhookEvent $event, array $row, $debug)
    {
        $action = StatusMapper::invoiceAction($event->type(), $event->status());
        if ($action === StatusMapper::ACTION_IGNORE) {
            if ($debug) {
                $this->gateway->log('Paymos ignored a non-actionable invoice event. Invoice: ' . $event->invoiceId());
            }
            return false;
        }

        $transactionId = (string) $row['transaction_id'];
        $currentState = $this->gateway->transactionState($transactionId);

        // Roll-back guard: out-of-order delivery (a stale confirming, a late
        // cancelled/expired/underpaid after paid) must never downgrade an
        // already-paid transaction. Reverse-verify covers forgery, not order.
        if ($this->wouldRollBackPaid($currentState, $action)) {
            if ($debug) {
                $this->gateway->log('Paymos ignored a stale invoice status after payment completed. Invoice: ' . $event->invoiceId());
            }
            return false;
        }

        // The CMS may have committed before the invoice snapshot was saved.
        if ($action === StatusMapper::ACTION_PAYMENT_COMPLETE && in_array($currentState, self::PAID_STATES, true)) {
            $this->gateway->paymentReview($transactionId, $event->invoiceId(), $event->status(), '');
            return false;
        }

        if ($action === StatusMapper::ACTION_PAYMENT_COMPLETE) {
            $currentOrder = $this->gateway->orderContext($transactionId);
            if (!is_array($currentOrder)) {
                throw new \RuntimeException('Shopware order transaction could not be read before payment.');
            }
            if (!$this->amountSafe($event, $row, $currentOrder)) {
                $reason = 'Paymos payment needs manual review. ' . AmountGuard::mismatchSummary(
                    $row['amount'],
                    $row['currency'],
                    isset($currentOrder['amount']) ? (string) $currentOrder['amount'] : '',
                    isset($currentOrder['currency']) ? (string) $currentOrder['currency'] : '',
                    $event->orderAmount(),
                    $event->orderCurrency()
                );
                $this->gateway->paymentReview($transactionId, $event->invoiceId(), $event->status(), $reason);
                $this->gateway->log($reason);
                return false;
            }
            // Terminal non-paid transactions (cancelled / failed) must never be
            // reopened automatically to paid: record manual review and leave the
            // terminal state intact.
            if (in_array($currentState, self::TERMINAL_STATES, true)) {
                $reason = sprintf(
                    'Paymos payment %s arrived for a terminal (%s) Shopware transaction; automatic reopen to paid is blocked. Manual review required.',
                    $event->invoiceId(),
                    $currentState
                );
                $this->gateway->paymentReview($transactionId, $event->invoiceId(), $event->status(), $reason);
                $this->gateway->log($reason, array(
                    'transaction_id' => $transactionId,
                    'invoice_id' => $event->invoiceId(),
                    'current_state' => $currentState,
                ));
                return false;
            }
            $this->gateway->markPaid($transactionId);
            $this->gateway->paymentReview($transactionId, $event->invoiceId(), $event->status(), '');
            return true;
        }

        if ($action === StatusMapper::ACTION_FAIL_ORDER) {
            // Never attempt a cross-terminal transition (cancelled -> fail is illegal
            // and would throw -> 400 -> retry loop) and never fail paid_partially
            // (no legal transition and partial money is already recorded).
            if ($this->isTerminal($currentState) || $currentState === 'paid_partially') {
                return false;
            }
            if ($currentState === 'reminded') {
                $this->gateway->reopen($transactionId);
            }
            $this->gateway->markFailed($transactionId);
            return false;
        }

        if ($action === StatusMapper::ACTION_CANCEL_ORDER) {
            // Same: failed -> cancel is illegal and paid_partially must not be cancelled.
            if ($this->isTerminal($currentState) || $currentState === 'paid_partially') {
                return false;
            }
            if ($currentState === 'reminded') {
                $this->gateway->reopen($transactionId);
            }
            $this->gateway->markCancelled($transactionId);
            return false;
        }

        if ($action === StatusMapper::ACTION_AWAITING_PAYMENT || $action === StatusMapper::ACTION_CONFIRMING) {
            // Confirming and the reorg regression both keep the transaction
            // open/awaiting; reopen only if it had moved off "open" — but never out
            // of a terminal state (would be a downgrade / illegal transition).
            $this->reopenIfNeeded($transactionId, $currentState);
            return false;
        }

        // ACTION_MANUAL_REVIEW and anything unexpected: hold, never mark paid.
        $this->gateway->log('Paymos invoice needs manual review. Invoice: ' . $event->invoiceId() . ', status: ' . $event->status());
        return false;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function amountSafe(WebhookEvent $event, array $row, array $currentOrder)
    {
        $currentAmount = array_key_exists('amount', $currentOrder)
            ? CheckoutProcessor::formatDecimal($currentOrder['amount'])
            : '';
        return AmountGuard::isSafeToComplete(
            $row['amount'],
            $row['currency'],
            $currentAmount,
            isset($currentOrder['currency']) ? (string) $currentOrder['currency'] : '',
            $event->orderAmount(),
            $event->orderCurrency()
        );
    }

    private function wouldRollBackPaid($currentState, $action)
    {
        if (!in_array($currentState, self::PAID_STATES, true)) {
            return false;
        }

        return in_array($action, array(
            StatusMapper::ACTION_CONFIRMING,
            StatusMapper::ACTION_AWAITING_PAYMENT,
            StatusMapper::ACTION_FAIL_ORDER,
            StatusMapper::ACTION_CANCEL_ORDER,
        ), true);
    }

    private function isTerminal($currentState)
    {
        return in_array($currentState, self::TERMINAL_STATES, true);
    }

    private function reopenIfNeeded($transactionId, $currentState)
    {
        // Never reopen terminal or partially-paid transactions (prevents
        // awaiting_payment/confirming from unlocking a cancelled/failed order
        // so a subsequent invoice.paid could mark it paid).
        if ($this->isTerminal($currentState) || $currentState === 'paid_partially') {
            return;
        }

        // "open" is already the awaiting state and needs no transition.
        // Shopware also has no `reopen` transition from `authorized`.
        if ($currentState !== '' && $currentState !== 'open' && $currentState !== 'in_progress' && $currentState !== 'authorized') {
            $this->gateway->reopen($transactionId);
        }
    }
}
