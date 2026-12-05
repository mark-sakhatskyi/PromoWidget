<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class AudienceCondition implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => 'any', 'label' => __('Any visitor')],
            ['value' => 'guest', 'label' => __('Guests only')],
            ['value' => 'customer', 'label' => __('Signed-in customers only')],
        ];
    }
}
