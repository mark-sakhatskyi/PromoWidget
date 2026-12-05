<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Newsletter;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class ProviderRegistry
{
    /** @param array<string, ProviderInterface> $providers */
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly array $providers = []
    ) {
    }

    public function selected(): ?ProviderInterface
    {
        $code = (string) $this->config->getValue('promo_widget/newsletter/provider', ScopeInterface::SCOPE_STORE);

        return $this->providers[$code] ?? null;
    }
}
