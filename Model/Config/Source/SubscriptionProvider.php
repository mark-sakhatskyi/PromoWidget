<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class SubscriptionProvider implements OptionSourceInterface
{
    public const MAGENTO = 'magento';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::MAGENTO, 'label' => __('Magento Newsletter')],
            ['value' => 'mailchimp', 'label' => __('Mailchimp')],
            ['value' => 'klaviyo', 'label' => __('Klaviyo')],
            ['value' => 'brevo', 'label' => __('Brevo')],
            ['value' => 'mailerlite', 'label' => __('MailerLite')],
            ['value' => 'activecampaign', 'label' => __('ActiveCampaign')],
            ['value' => 'getresponse', 'label' => __('GetResponse')],
            ['value' => 'omnisend', 'label' => __('Omnisend')],
            ['value' => 'kit', 'label' => __('Kit (ConvertKit)')],
            ['value' => 'mailjet', 'label' => __('Mailjet')],
            ['value' => 'campaignmonitor', 'label' => __('Campaign Monitor')],
        ];
    }
}
