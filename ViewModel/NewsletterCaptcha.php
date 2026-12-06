<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\ViewModel;

use Magento\Framework\Module\Manager;
use Magento\Framework\View\Element\Block\ArgumentInterface;

class NewsletterCaptcha implements ArgumentInterface
{
    /** @var Manager */
    private $modules;

    public function __construct(Manager $modules)
    {
        $this->modules = $modules;
    }

    public function isEnabled(): bool
    {
        return $this->modules->isEnabled('Magento_ReCaptchaNewsletter');
    }
}
