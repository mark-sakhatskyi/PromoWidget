<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class NewsletterCondition implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => 'any', 'label' => __('Any subscription status')],
            ['value' => 'subscribed', 'label' => __('Confirmed subscribers')],
            ['value' => 'unsubscribed', 'label' => __('Customers without a subscription')],
        ];
    }
}
