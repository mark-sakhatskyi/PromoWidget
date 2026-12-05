<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class SubscriptionProvider implements OptionSourceInterface
{
    public const MAGENTO = 'magento';
    public const MAILCHIMP = 'mailchimp';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::MAGENTO, 'label' => __('Magento Newsletter')],
            ['value' => self::MAILCHIMP, 'label' => __('Mailchimp')],
        ];
    }
}
