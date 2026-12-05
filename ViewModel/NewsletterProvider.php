<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\ViewModel;

use Magento\Framework\View\Element\Block\ArgumentInterface;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\ProviderRegistry;

class NewsletterProvider implements ArgumentInterface
{
    public function __construct(private readonly ProviderRegistry $providers)
    {
    }

    public function usesExternalProvider(): bool
    {
        return $this->providers->selected() !== null;
    }
}
