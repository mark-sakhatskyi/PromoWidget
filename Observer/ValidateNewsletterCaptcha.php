<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Module\Manager;
use Magento\ReCaptchaNewsletter\Observer\NewsletterObserver;

class ValidateNewsletterCaptcha implements ObserverInterface
{
    public function __construct(
        private readonly Manager $modules,
        private readonly NewsletterObserver $newsletterObserver
    ) {
    }

    public function execute(Observer $observer): void
    {
        if ($this->modules->isEnabled('Magento_ReCaptchaNewsletter')) {
            $this->newsletterObserver->execute($observer);
        }
    }
}
