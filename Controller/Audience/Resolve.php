<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Controller\Audience;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Store\Model\ScopeInterface;
use MarkSakhatskyi\PromoWidget\Model\Audience;
use Psr\Log\LoggerInterface;

class Resolve implements HttpGetActionInterface
{
    public function __construct(
        private readonly JsonFactory $jsonFactory,
        private readonly ScopeConfigInterface $config,
        private readonly Audience $audience,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(): Json
    {
        $result = $this->jsonFactory->create();
        $result->setHeader('Cache-Control', 'private, no-store, max-age=0', true);
        $default = ['useVariant' => false, 'hideNewsletter' => false];

        if (!$this->config->isSetFlag('promo_widget/general/enabled', ScopeInterface::SCOPE_STORE)) {
            return $result->setData($default);
        }

        try {
            return $result->setData($this->audience->resolve());
        } catch (\Exception $exception) {
            $this->logger->warning('PromoWidget audience resolution failed.', [
                'exception_type' => get_class($exception),
                'code' => $exception->getCode(),
            ]);

            return $result->setData($default);
        }
    }
}
