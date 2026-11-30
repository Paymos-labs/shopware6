<?php

declare(strict_types=1);

use Doctrine\DBAL\ArrayParameterType;
use Paymos\Plugin\RefundIntent;
use Paymos\Plugin\RefundStates;
use Paymos\Webhook\WebhookEvent;
use PaymosPayments\Api\Controller\RefundController;
use PaymosPayments\PaymosPayments;
use PaymosPayments\Service\CheckoutProcessor;
use PaymosPayments\Service\FinalizeDecision;
use PaymosPayments\Service\InMemoryInvoiceStore;
use PaymosPayments\Service\NativeRefundGuard;
use PaymosPayments\Service\OrderMapper;
use PaymosPayments\Service\PaymosInvoiceStore;
use PaymosPayments\Service\PaymosPaymentHandler;
use PaymosPayments\Service\PaymosPaymentHandler67;
use PaymosPayments\Service\RefundWriteScope;
use PaymosPayments\Service\ShopwareGateway;
use PaymosPayments\Service\ShopwareRefundGateway;
use PaymosPayments\Service\WebhookProcessor;
use PaymosPayments\Storefront\Controller\PaymosReturnController;
use PaymosPayments\Storefront\Controller\WebhookController;
use Shopware\Core\Checkout\Order\Aggregate\OrderTransaction\OrderTransactionStateHandler;
use Shopware\Core\Checkout\Payment\Cart\RefundPaymentTransactionStruct;
use Shopware\Core\Checkout\Payment\PaymentException;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\DeleteCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\UpdateCommand;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Shopware\Core\Framework\Plugin\Context\UpdateContext;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Bug #1: ShopwareGateway::markPaid() auto-creates a real completed
 * order_transaction_capture row (random UUID v4, never legacy hash) inside
 * RefundWriteScope::run(), and is idempotent when a capture already exists.
 */
function test_sw_bug01_gateway_mark_paid_creates_real_completed_capture_inside_scope()
{
    list($db, $scope, $dal, $context) = sw_guard_fixture();
    unset($db->entities['order_transaction_capture'], $db->entities['order_transaction_capture_refund']);

    $paymentKey = str_repeat('a', 32);
    $completedStateId = array_search('completed', $db->states, true);
    $captureDb = new class($db, $completedStateId) extends \Doctrine\DBAL\Connection {
        public $guardDb;
        public $completedStateId;
        public function __construct($guardDb, $completedStateId)
        {
            $this->guardDb = $guardDb;
            $this->completedStateId = $completedStateId;
        }
        public function fetchOne($sql, $bind = [])
        {
            if (strpos($sql, 'FROM `order_transaction_capture`') !== false) {
                return count($this->guardDb->entities['order_transaction_capture'] ?? []);
            }
            if (strpos($sql, 'FROM `order_transaction`') !== false) {
                return '{"totalPrice":100}';
            }
            if (strpos($sql, 'FROM `state_machine_state`') !== false) {
                return $this->completedStateId;
            }
            if (strpos($sql, 'FROM `paymos_payment_invoice`') !== false) {
                return 'inv_bug01';
            }
            return false;
        }
    };

    $stateHandler = new class extends OrderTransactionStateHandler {
        public $paidCalls = [];
        public function paid($id, $context)
        {
            $this->paidCalls[] = $id;
        }
    };

    $captureRepo = new SwGuardRepository($dal, 'order_transaction_capture');
    $gateway = new ShopwareGateway($stateHandler, $captureDb, new SwTestLogger(), $captureRepo, $scope);

    $gateway->markPaid($paymentKey);
    assertSameValue([$paymentKey], $stateHandler->paidCalls, 'markPaid transitions order_transaction to paid');
    assertSameValue(1, $dal->writes, 'markPaid creates one order_transaction_capture through NativeRefundGuard');
    $created = array_values($db->entities['order_transaction_capture'] ?? []);
    assertSameValue(1, count($created), 'Exactly one capture stored');
    $captureId = bin2hex($created[0]['id']);
    assertSameValue(32, strlen($captureId), 'Capture id is a 32-char lowercase hex UUID');
    assertSameValue(1, preg_match('/^[a-f0-9]{12}4[a-f0-9]{3}[89ab][a-f0-9]{15}$/', $captureId), 'Capture id is RFC 4122 UUID v4');
    assertFalseValue(ShopwareRefundGateway::isLegacySyntheticCapture($paymentKey, $captureId), 'Capture id is never the legacy synthetic hash');
    assertSameValue('inv_bug01', $created[0]['external_reference'], 'Capture externalReference records paymos_invoice_id');
    assertSameValue(hex2bin($completedStateId), $created[0]['state_id'], 'Capture state is completed');
    assertSameValue(['totalPrice' => 100], $created[0]['amount'], 'Capture amount mirrors order_transaction amount');

    // Calling markPaid a second time does not create a duplicate capture.
    $gateway->markPaid($paymentKey);
    assertSameValue(1, $dal->writes, 'Idempotent markPaid does not insert a duplicate capture');

    // Verify services.xml wires order_transaction_capture.repository and RefundWriteScope into ShopwareGateway.
    $doc = new DOMDocument();
    assertTrueValue($doc->load(PAYMOS_SW_SRC_DIR . 'Resources/config/services.xml'), 'services.xml loads');
    $xpath = new DOMXPath($doc);
    $xpath->registerNamespace('s', 'http://symfony.com/schema/dic/services');
    $args = $xpath->query('//s:service[@id="PaymosPayments\Service\ShopwareGateway"]/s:argument');
    assertSameValue(5, $args->length, 'ShopwareGateway DI wiring passes capture repository and RefundWriteScope');
    assertSameValue('order_transaction_capture.repository', $args->item(3)->getAttribute('id'), '4th argument is capture repository');
    assertSameValue('PaymosPayments\Service\RefundWriteScope', $args->item(4)->getAttribute('id'), '5th argument is RefundWriteScope');
}

/**
 * Bug #2: Renewed-invoice orders (expired/cancelled/underpaid rows + 1 paid row)
 * resolve cleanly in ShopwareRefundGateway::payment(), while multiple paid rows
 * or paid + open rows still throw refund_payment_mapping_ambiguous.
 */
function test_sw_bug02_renewed_multi_row_invoice_mapping_succeeds_and_ambiguous_rejected()
{
    $paymentKey = str_repeat('a', 32);
    $makeGateway = static function (array $invoiceRows) use ($paymentKey) {
        $db = new SwNativeDb();
        $db->paymentRow = [
            'payment_key' => $paymentKey, 'amount' => '100.00', 'decimals' => '2',
            'currency' => 'USD', 'state' => 'paid', 'method' => 'paymos_crypto',
            'handler_identifier' => PaymosPaymentHandler::class,
            'paymos_invoice_id' => 'inv_placeholder', 'project_id' => 'prj_123', 'environment' => 'sandbox',
            'invoice_amount' => '100', 'invoice_currency' => 'USD', 'invoice_status' => 'paid',
            'external_order_id' => '10001_0', 'price' => '{"totalPrice":100}',
        ];
        $db->tables['paymos_payment_invoice'] = $invoiceRows;
        return new ShopwareRefundGateway($db, new SwNativeRepository(), new SwNativeRepository(),
            new SwNativeRefundStates($db), new SwNativePaymentStates($db));
    };

    // Case 1: 3 superseded rows (expired, cancelled, underpaid) + 1 paid row -> MUST succeed!
    $gwRenewed = $makeGateway([
        ['transaction_id' => $paymentKey, 'paymos_invoice_id' => 'inv_1', 'external_order_id' => '10001_0', 'status' => 'expired', 'amount' => '100', 'currency' => 'USD'],
        ['transaction_id' => $paymentKey, 'paymos_invoice_id' => 'inv_2', 'external_order_id' => '10001_1', 'status' => 'cancelled', 'amount' => '100', 'currency' => 'USD'],
        ['transaction_id' => $paymentKey, 'paymos_invoice_id' => 'inv_3', 'external_order_id' => '10001_2', 'status' => 'underpaid', 'amount' => '100', 'currency' => 'USD'],
        ['transaction_id' => $paymentKey, 'paymos_invoice_id' => 'inv_4', 'external_order_id' => '10001_3', 'status' => 'paid_over', 'amount' => '100', 'currency' => 'USD'],
    ]);
    $row = $gwRenewed->payment($paymentKey);
    assertSameValue('inv_4', $row['paymos_invoice_id'], 'Renewed order resolves the single paid/paid_over invoice');
    assertSameValue('10000', $row['amount_minor'], 'Renewed order computes minor amount');

    // Case 2: Multiple paid rows -> MUST reject as ambiguous.
    $gwDoublePaid = $makeGateway([
        ['transaction_id' => $paymentKey, 'paymos_invoice_id' => 'inv_1', 'external_order_id' => '10001_0', 'status' => 'paid', 'amount' => '100', 'currency' => 'USD'],
        ['transaction_id' => $paymentKey, 'paymos_invoice_id' => 'inv_2', 'external_order_id' => '10001_1', 'status' => 'paid_over', 'amount' => '100', 'currency' => 'USD'],
    ]);
    sw_refund_throws(static function () use ($gwDoublePaid, $paymentKey) {
        $gwDoublePaid->payment($paymentKey);
    }, 'refund_payment_mapping_ambiguous');

    // Case 3: 1 paid row + 1 open/awaiting_payment row -> MUST reject as ambiguous.
    $gwPaidAndOpen = $makeGateway([
        ['transaction_id' => $paymentKey, 'paymos_invoice_id' => 'inv_1', 'external_order_id' => '10001_0', 'status' => 'paid', 'amount' => '100', 'currency' => 'USD'],
        ['transaction_id' => $paymentKey, 'paymos_invoice_id' => 'inv_2', 'external_order_id' => '10001_1', 'status' => 'awaiting_payment', 'amount' => '100', 'currency' => 'USD'],
    ]);
    sw_refund_throws(static function () use ($gwPaidAndOpen, $paymentKey) {
        $gwPaidAndOpen->payment($paymentKey);
    }, 'refund_payment_mapping_ambiguous');
}

/**
 * Bug #3 & #18: PaymosInvoiceStore uses DBAL 4 ArrayParameterType::STRING (no
 * removed Connection::PARAM_STR_ARRAY) and UTC gmdate('Y-m-d H:i:s', ...).
 */
function test_sw_bug03_and_bug18_invoice_store_uses_dbal4_array_parameter_type_and_utc_gmdate()
{
    $previousTz = date_default_timezone_get();
    date_default_timezone_set('Asia/Tokyo'); // UTC+9 — local date() would diverge by +9h from UTC
    try {
        $conn = new class extends \Doctrine\DBAL\Connection {
            public $lastFetchAll = null;
            public $lastInsert = null;
            public $lastExec = null;
            public function __construct() {}
            public function fetchAssociative($sql, array $params = [], array $types = []) { return false; }
            public function insert($table, array $data, array $types = []) { $this->lastInsert = $data; return 1; }
            public function executeStatement($sql, array $params = [], array $types = []) { $this->lastExec = [$sql, $params]; return 1; }
            public function fetchAllAssociative($sql, array $params = [], array $types = [])
            {
                $this->lastFetchAll = ['sql' => $sql, 'params' => $params, 'types' => $types];
                return [];
            }
        };

        $store = new PaymosInvoiceStore($conn);
        $cutoffUnix = 1700000000; // 2023-11-14 22:13:20 UTC (vs 2023-11-15 07:13:20 Asia/Tokyo)
        $store->findUnpaidRecent(25, $cutoffUnix);

        assertSameValue(ArrayParameterType::STRING, $conn->lastFetchAll['types']['terminal'], 'findUnpaidRecent uses DBAL 4 ArrayParameterType::STRING');
        assertSameValue('2023-11-14 22:13:20', $conn->lastFetchAll['params']['cutoff'], 'findUnpaidRecent formats cutoff in UTC via gmdate()');

        $beforeUtc = gmdate('Y-m-d H:i:s');
        $store->save([
            'transaction_id' => 'tx_utc', 'paymos_invoice_id' => 'inv_utc', 'external_order_id' => '10099_0',
            'environment' => 'sandbox', 'project_id' => 'prj_1', 'amount' => '10.00', 'currency' => 'USD',
            'payment_url' => 'https://pay.paymos.test/inv_utc', 'status' => 'created',
        ]);
        $afterUtc = gmdate('Y-m-d H:i:s');
        assertTrueValue(
            $conn->lastInsert['created_at'] >= $beforeUtc && $conn->lastInsert['created_at'] <= $afterUtc,
            'save() writes UTC created_at even when local timezone is UTC+9'
        );

        $beforeUpdateUtc = gmdate('Y-m-d H:i:s');
        $store->updateStatus('inv_utc', 'paid');
        $afterUpdateUtc = gmdate('Y-m-d H:i:s');
        assertTrueValue(
            $conn->lastExec[1]['now'] >= $beforeUpdateUtc && $conn->lastExec[1]['now'] <= $afterUpdateUtc,
            'updateStatus() writes UTC updated_at even when local timezone is UTC+9'
        );
    } finally {
        date_default_timezone_set($previousTz);
    }
}

/**
 * Bug #4 & #10: composer.json Store compliance metadata, ~6.5.8 floor,
 * paymos/php-sdk ^1.12.0 requirement, 150-185 char descriptions, valid 128x128 plugin.png <= 30 KB.
 */
function test_sw_bug04_and_bug10_composer_metadata_and_plugin_icon_valid()
{
    $composerPath = PAYMOS_SW_PLUGIN_DIR . 'PaymosPayments/composer.json';
    $composer = json_decode((string) file_get_contents($composerPath), true, 512, JSON_THROW_ON_ERROR);

    assertSameValue('~6.5.8 || ~6.6.0 || ~6.7.0', $composer['require']['shopware/core'] ?? null, 'Bug #4: shopware/core floor bumped to ~6.5.8');
    assertSameValue('^1.12.0', $composer['require']['paymos/php-sdk'] ?? null, 'Bug #10: paymos/php-sdk ^1.12.0 declared in require');

    foreach (['en-GB', 'de-DE'] as $locale) {
        $desc = $composer['extra']['description'][$locale] ?? '';
        $len = function_exists('mb_strlen') ? mb_strlen($desc, 'UTF-8') : strlen($desc);
        assertTrueValue($len >= 150 && $len <= 185, "Bug #10: extra.description.$locale length ($len) must be 150-185 chars");
        assertTrueValue(
            isset($composer['extra']['manufacturerLink'][$locale]) && strpos($composer['extra']['manufacturerLink'][$locale], 'https://') === 0,
            "Bug #10: extra.manufacturerLink.$locale present"
        );
        assertTrueValue(
            isset($composer['extra']['supportLink'][$locale]) && strpos($composer['extra']['supportLink'][$locale], 'https://') === 0,
            "Bug #10: extra.supportLink.$locale present"
        );
    }

    assertSameValue('src/Resources/config/plugin.png', $composer['extra']['plugin-icon'] ?? null, 'Bug #10: extra.plugin-icon references src/Resources/config/plugin.png');
    $iconPath = PAYMOS_SW_PLUGIN_DIR . 'PaymosPayments/src/Resources/config/plugin.png';
    assertTrueValue(is_file($iconPath), 'Bug #10: plugin.png exists');
    $size = filesize($iconPath);
    assertTrueValue($size > 0 && $size <= 30720, 'Bug #10: plugin.png <= 30 KB');
    $img = getimagesize($iconPath);
    assertTrueValue(is_array($img) && $img[0] === 128 && $img[1] === 128 && $img[2] === IMAGETYPE_PNG, 'Bug #10: plugin.png is a valid 128x128 PNG');

    foreach (['README.md', 'README.de.md', 'README.es.md', 'README.ru.md', 'README.tr.md', 'README.zh-CN.md'] as $readme) {
        $content = (string) file_get_contents(PAYMOS_SW_PLUGIN_DIR . $readme);
        assertFalseValue(strpos($content, '6.5.7') !== false, "Bug #4: $readme must not claim 6.5.7 compatibility");
        assertContainsValue('~6.5.8 || ~6.6.0 || ~6.7.0', $content, "Bug #4: $readme documents ~6.5.8 floor");
    }
}

/**
 * Bug #7: cash_rewound on a completed full refund NEVER calls paymentStates->reopen()
 * from refunded (which throws IllegalTransitionException in Shopware 6), leaves
 * order_transaction in refunded, keeps NATIVE_REVIEW/cash_rewound, and recovers on re-completion.
 */
function test_sw_bug07_cash_rewound_never_reopens_refunded_order_transaction()
{
    $db = new SwNativeDb();
    $paymentKey = str_repeat('a', 32);
    $refundId = str_repeat('b', 32);
    $captureId = str_repeat('c', 32);
    $db->paymentRow = [
        'payment_key' => $paymentKey, 'amount' => '100.00', 'decimals' => '2',
        'currency' => 'USD', 'state' => 'paid', 'method' => 'paymos_crypto',
        'handler_identifier' => PaymosPaymentHandler::class,
        'paymos_invoice_id' => 'inv_123', 'project_id' => 'prj_123', 'environment' => 'sandbox',
        'invoice_amount' => '100', 'invoice_currency' => 'USD', 'invoice_status' => 'paid',
        'external_order_id' => '10001_0', 'price' => '{"totalPrice":100}',
    ];
    $db->refundRow = [
        'native_id' => $refundId, 'payment_key' => $paymentKey, 'capture_id' => $captureId,
        'refund_amount' => '100.00', 'capture_amount' => '100.00', 'capture_state' => 'completed',
        'refund_price' => '{"totalPrice":100}', 'capture_price' => '{"totalPrice":100}',
    ];
    $db->captures = [['id' => $captureId]];

    $refundStates = new SwNativeRefundStates($db);
    $paymentStates = new SwNativePaymentStates($db); // throws IllegalTransitionException if reopen() called on refunded!
    $gateway = new ShopwareRefundGateway($db, new SwNativeRepository(), new SwNativeRepository(), $refundStates, $paymentStates);

    $store = new \PaymosPayments\Service\RefundIntentStore($db, static function () {
        return new DateTimeImmutable('2026-10-28T00:00:00Z');
    });
    $credentials = new \PaymosPayments\Service\CredentialStore(new SwRefundConfig(), 'bug07-secret');
    sw_refund_credentials($credentials);
    $http = new SwRefundTransport($store, $db);
    $http->invoice['status'] = 'paid';
    $http->invoice['refund_summary']['full_refund_amount'] = '100';
    $client = new \Paymos\Client(new \Paymos\ClientConfig('pk_test_key', 'sk_test_key'), $http);
    $adapter = new \PaymosPayments\Service\RefundAdapter($store, $gateway, $credentials, static function () use ($client) {
        return $client;
    });

    $full = $adapter->nativeFull($refundId, Context::createDefaultContext());
    $http->withdrawals[$full['withdrawal_id']]['status'] = 'completed';
    assertSameValue('apply_completed', $adapter->reconcile($full['operation_id']), 'Full refund completes');
    assertSameValue('refunded', $db->native['state'], 'order_transaction is refunded');
    assertSameValue('completed', $db->native['refund_state'], 'capture_refund is completed');

    // Rewind on-chain: completed -> signed. Must NOT throw IllegalTransitionException!
    $http->withdrawals[$full['withdrawal_id']]['status'] = 'signed';
    assertSameValue('show_review', $adapter->reconcile($full['operation_id']), 'Rewind returns show_review without throwing');
    assertSameValue('refunded', $db->native['state'], 'order_transaction stays refunded (never reopened)');
    assertSameValue('in_progress', $db->native['refund_state'], 'capture_refund moves back to in_progress');
    assertSameValue(['refunded'], $paymentStates->calls, 'paymentStates never received illegal reopen()');
    $rewoundIntent = $store->getIntent($full['operation_id']);
    assertSameValue(RefundStates::NATIVE_REVIEW, $rewoundIntent->projectionState(), 'Intent stays in NATIVE_REVIEW');
    assertSameValue('cash_rewound', $rewoundIntent->toArray()['review_reason'], 'Intent preserves cash_rewound reason');

    // Repeated reconcile while still rewound must remain stable and never crash.
    assertSameValue('show_review', $adapter->reconcile($full['operation_id']), 'Repeated rewind reconcile does not crash');
    assertSameValue('refunded', $db->native['state'], 'order_transaction remains refunded');

    // Re-completion on-chain: signed -> completed recovers cleanly.
    $http->withdrawals[$full['withdrawal_id']]['status'] = 'completed';
    assertSameValue('resume_recovery', $adapter->reconcile($full['operation_id']), 'Re-completion recovers cleanly');
    assertSameValue('completed', $db->native['refund_state'], 'capture_refund returns to completed');
    assertSameValue('refunded', $db->native['state'], 'order_transaction stays refunded');
    assertSameValue(['refunded'], $paymentStates->calls, 'No redundant or illegal paymentStates transition');
}

/**
 * Bug #8: WebhookController and PaymosReturnController allow storefront maintenance mode.
 */
function test_sw_bug08_storefront_controllers_allow_maintenance_mode()
{
    foreach ([
        [WebhookController::class, 'handle'],
        [PaymosReturnController::class, 'handle'],
    ] as [$class, $method]) {
        $ref = new ReflectionClass($class);
        $classArgs = $ref->getAttributes(Route::class)[0]->getArguments();
        assertTrueValue(($classArgs['defaults']['allow_maintenance'] ?? false) === true, "$class class route enables allow_maintenance");
        $methodArgs = $ref->getMethod($method)->getAttributes(Route::class)[0]->getArguments();
        assertTrueValue(($methodArgs['defaults']['allow_maintenance'] ?? false) === true, "$class::$method enables allow_maintenance");
    }
}

/**
 * Bug #11 & #17: PaymosPayments::uninstall() drops all 6 tables, custom field set,
 * and encrypted credential envelopes when !keepUserData(); keepUserData() preserves all.
 * PaymosPayments::update() upserts the payment method.
 */
function test_sw_bug11_and_bug17_plugin_uninstall_cleanup_and_update_upsert()
{
    $makePlugin = static function (bool $hasCustomSet = true) {
        $db = new class($hasCustomSet) extends \Doctrine\DBAL\Connection {
            public $statements = [];
            public $hasCustomSet;
            public function __construct(bool $hasCustomSet) { $this->hasCustomSet = $hasCustomSet; }
            public function fetchOne($sql, array $params = [])
            {
                if (strpos($sql, 'FROM `custom_field_set`') !== false) {
                    return $this->hasCustomSet ? hex2bin('fe679118f650479bb08f004e93e0e5d1') : false;
                }
                return false;
            }
            public function executeStatement($sql, array $params = [])
            {
                $this->statements[] = [$sql, $params];
                return 1;
            }
        };
        $pmRepo = new class extends EntityRepository {
            public $updates = [];
            public function searchIds($criteria, $context)
            {
                return new class {
                    public function firstId() { return 'pm_paymos_id'; }
                };
            }
            public function update(array $data, $context)
            {
                $this->updates[] = $data;
            }
        };
        $sysConfig = new class extends SystemConfigService {
            public $deleted = [];
            public function delete($key, $salesChannelId = null) { $this->deleted[] = $key; }
        };
        $container = new class($db, $pmRepo, $sysConfig) {
            private $services;
            public function __construct($db, $pmRepo, $sysConfig)
            {
                $this->services = [
                    'Doctrine\\DBAL\\Connection' => $db,
                    'payment_method.repository' => $pmRepo,
                    SystemConfigService::class => $sysConfig,
                ];
            }
            public function has(string $id): bool { return isset($this->services[$id]); }
            public function get(string $id) { return $this->services[$id]; }
        };

        $plugin = new PaymosPayments();
        $plugin->setContainer($container);
        return [$plugin, $db, $pmRepo, $sysConfig];
    };

    // Bug #17: update() upserts payment method with current handlerIdentifier.
    list($plugin, $db, $pmRepo, $sysConfig) = $makePlugin();
    $plugin->update(new UpdateContext(Context::createDefaultContext()));
    assertSameValue(1, count($pmRepo->updates), 'Bug #17: update() updates payment method');
    assertSameValue(PaymosPayments::paymentHandlerClass(), $pmRepo->updates[0][0]['handlerIdentifier'], 'Bug #17: update() sets current handlerIdentifier');

    // Bug #11 (keepUserData = true): only deactivates payment method, drops/deletes nothing.
    list($pluginKeep, $dbKeep, $pmRepoKeep, $sysConfigKeep) = $makePlugin();
    $pluginKeep->uninstall(new UninstallContext(Context::createDefaultContext(), true));
    assertSameValue([], $dbKeep->statements, 'Bug #11: keepUserData=true preserves all tables/config/custom fields');
    assertSameValue([], $sysConfigKeep->deleted, 'Bug #11: keepUserData=true preserves encrypted credentials');

    // Bug #11 (keepUserData = false): drops all 6 tables, custom field set + children, and both credential envelopes.
    list($pluginDrop, $dbDrop, $pmRepoDrop, $sysConfigDrop) = $makePlugin();
    $pluginDrop->uninstall(new UninstallContext(Context::createDefaultContext(), false));
    $sqls = array_column($dbDrop->statements, 0);
    foreach ([
        'DROP TABLE IF EXISTS `paymos_payment_event`',
        'DROP TABLE IF EXISTS `paymos_payment_invoice`',
        'DROP TABLE IF EXISTS `paymos_refund_observation`',
        'DROP TABLE IF EXISTS `paymos_refund_projection`',
        'DROP TABLE IF EXISTS `paymos_refund_intent`',
        'DROP TABLE IF EXISTS `paymos_refund_installation`',
        'DELETE FROM `custom_field` WHERE `set_id` = ?',
        'DELETE FROM `custom_field_set_relation` WHERE `set_id` = ?',
        'DELETE FROM `custom_field_set` WHERE `id` = ?',
    ] as $expectedSql) {
        assertTrueValue(in_array($expectedSql, $sqls, true), 'Bug #11: uninstall executes ' . $expectedSql);
    }
    $configDeleteFound = false;
    foreach ($sqls as $sql) {
        if (strpos($sql, 'DELETE FROM `system_config`') === 0
            && strpos($sql, 'PaymosPayments.config.credentialsEnvelope') !== false
            && strpos($sql, 'PaymosPayments.config.connectStateEnvelope') !== false) {
            $configDeleteFound = true;
        }
    }
    assertTrueValue($configDeleteFound, 'Bug #11: uninstall deletes both credential envelopes from system_config');
    assertSameValue(
        ['PaymosPayments.config.credentialsEnvelope', 'PaymosPayments.config.connectStateEnvelope'],
        $sysConfigDrop->deleted,
        'Bug #11: uninstall clears both credential envelopes via SystemConfigService'
    );
}

/**
 * Bug #12: Return bridge works when webhook confirmed payment first, sorts by
 * i.updated_at DESC, txn.created_at DESC with a bounded 2-hour window, and
 * clears return_url once consumed so /checkout/finish runs once cleanly.
 */
function test_sw_bug12_return_bridge_reaches_finish_after_webhook_paid_and_clears_return_url()
{
    $capturedSql = '';
    $capturedParams = [];
    $conn = new class($capturedSql, $capturedParams) extends \Doctrine\DBAL\Connection {
        public $sql;
        public $params;
        public function __construct(&$sql, &$params) { $this->sql = &$sql; $this->params = &$params; }
        public function fetchOne($sql, array $params = [])
        {
            $this->sql = $sql;
            $this->params = $params;
            return 'txn_paid_first';
        }
    };
    $gatewayClass = new ReflectionClass(ShopwareGateway::class);
    $gateway = $gatewayClass->newInstanceWithoutConstructor();
    $gatewayClass->getProperty('connection')->setValue($gateway, $conn);

    $txId = $gateway->findLatestPendingTransactionIdForCustomer(str_repeat('1', 32), PaymosPayments::PAYMENT_METHOD_TECHNICAL_NAME);
    assertSameValue('txn_paid_first', $txId, 'Gateway resolves transaction id');
    assertContainsValue('INNER JOIN `paymos_payment_invoice` AS `i`', $capturedSql, 'Joins paymos_payment_invoice');
    assertContainsValue("`i`.`return_url` IS NOT NULL AND `i`.`return_url` <> ''", $capturedSql, 'Requires non-empty return_url');
    assertContainsValue('ORDER BY `i`.`updated_at` DESC, `txn`.`created_at` DESC', $capturedSql, 'Orders by invoice updated_at then transaction created_at');
    assertFalseValue(strpos($capturedSql, "NOT IN ('paid'") !== false, 'Does NOT exclude transactions already marked paid/failed/cancelled by webhook');
    assertTrueValue(isset($capturedParams['cutoff']) && is_string($capturedParams['cutoff']), 'Applies bounded recent time window cutoff');

    // End-to-end controller check: webhook already marked txn paid, buyer returns to /paymos/return.
    $store = new InMemoryInvoiceStore();
    $store->save([
        'transaction_id' => 'txn_paid_first', 'paymos_invoice_id' => 'inv_paid_first',
        'external_order_id' => '10010_0', 'environment' => 'sandbox', 'project_id' => 'prj_123',
        'amount' => '50.00', 'currency' => 'USD', 'payment_url' => 'https://pay.paymos.test/inv_paid_first',
        'return_url' => 'https://shop.test/payment/finalize-transaction?_sw_payment_token=tok_paid',
        'status' => 'paid', 'renew_count' => 0,
    ]);
    $fakeGw = new FakeShopwareGateway(['txn_paid_first' => 'paid']);
    $fakeGw->latestPendingTransactionId = 'txn_paid_first';
    $controller = new PaymosReturnController($store, $fakeGw);

    $scContext = new class extends SalesChannelContext {
        public function getCustomer()
        {
            return new class {
                public function getId() { return str_repeat('1', 32); }
            };
        }
    };

    $firstRedirect = $controller->handle(new Request(), $scContext);
    assertSameValue(
        'https://shop.test/payment/finalize-transaction?_sw_payment_token=tok_paid',
        $firstRedirect->getTargetUrl(),
        'First return redirects to Shopware finalize URL even after webhook already paid the transaction'
    );
    assertSameValue('', $store->findByTransactionId('txn_paid_first')['return_url'], 'return_url is cleared immediately once consumed');

    $secondRedirect = $controller->handle(new Request(), $scContext);
    assertSameValue(
        '/frontend/account/order/page',
        $secondRedirect->getTargetUrl(),
        'Second return does not replay consumed token and falls back cleanly'
    );
}

/**
 * Bug #13: NativeRefundGuard blocks DeleteCommand for order_transaction_capture,
 * order_transaction_capture_refund, and order_transaction_capture_refund_position
 * on Paymos orders while leaving non-Paymos deletes intact.
 */
function test_sw_bug13_native_refund_guard_blocks_delete_command_on_paymos_entities()
{
    list($db, $scope, $dal, $context) = sw_guard_fixture();
    $version = hex2bin(Defaults::LIVE_VERSION);

    foreach ([
        new DeleteCommand('order_transaction_capture', ['id' => sw_guard_id('c'), 'version_id' => $version]),
        new DeleteCommand('order_transaction_capture_refund', ['id' => sw_guard_id('b'), 'version_id' => $version]),
        new DeleteCommand('order_transaction_capture_refund_position', ['id' => sw_guard_id('e'), 'version_id' => $version]),
    ] as $deleteCmd) {
        sw_guard_rejected($dal, static function () use ($dal, $context, $deleteCmd) {
            $dal->write([$deleteCmd], $context);
        });
    }

    // Reparenting capture to a non-Paymos transaction in the same batch cannot bypass DeleteCommand guard.
    sw_guard_rejected($dal, static function () use ($dal, $context, $version) {
        $dal->write([
            new UpdateCommand('order_transaction_capture', ['order_transaction_id' => sw_guard_id('d')], ['id' => sw_guard_id('c'), 'version_id' => $version]),
            new DeleteCommand('order_transaction_capture_refund', ['id' => sw_guard_id('b'), 'version_id' => $version]),
        ], $context);
    });

    // Non-Paymos delete remains unaffected.
    list($otherDb, $otherScope, $otherDal, $otherContext) = sw_guard_fixture('OtherPaymentHandler', false);
    $otherDal->write([
        new DeleteCommand('order_transaction_capture_refund_position', ['id' => sw_guard_id('e'), 'version_id' => $version]),
        new DeleteCommand('order_transaction_capture_refund', ['id' => sw_guard_id('b'), 'version_id' => $version]),
        new DeleteCommand('order_transaction_capture', ['id' => sw_guard_id('c'), 'version_id' => $version]),
    ], $otherContext);
    assertSameValue(3, $otherDal->writes, 'Non-Paymos deletes remain allowed');
}

/**
 * Bug #14: Legal order_transaction transitions in FinalizeDecision, OrderMapper,
 * and WebhookProcessor (chargeback, reminded, paid_partially, authorized, cancel on failed).
 */
function test_sw_bug14_finalize_decision_and_order_mapper_legal_state_transitions()
{
    // FinalizeDecision: failed/cancelled checked BEFORE $cancel; chargeback is paid-family.
    assertSameValue(FinalizeDecision::FAIL, FinalizeDecision::decide(true, 'failed'), 'Cancel link on already-failed tx returns FAIL (no illegal failed->cancelled)');
    assertSameValue(FinalizeDecision::CANCEL, FinalizeDecision::decide(true, 'cancelled'), 'Cancel link on cancelled tx returns CANCEL');
    assertSameValue(FinalizeDecision::COMPLETE, FinalizeDecision::decide(true, 'chargeback'), 'Cancel link on chargeback tx returns COMPLETE');
    assertSameValue(FinalizeDecision::COMPLETE, FinalizeDecision::decide(false, 'chargeback'), 'Normal return on chargeback tx returns COMPLETE');

    // OrderMapper: chargeback is in PAID_STATES & TERMINAL_STATES (never downgraded or re-paid).
    foreach ([
        ['invoice.cancelled', 'cancelled'],
        ['invoice.underpaid', 'underpaid'],
        ['invoice.confirming', 'confirming'],
        ['invoice.paid', 'paid'],
    ] as [$type, $status]) {
        $gw = new FakeShopwareGateway(['txn_1' => 'chargeback']);
        $paid = (new OrderMapper($gw))->apply(sw_mapper_event($type, $status), sw_mapper_row(), false);
        assertFalseValue($paid, "chargeback + $type does not mark paid");
        assertSameValue(0, count($gw->transitions), "chargeback + $type triggers zero transitions");
        assertSameValue('chargeback', $gw->states['txn_1'], "chargeback state stays intact on $type");
    }

    // WebhookProcessor also accepts chargeback as paid-family without flagging payment_review.
    sw_write_generated_config();
    $gwCb = new FakeShopwareGateway(['txn_1' => 'chargeback']);
    $storeCb = sw_seeded_store();
    $procCb = new WebhookProcessor($gwCb, $storeCb, new \Paymos\Webhook\InMemoryEventStore(), static function () {
        return sw_reverse_client();
    });
    $bodyCb = json_encode(sw_invoice_event('evt_cb_paid', 'invoice.paid', 'paid'));
    $resCb = $procCb->handle($bodyCb, sw_signed_header('whsec_sandbox', $bodyCb, 1709000000), sw_settings(), 1709000000);
    assertSameValue(200, $resCb->statusCode(), 'WebhookProcessor acknowledges paid on chargeback tx');
    assertSameValue('paid', $storeCb->findByExternalOrderId('10001_0')['status'], 'Does not enter payment_review on chargeback tx');

    // OrderMapper: reminded -> fail reopens first then fails (no IllegalTransitionException).
    $gwRemFail = new FakeShopwareGateway(['txn_1' => 'reminded']);
    (new OrderMapper($gwRemFail))->apply(sw_mapper_event('invoice.underpaid', 'underpaid'), sw_mapper_row(), false);
    assertSameValue('failed', $gwRemFail->states['txn_1'], 'reminded transitions to failed via reopen');
    assertSameValue(['reopen', 'failed'], array_column($gwRemFail->transitions, 'action'), 'reminded reopens before fail');

    // OrderMapper: reminded -> cancel reopens first then cancels (no IllegalTransitionException).
    $gwRemCancel = new FakeShopwareGateway(['txn_1' => 'reminded']);
    (new OrderMapper($gwRemCancel))->apply(sw_mapper_event('invoice.expired', 'expired'), sw_mapper_row(), false);
    assertSameValue('cancelled', $gwRemCancel->states['txn_1'], 'reminded transitions to cancelled via reopen');
    assertSameValue(['reopen', 'cancelled'], array_column($gwRemCancel->transitions, 'action'), 'reminded reopens before cancel');

    // OrderMapper: paid_partially must NEVER be failed or cancelled.
    foreach ([['invoice.underpaid', 'underpaid'], ['invoice.expired', 'expired'], ['invoice.cancelled', 'cancelled']] as [$type, $status]) {
        $gwPartial = new FakeShopwareGateway(['txn_1' => 'paid_partially']);
        (new OrderMapper($gwPartial))->apply(sw_mapper_event($type, $status), sw_mapper_row(), false);
        assertSameValue('paid_partially', $gwPartial->states['txn_1'], "paid_partially is preserved on $type");
        assertSameValue(0, count($gwPartial->transitions), "paid_partially performs zero transitions on $type");
    }

    // OrderMapper: authorized skips reopen() on confirming / awaiting_payment (reopen from authorized is illegal in Shopware).
    foreach ([['invoice.confirming', 'confirming'], ['invoice.awaiting_payment', 'awaiting_payment']] as [$type, $status]) {
        $gwAuth = new FakeShopwareGateway(['txn_1' => 'authorized']);
        (new OrderMapper($gwAuth))->apply(sw_mapper_event($type, $status), sw_mapper_row(), false);
        assertSameValue('authorized', $gwAuth->states['txn_1'], "authorized stays authorized on $type");
        assertSameValue(0, count($gwAuth->transitions), "authorized skips illegal reopen() on $type");
    }
}

/**
 * Bug #15: Both PaymosPaymentHandler::refund() (6.5/6.6) and PaymosPaymentHandler67::refund() (6.7)
 * wrap pre-submission failures in PaymentException::refundInterrupted($refundId, $e->getMessage(), $e).
 */
function test_sw_bug15_both_handlers_wrap_refund_failures_in_payment_exception()
{
    $refundId = str_repeat('b', 32);
    $credentials = new \PaymosPayments\Service\CredentialStore(new SwRefundConfig(), 'bug15-secret');

    foreach ([PaymosPaymentHandler::class, PaymosPaymentHandler67::class] as $class) {
        // Case 1: missing refundAdapter -> wrapped in PaymentException::refundInterrupted.
        $handlerNoAdapter = new $class(
            new CheckoutProcessor(new InMemoryInvoiceStore()),
            new FakeShopwareGateway(),
            new SwTestSystemConfig(),
            new SwTestLogger(),
            $credentials,
            null
        );
        $arg = $class === PaymosPaymentHandler::class ? $refundId : new RefundPaymentTransactionStruct($refundId);
        $caught = null;
        try {
            $handlerNoAdapter->refund($arg, Context::createDefaultContext());
        } catch (PaymentException $e) {
            $caught = $e;
        }
        assertTrueValue($caught instanceof PaymentException, "$class wraps missing adapter in PaymentException");
        assertSameValue(PaymentException::PAYMENT_REFUND_INTERRUPTED, $caught->getErrorCode(), "$class uses refundInterrupted error code");
        assertSameValue($refundId, $caught->getParameter('refundId'), "$class preserves refundId parameter");
        assertTrueValue($caught->getPrevious() instanceof \RuntimeException, "$class preserves previous exception");
        assertContainsValue('refund_adapter_unavailable', $caught->getMessage(), "$class includes original message");

        // Case 2: pre-submission failure inside RefundAdapter (e.g. missing capability) -> wrapped in PaymentException::refundInterrupted.
        list($db, $store, $native, $creds2, $http, $adapter) = sw_refunds();
        sw_refund_credentials($creds2, ['capabilities' => []]);
        $handlerWithAdapter = new $class(
            new CheckoutProcessor(new InMemoryInvoiceStore()),
            new FakeShopwareGateway(),
            new SwTestSystemConfig(),
            new SwTestLogger(),
            $creds2,
            $adapter
        );
        $caught2 = null;
        try {
            $handlerWithAdapter->refund($arg, Context::createDefaultContext());
        } catch (PaymentException $e) {
            $caught2 = $e;
        }
        assertTrueValue($caught2 instanceof PaymentException, "$class wraps pre-submission adapter error in PaymentException");
        assertSameValue(PaymentException::PAYMENT_REFUND_INTERRUPTED, $caught2->getErrorCode(), "$class uses refundInterrupted for pre-submission error");
        assertContainsValue('refund_reconnect_required', $caught2->getMessage(), "$class surfaces adapter refusal reason");
    }
}

/**
 * Bug #16: Zero double-quoted SQL string literals anywhere in PaymosPayments/src/.
 */
function test_sw_bug16_zero_double_quoted_sql_string_literals_in_plugin_source()
{
    $iter = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(PAYMOS_SW_SRC_DIR, FilesystemIterator::SKIP_DOTS));
    $scanned = 0;
    foreach ($iter as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }
        $scanned++;
        $src = (string) file_get_contents($file->getPathname());
        assertFalseValue(strpos($src, '"$.') !== false, 'No double-quoted JSON path in ' . $file->getFilename());
        assertFalseValue(strpos($src, 'NOT IN ("') !== false, 'No double-quoted SQL IN list in ' . $file->getFilename());
        assertFalseValue(strpos($src, 'IN ("') !== false, 'No double-quoted SQL IN literal in ' . $file->getFilename());
    }
    assertTrueValue($scanned >= 20, 'Scanned all plugin PHP source files');
}

/**
 * Bug #21: All 5 non-English storefront snippet files contain real localized
 * translations for paymosPayments.reviewRequired.heading and .message.
 */
function test_sw_bug21_storefront_review_snippets_are_translated_in_all_non_english_locales()
{
    $files = sw_storefront_snippet_files();
    $en = json_decode((string) file_get_contents($files['en-GB']), true, 512, JSON_THROW_ON_ERROR);
    $enHeading = sw_snippet_value($en, 'paymosPayments.reviewRequired.heading');
    $enMessage = sw_snippet_value($en, 'paymosPayments.reviewRequired.message');

    foreach (['de-DE', 'es-ES', 'ru-RU', 'tr-TR', 'zh-CN'] as $locale) {
        $tree = json_decode((string) file_get_contents($files[$locale]), true, 512, JSON_THROW_ON_ERROR);
        $heading = sw_snippet_value($tree, 'paymosPayments.reviewRequired.heading');
        $message = sw_snippet_value($tree, 'paymosPayments.reviewRequired.message');
        assertTrueValue($heading !== null && $heading !== $enHeading, "$locale heading must be translated, not copied from English");
        assertTrueValue($message !== null && $message !== $enMessage, "$locale message must be translated, not copied from English");
    }
}

/**
 * Bug #23: Float totals < 1e-4 (which PHP casts to scientific notation like 5.0E-5)
 * format cleanly without scientific notation across ShopwareGateway, PaymosPaymentHandler,
 * CheckoutProcessor, OrderMapper, and ShopwareRefundGateway.
 */
function test_sw_bug23_sub_1e4_float_totals_format_without_scientific_notation()
{
    assertSameValue('0.00005', CheckoutProcessor::formatDecimal(0.00005), 'Float 5.0E-5 formats cleanly');
    assertSameValue('0.0000123', CheckoutProcessor::formatDecimal(0.0000123), 'Float 1.23E-5 formats cleanly');
    assertSameValue('0.00005', CheckoutProcessor::formatDecimal('5.0E-5'), 'Scientific string 5.0E-5 formats cleanly');

    // 1. ShopwareGateway::orderContext() decodes {"totalPrice":0.00005} without "5.0E-5".
    $conn = new class extends \Doctrine\DBAL\Connection {
        public function __construct() {}
        public function fetchAssociative($sql, array $params = [])
        {
            return [
                'order_number' => '10099',
                'amount' => '{"totalPrice":0.00005}',
                'currency' => 'BTC',
                'customer_id' => 'cust_small',
                'sales_channel_id' => 'sc_1',
            ];
        }
        public function fetchAllAssociative($sql, array $params = []) { return []; }
    };
    $gwClass = new ReflectionClass(ShopwareGateway::class);
    $gw = $gwClass->newInstanceWithoutConstructor();
    $gwClass->getProperty('connection')->setValue($gw, $conn);
    $ctx = $gw->orderContext('txn_small');
    assertSameValue('0.00005', $ctx['amount'], 'ShopwareGateway::orderContext formats < 1e-4 float without scientific notation');

    // 2. PaymosPaymentHandler (6.5/6.6) and CheckoutProcessor handle < 1e-4 float totals cleanly.
    sw_write_generated_config();
    $invoices = new FakePaymosInvoices();
    $handler = sw_handlers($invoices, new SwTestLogger())['6.5/6.6'];
    $handler['change'](['amount' => '0.00005', 'currency' => 'BTC']); // SwTestAsyncTransaction casts to (float) 5.0E-5!
    $redirect = $handler['pay']();
    assertSameValue('https://pay.paymos.test/inv_123', $redirect->getTargetUrl(), 'PaymosPaymentHandler creates invoice for < 1e-4 float');
    assertSameValue('0.00005', $invoices->payloads[0]['amount'], 'Checkout payload sends plain decimal 0.00005');

    // 3. OrderMapper completes payment when currentOrder carries float 0.00005.
    $fakeGw = new FakeShopwareGateway(['txn_1' => 'in_progress']);
    $fakeGw->orderContexts['txn_1'] = ['amount' => 0.00005, 'currency' => 'BTC'];
    $paid = (new OrderMapper($fakeGw))->apply(
        sw_mapper_event('invoice.paid', 'paid', ['amount' => '0.00005', 'currency' => 'BTC']),
        sw_mapper_row(['amount' => '0.00005', 'currency' => 'BTC']),
        false
    );
    assertTrueValue($paid, 'OrderMapper accepts < 1e-4 float order total without scientific notation mismatch');
    assertSameValue('paid', $fakeGw->states['txn_1'], 'Transaction transitions to paid');

    // 4. ShopwareRefundGateway handles scientific-notation JSON totalPrice strings.
    $refundDb = new SwNativeDb();
    $paymentKey = str_repeat('a', 32);
    $refundDb->paymentRow = [
        'payment_key' => $paymentKey, 'amount' => '5.0E-5', 'decimals' => '5',
        'currency' => 'BTC', 'state' => 'paid', 'method' => 'paymos_crypto',
        'handler_identifier' => PaymosPaymentHandler::class,
        'paymos_invoice_id' => 'inv_123', 'project_id' => 'prj_123', 'environment' => 'sandbox',
        'invoice_amount' => '0.00005', 'invoice_currency' => 'BTC', 'invoice_status' => 'paid',
        'external_order_id' => '10099_0', 'price' => '{"totalPrice":0.00005}',
    ];
    $refundGw = new ShopwareRefundGateway($refundDb, new SwNativeRepository(), new SwNativeRepository(),
        new SwNativeRefundStates($refundDb), new SwNativePaymentStates($refundDb));
    $payment = $refundGw->payment($paymentKey);
    assertSameValue('0.00005', $payment['amount'], 'ShopwareRefundGateway normalizes 5.0E-5 to 0.00005');
    assertSameValue('5', $payment['amount_minor'], 'ShopwareRefundGateway computes exact minor units for 0.00005');
}
