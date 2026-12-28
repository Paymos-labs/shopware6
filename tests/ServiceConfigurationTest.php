<?php

declare(strict_types=1);

function test_sw_service_configuration_nullable_factory_keeps_constructor_positions()
{
    $file = PAYMOS_SW_SRC_DIR . 'Resources/config/services.xml';
    $document = new DOMDocument();
    assertTrueValue($document->load($file), 'Service XML must be well formed.');
    $xpath = new DOMXPath($document);
    $xpath->registerNamespace('s', 'http://symfony.com/schema/dic/services');
    $arguments = $xpath->query('//s:service[@id="PaymosPayments\Service\WebhookProcessor"]/s:argument');
    assertSameValue(5, $arguments->length, 'Webhook constructor argument count must remain fixed.');
    $expected = array('PaymosPayments\Service\ShopwareGateway', 'PaymosPayments\Service\PaymosInvoiceStore',
        'PaymosPayments\Service\EventStore', null, 'PaymosPayments\Service\RefundAdapter');
    foreach ($expected as $index => $id) {
        $argument = $arguments->item($index);
        if ($id === null) {
            assertSameValue('', $argument->getAttribute('type'), 'Symfony null uses untyped literal, not unsupported type=null.');
            assertSameValue('null', trim($argument->textContent), 'The nullable factory remains real PHP null.');
        } else {
            assertSameValue('service', $argument->getAttribute('type'), 'Adjacent constructor arguments remain service references.');
            assertSameValue($id, $argument->getAttribute('id'), 'Adjacent dependency order remains unchanged.');
        }
    }
    assertSameValue(0, $xpath->query('//s:argument[@type="null"]')->length, 'No invalid null types may remain.');
}

function test_sw_credential_store_mode_resolves_per_sales_channel_and_di_wiring()
{
    $sysConfig = new class extends \Shopware\Core\System\SystemConfig\SystemConfigService {
        /** @var array<string, string> */
        public $values = array(
            'global' => 'sandbox',
            'sc_live' => 'live',
            'sc_invalid' => 'staging',
        );

        public function getString(string $key, ?string $salesChannelId = null): string
        {
            if ($key !== 'PaymosPayments.config.mode') {
                return '';
            }
            if ($salesChannelId !== null && array_key_exists($salesChannelId, $this->values)) {
                return $this->values[$salesChannelId];
            }

            return $this->values['global'];
        }

        public function get(string $key, ?string $salesChannelId = null)
        {
            return $this->getString($key, $salesChannelId);
        }
    };

    $store = new \PaymosPayments\Service\CredentialStore($sysConfig, 'test-secret');
    assertSameValue('sandbox', $store->mode(null), 'Global mode defaults to sandbox.');
    assertSameValue('live', $store->mode('sc_live'), 'Per-sales-channel live override is resolved.');
    assertSameValue('sandbox', $store->mode('sc_invalid'), 'Invalid channel mode falls back safely to sandbox.');
    assertSameValue('sandbox', $store->mode('sc_unknown'), 'Unknown channel inherits global mode.');

    $file = PAYMOS_SW_SRC_DIR . 'Resources/config/services.xml';
    $document = new DOMDocument();
    assertTrueValue($document->load($file), 'Service XML must be well formed.');
    $xpath = new DOMXPath($document);
    $xpath->registerNamespace('s', 'http://symfony.com/schema/dic/services');

    $credArgs = $xpath->query('//s:service[@id="PaymosPayments\Service\CredentialStore"]/s:argument');
    assertSameValue('Shopware\Core\System\SystemConfig\SystemConfigService', $credArgs->item(0)->getAttribute('id'), 'CredentialStore receives SystemConfigService.');

    $ctrlArgs = $xpath->query('//s:service[@id="PaymosPayments\Storefront\Controller\WebhookController"]/s:argument');
    assertSameValue('PaymosPayments\Service\CredentialStore', $ctrlArgs->item(2)->getAttribute('id'), 'WebhookController receives CredentialStore.');

    $cmdArgs = $xpath->query('//s:service[@id="PaymosPayments\Command\ReconcileCommand"]/s:argument');
    assertSameValue('PaymosPayments\Service\CredentialStore', $cmdArgs->item(2)->getAttribute('id'), 'ReconcileCommand receives CredentialStore.');
}
