<?php

declare(strict_types=1);

namespace Doctrine\DBAL {
    if (!enum_exists(ArrayParameterType::class) && !class_exists(ArrayParameterType::class)) {
        // Mirror Doctrine DBAL 4 (Shopware 6.7): ArrayParameterType is a backed enum
        // and Connection::PARAM_STR_ARRAY no longer exists.
        enum ArrayParameterType: int
        {
            case INTEGER = 101;
            case STRING = 102;
            case ASCII = 103;
            case BINARY = 104;
        }
    }
}

namespace Symfony\Bundle\FrameworkBundle\Controller {
    if (!class_exists(AbstractController::class)) {
        class AbstractController
        {
        }
    }
}

namespace Symfony\Component\Console\Command {
    if (!class_exists(Command::class)) {
        class Command
        {
            protected static $defaultName = '';
            protected static $defaultDescription = '';

            protected function configure()
            {
            }

            protected function execute(\Symfony\Component\Console\Input\InputInterface $input, \Symfony\Component\Console\Output\OutputInterface $output): int
            {
                return 0;
            }
        }
    }
}

namespace Symfony\Component\Console\Input {
    if (!interface_exists(InputInterface::class)) {
        interface InputInterface
        {
        }
    }
}

namespace Symfony\Component\Console\Output {
    if (!interface_exists(OutputInterface::class)) {
        interface OutputInterface
        {
        }
    }
}

namespace Shopware\Core\Framework {
    if (!class_exists(Plugin::class)) {
        class Plugin
        {
            /** @var mixed */
            protected $container;

            public function setContainer($container): void
            {
                $this->container = $container;
            }

            public function install(\Shopware\Core\Framework\Plugin\Context\InstallContext $installContext): void {}
            public function update(\Shopware\Core\Framework\Plugin\Context\UpdateContext $updateContext): void {}
            public function activate(\Shopware\Core\Framework\Plugin\Context\ActivateContext $activateContext): void {}
            public function deactivate(\Shopware\Core\Framework\Plugin\Context\DeactivateContext $deactivateContext): void {}
            public function uninstall(\Shopware\Core\Framework\Plugin\Context\UninstallContext $uninstallContext): void {}
        }
    }
}

namespace Shopware\Core\Framework\Migration {
    if (!class_exists(MigrationStep::class)) {
        class MigrationStep
        {
        }
    }
}

namespace Shopware\Core\Framework {
    if (!class_exists(Bundle::class) && !class_exists('Shopware\Core\Framework\Bundle')) {
        class Bundle
        {
        }
    }
}

namespace Shopware\Core\System\SalesChannel {
    if (!class_exists(SalesChannelEntity::class)) {
        class SalesChannelEntity
        {
        }
    }
}

namespace Shopware\Core\Checkout\Payment\Cart\PaymentHandler {
    if (!interface_exists(RefundPaymentHandlerInterface::class)) {
        interface RefundPaymentHandlerInterface
        {
            public function refund(string $refundId, \Shopware\Core\Framework\Context $context): void;
        }
    }
    if (!class_exists(AbstractPaymentHandler::class)) {
        abstract class AbstractPaymentHandler
        {
        }
    }
    if (!interface_exists(AsynchronousPaymentHandlerInterface::class)) {
        interface AsynchronousPaymentHandlerInterface
        {
        }
    }
    if (!class_exists(PaymentTransactionStruct::class)) {
        class PaymentTransactionStruct
        {
        }
    }
}

namespace Shopware\Core\Checkout\Payment {
    if (!class_exists(PaymentException::class)) {
        /**
         * The slice of the real class the handlers rely on: the HttpException
         * constructor (status, error code, message, parameters, previous) and
         * the 6.6+ asyncProcessInterrupted(). The storefront reads getErrorCode()
         * into ?error-code= on the edit-order page (PaymentService /
         * PaymentProcessor), so the code is what the buyer ends up seeing.
         */
        class PaymentException extends \Exception
        {
            const PAYMENT_ASYNC_PROCESS_INTERRUPTED = 'CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED';
            const PAYMENT_ASYNC_FINALIZE_INTERRUPTED = 'CHECKOUT__ASYNC_PAYMENT_FINALIZE_INTERRUPTED';
            const PAYMENT_CUSTOMER_CANCELED_EXTERNAL = 'CHECKOUT__CUSTOMER_CANCELED_EXTERNAL_PAYMENT';
            const PAYMENT_REFUND_INTERRUPTED = 'CHECKOUT__REFUND_PROCESS_INTERRUPTED';

            /** @var int */
            protected $statusCode;

            /** @var string */
            protected $errorCode;

            /** @var array<string, mixed> */
            protected $parameters;

            public function __construct(int $statusCode, string $errorCode, string $message, array $parameters = array(), ?\Throwable $previous = null)
            {
                $this->statusCode = $statusCode;
                $this->errorCode = $errorCode;
                $this->parameters = $parameters;
                parent::__construct(strtr($message, self::placeholders($parameters)), 0, $previous);
            }

            public static function asyncProcessInterrupted(string $orderTransactionId, string $errorMessage, ?\Throwable $e = null): self
            {
                return new self(400, self::PAYMENT_ASYNC_PROCESS_INTERRUPTED, 'The asynchronous payment process was interrupted due to the following error:' . \PHP_EOL . '{{ errorMessage }}', array('errorMessage' => $errorMessage, 'orderTransactionId' => $orderTransactionId), $e);
            }

            public static function asyncFinalizeInterrupted(string $orderTransactionId, string $errorMessage, ?\Throwable $e = null): self
            {
                return new self(400, self::PAYMENT_ASYNC_FINALIZE_INTERRUPTED, 'The asynchronous payment finalize was interrupted due to the following error:' . \PHP_EOL . '{{ errorMessage }}', array('errorMessage' => $errorMessage, 'orderTransactionId' => $orderTransactionId), $e);
            }

            public static function customerCanceled(string $orderTransactionId, string $additionalInformation, ?\Throwable $e = null): self
            {
                return new self(400, self::PAYMENT_CUSTOMER_CANCELED_EXTERNAL, 'The customer canceled the external payment process. {{ additionalInformation }}', array('additionalInformation' => $additionalInformation, 'orderTransactionId' => $orderTransactionId), $e);
            }

            public static function refundInterrupted(string $refundId, string $errorMessage, ?\Throwable $e = null): self
            {
                return new self(400, self::PAYMENT_REFUND_INTERRUPTED, 'The refund process was interrupted due to the following error:' . \PHP_EOL . '{{ errorMessage }}', array('errorMessage' => $errorMessage, 'refundId' => $refundId), $e);
            }

            public function getErrorCode(): string
            {
                return $this->errorCode;
            }

            public function getStatusCode(): int
            {
                return $this->statusCode;
            }

            /** @return mixed */
            public function getParameter(string $key)
            {
                return isset($this->parameters[$key]) ? $this->parameters[$key] : null;
            }

            /** @return array<string, string> */
            private static function placeholders(array $parameters)
            {
                $map = array();
                foreach ($parameters as $key => $value) {
                    if (is_scalar($value)) {
                        $map['{{ ' . $key . ' }}'] = (string) $value;
                    }
                }

                return $map;
            }
        }
    }
}

namespace Shopware\Core\Checkout\Payment\Cart {
    // The real homes of the two transaction structs the handlers type-hint
    // (6.5/6.6 and 6.7). Tests hand in subclasses carrying the getters.
    if (!class_exists(AsyncPaymentTransactionStruct::class)) {
        class AsyncPaymentTransactionStruct
        {
        }
    }
    if (!class_exists(PaymentTransactionStruct::class)) {
        class PaymentTransactionStruct
        {
        }
    }
}

namespace Psr\Log {
    if (!interface_exists(LoggerInterface::class)) {
        interface LoggerInterface
        {
        }
    }
}

namespace Shopware\Core\Checkout\Order {
    if (!class_exists(OrderEntity::class)) {
        class OrderEntity
        {
        }
    }
}

namespace Shopware\Core\Framework {
    if (!class_exists(Context::class)) {
        class Context
        {
            public const SKIP_TRIGGER_FLOW = 'skipTriggerFlow';
            private $states = [];
            public static function createDefaultContext() { return new self(); }
            public function getVersionId() { return \Shopware\Core\Defaults::LIVE_VERSION; }
            public function addState($state) { $this->states[$state] = true; }
            public function hasState($state) { return isset($this->states[$state]); }
        }
    }
}

namespace Shopware\Core {
    if (!class_exists(Defaults::class)) {
        class Defaults { public const LIVE_VERSION = '0fa91ce3e96a4bc2be4bd9ce752c3425'; }
    }
}

namespace Shopware\Core\Checkout\Payment\Cart {
    if (!class_exists(RefundPaymentTransactionStruct::class)) {
        class RefundPaymentTransactionStruct
        {
            private $refundId;
            public function __construct(string $refundId) { $this->refundId = $refundId; }
            public function getRefundId(): string { return $this->refundId; }
        }
    }
}

namespace Shopware\Core\Framework\DataAbstractionLayer {
    if (!class_exists(EntityRepository::class)) {
        class EntityRepository
        {
        }
    }
    if (!class_exists(Search\Criteria::class)) {
    }
}

namespace Shopware\Core\Framework\DataAbstractionLayer\Search {
    if (!class_exists(Criteria::class)) {
        class Criteria
        {
            public $filters = [];
            public $limit = null;
            public $associations = [];
            public function addFilter($filter) { $this->filters[] = $filter; return $this; }
            public function setLimit($limit) { $this->limit = $limit; return $this; }
            public function addAssociation($assoc) { $this->associations[] = $assoc; return $this; }
        }
    }
}

namespace Shopware\Core\Framework\DataAbstractionLayer\Search\Filter {
    if (!class_exists(EqualsFilter::class)) {
        class EqualsFilter
        {
            public $field;
            public $value;
            public function __construct($field = '', $value = null) { $this->field = $field; $this->value = $value; }
        }
    }
}

namespace Shopware\Core\Framework\Struct {
    if (!class_exists(Struct::class)) {
        class Struct
        {
        }
    }
}

namespace Shopware\Core\Framework\Validation\DataBag {
    if (!class_exists(RequestDataBag::class)) {
        class RequestDataBag
        {
        }
    }
}

namespace Shopware\Core\System\SystemConfig {
    if (!class_exists(SystemConfigService::class)) {
        class SystemConfigService
        {
        }
    }
}

namespace Shopware\Core\System\SalesChannel {
    if (!class_exists(SalesChannelContext::class)) {
        class SalesChannelContext
        {
        }
    }
}

namespace Shopware\Storefront\Controller {
    if (!class_exists(StorefrontController::class)) {
        class StorefrontController
        {
            protected function generateUrl(string $route, array $parameters = []): string
            {
                return '/' . str_replace('.', '/', $route);
            }
        }
    }
}

namespace Shopware\Core\Framework\Plugin\Context {
    if (!class_exists(InstallContext::class)) {
        class InstallContext
        {
            private $context;
            public function __construct(?\Shopware\Core\Framework\Context $context = null) { $this->context = $context ?: \Shopware\Core\Framework\Context::createDefaultContext(); }
            public function getContext(): \Shopware\Core\Framework\Context { return $this->context; }
        }
    }
    if (!class_exists(UpdateContext::class)) {
        class UpdateContext
        {
            private $context;
            public function __construct(?\Shopware\Core\Framework\Context $context = null) { $this->context = $context ?: \Shopware\Core\Framework\Context::createDefaultContext(); }
            public function getContext(): \Shopware\Core\Framework\Context { return $this->context; }
        }
    }
    if (!class_exists(UninstallContext::class)) {
        class UninstallContext
        {
            private $context;
            private $keepUserData;
            public function __construct(?\Shopware\Core\Framework\Context $context = null, bool $keepUserData = false) { $this->context = $context ?: \Shopware\Core\Framework\Context::createDefaultContext(); $this->keepUserData = $keepUserData; }
            public function getContext(): \Shopware\Core\Framework\Context { return $this->context; }
            public function keepUserData(): bool { return $this->keepUserData; }
        }
    }
    if (!class_exists(ActivateContext::class)) {
        class ActivateContext
        {
            private $context;
            public function __construct(?\Shopware\Core\Framework\Context $context = null) { $this->context = $context ?: \Shopware\Core\Framework\Context::createDefaultContext(); }
            public function getContext(): \Shopware\Core\Framework\Context { return $this->context; }
        }
    }
    if (!class_exists(DeactivateContext::class)) {
        class DeactivateContext
        {
            private $context;
            public function __construct(?\Shopware\Core\Framework\Context $context = null) { $this->context = $context ?: \Shopware\Core\Framework\Context::createDefaultContext(); }
            public function getContext(): \Shopware\Core\Framework\Context { return $this->context; }
        }
    }
}

namespace Shopware\Core\Framework\Plugin\Util {
    if (!class_exists(PluginIdProvider::class)) {
        class PluginIdProvider
        {
        }
    }
}

namespace Symfony\Component\HttpFoundation {
    if (!class_exists(JsonResponse::class)) {
        class JsonResponse
        {
            private $data;
            private $status;
            public function __construct($data = null, $status = 200) { $this->data = $data; $this->status = $status; }
            public function getData() { return $this->data; }
            public function getStatusCode() { return $this->status; }
        }
    }
    if (!class_exists(Request::class)) {
        class Request
        {
            private $body;
            public $query;
            public function __construct($body = '', array $query = [])
            {
                $this->body = $body;
                $this->query = new class($query) {
                    private $data;
                    public function __construct(array $data) { $this->data = $data; }
                    public function getBoolean(string $key, bool $default = false): bool
                    {
                        return isset($this->data[$key]) ? filter_var($this->data[$key], FILTER_VALIDATE_BOOL) : $default;
                    }
                    public function get(string $key, $default = null) { return $this->data[$key] ?? $default; }
                };
            }
            public function getContent() { return $this->body; }
        }
    }
    if (!class_exists(RedirectResponse::class)) {
        class RedirectResponse
        {
            /** @var string */
            private $targetUrl;

            public function __construct(string $url)
            {
                $this->targetUrl = $url;
            }

            public function getTargetUrl(): string
            {
                return $this->targetUrl;
            }
        }
    }
}

namespace Symfony\Component\Routing\Attribute {
    if (!class_exists(Route::class)) {
        class Route
        {
        }
    }
}
