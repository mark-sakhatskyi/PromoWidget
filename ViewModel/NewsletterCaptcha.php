<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\ViewModel;

use Magento\Framework\Module\Manager;
use Magento\Framework\View\Element\Block\ArgumentInterface;

class NewsletterCaptcha implements ArgumentInterface
{
    public function __construct(private readonly Manager $modules)
    {
    }

    public function isEnabled(): bool
    {
        return $this->modules->isEnabled('Magento_ReCaptchaNewsletter');
    }
}
