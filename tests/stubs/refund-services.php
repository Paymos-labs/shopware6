<?php

declare(strict_types=1);

namespace Shopware\Core\Checkout\Order\Aggregate\OrderTransactionCaptureRefund {
    if (!class_exists(OrderTransactionCaptureRefundStateHandler::class)) {
        class OrderTransactionCaptureRefundStateHandler {}
    }
}

namespace Shopware\Core\Checkout\Order\Aggregate\OrderTransaction {
    if (!class_exists(OrderTransactionStateHandler::class)) {
        class OrderTransactionStateHandler {}
    }
}

namespace {
    class SwNativeRefundStates extends \Shopware\Core\Checkout\Order\Aggregate\OrderTransactionCaptureRefund\OrderTransactionCaptureRefundStateHandler
    {
        public $db;
        public $calls = [];
        public function __construct($db) { $this->db = $db; }
        private function record($action, $state, $id, $context, array $allowedFrom)
        {
            assertTrueValue($context->hasState(\Shopware\Core\Framework\Context::SKIP_TRIGGER_FLOW), 'Native transition suppresses core FlowBuilder');
            $current = $this->db->native['refund_state'];
            if (!in_array($current, $allowedFrom, true)) {
                throw new \RuntimeException('IllegalTransitionException: order_transaction_capture_refund cannot ' . $action . ' from ' . $current);
            }
            $this->calls[] = [$action, $id, $context];
            $this->db->native['refund_state'] = $state;
        }
        public function process($id, $context) { $this->record('process', 'in_progress', $id, $context, ['open']); }
        public function complete($id, $context) { $this->record('complete', 'completed', $id, $context, ['in_progress']); }
        public function fail($id, $context) { $this->record('fail', 'failed', $id, $context, ['open', 'in_progress']); }
        public function cancel($id, $context) { $this->record('cancel', 'cancelled', $id, $context, ['open', 'in_progress']); }
        public function reopen($id, $context) { $this->record('reopen', 'open', $id, $context, ['in_progress', 'completed', 'failed', 'cancelled']); }
    }

    class SwNativePaymentStates extends \Shopware\Core\Checkout\Order\Aggregate\OrderTransaction\OrderTransactionStateHandler
    {
        public $db;
        public $calls = [];
        public function __construct($db) { $this->db = $db; }
        private function record($action, $state, $context, array $allowedFrom)
        {
            assertTrueValue($context->hasState(\Shopware\Core\Framework\Context::SKIP_TRIGGER_FLOW), 'Aggregate transition suppresses native mail');
            $current = $this->db->native['state'];
            if (!in_array($current, $allowedFrom, true)) {
                throw new \RuntimeException('IllegalTransitionException: order_transaction cannot ' . $action . ' from ' . $current);
            }
            $this->calls[] = $state;
            $this->db->native['state'] = $state;
        }
        // Mirror real Shopware 6 OrderTransactionStates: `refunded` has NO `reopen` transition!
        public function refund($id, $context) { $this->record('refund', 'refunded', $context, ['paid', 'refunded_partially']); }
        public function reopen($id, $context) { $this->record('reopen', 'open', $context, ['cancelled', 'failed', 'in_progress', 'reminded', 'paid', 'paid_partially', 'refunded_partially']); }
        public function paid($id, $context) { $this->record('paid', 'paid', $context, ['open', 'in_progress', 'authorized', 'reminded', 'paid_partially']); }
    }

    class SwNativeDb extends SwRefundDb
    {
        public $paymentRow;
        public $refundRow;
        public $others = 0;
        public $positions = 0;
        public $captures = [];
        public function fetchAssociative($sql, $bind = [])
        {
            if (strpos($sql, 'FROM order_transaction t') !== false) {
                if (isset($this->tables['paymos_payment_invoice']) && $this->tables['paymos_payment_invoice'] !== []) {
                    $paidRows = array_values(array_filter($this->tables['paymos_payment_invoice'], static function ($r) use ($bind) {
                        return (string) ($r['transaction_id'] ?? '') === (string) $bind[0]
                            && in_array($r['status'] ?? '', ['paid', 'paid_over'], true);
                    }));
                    if ($paidRows === []) {
                        return false;
                    }
                    $latest = end($paidRows);
                    return array_replace($this->paymentRow, [
                        'state' => $this->native['state'],
                        'paymos_invoice_id' => $latest['paymos_invoice_id'],
                        'project_id' => $latest['project_id'] ?? $this->paymentRow['project_id'],
                        'environment' => $latest['environment'] ?? $this->paymentRow['environment'],
                        'external_order_id' => $latest['external_order_id'] ?? $this->paymentRow['external_order_id'],
                        'invoice_amount' => $latest['amount'] ?? $this->paymentRow['invoice_amount'],
                        'invoice_currency' => $latest['currency'] ?? $this->paymentRow['invoice_currency'],
                        'invoice_status' => $latest['status'],
                    ]);
                }
                return array_replace($this->paymentRow, ['state' => $this->native['state']]);
            }
            if (strpos($sql, 'FROM order_transaction_capture_refund r') !== false) {
                return array_replace($this->refundRow, ['refund_state' => $this->native['refund_state']]);
            }
            return parent::fetchAssociative($sql, $bind);
        }
        public function fetchAllAssociative($sql, $bind = [])
        {
            if (strpos($sql, 'SELECT LOWER(HEX(id)) AS id FROM order_transaction_capture') === 0) { return $this->captures; }
            return parent::fetchAllAssociative($sql, $bind);
        }
        public function fetchOne($sql, $bind = [])
        {
            if (strpos($sql, 'SELECT COUNT(*) FROM paymos_payment_invoice') === 0) {
                if (isset($this->tables['paymos_payment_invoice']) && $this->tables['paymos_payment_invoice'] !== []) {
                    $rows = array_filter($this->tables['paymos_payment_invoice'], static function ($r) use ($bind) {
                        return (string) ($r['transaction_id'] ?? '') === (string) $bind[0];
                    });
                    if (strpos($sql, "status IN ('paid', 'paid_over')") !== false) {
                        return count(array_filter($rows, static function ($r) {
                            return in_array($r['status'] ?? '', ['paid', 'paid_over'], true);
                        }));
                    }
                    if (strpos($sql, "status NOT IN ('paid', 'paid_over', 'expired', 'cancelled', 'underpaid')") !== false) {
                        return count(array_filter($rows, static function ($r) {
                            return !in_array($r['status'] ?? '', ['paid', 'paid_over', 'expired', 'cancelled', 'underpaid'], true);
                        }));
                    }
                    return count($rows);
                }
                if (strpos($sql, "status NOT IN ('paid', 'paid_over', 'expired', 'cancelled', 'underpaid')") !== false) {
                    return 0;
                }
                return 1;
            }
            if (strpos($sql, 'SELECT COUNT(*) FROM order_transaction_capture_refund_position') === 0) { return $this->positions; }
            if (strpos($sql, 'SELECT COUNT(*) FROM order_transaction_capture_refund r') === 0) { return $this->others; }
            if (strpos($sql, 'SELECT LOWER(HEX(s.id))') === 0) { return str_repeat('f', 32); }
            return parent::fetchOne($sql, $bind);
        }
    }

    class SwNativeRepository extends \Shopware\Core\Framework\DataAbstractionLayer\EntityRepository
    {
        public $writes = [];
        public function create($data, $context) { $this->writes[] = $data; }
    }
}
