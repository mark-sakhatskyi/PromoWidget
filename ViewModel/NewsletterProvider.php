<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\ViewModel;

use Magento\Framework\View\Element\Block\ArgumentInterface;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\Mailchimp;

class NewsletterProvider implements ArgumentInterface
{
    public function __construct(private readonly Mailchimp $mailchimp)
    {
    }

    public function usesMailchimp(): bool
    {
        return $this->mailchimp->isSelected();
    }
}
