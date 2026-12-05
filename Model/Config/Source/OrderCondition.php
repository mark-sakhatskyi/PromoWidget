<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class OrderCondition implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => 'any', 'label' => __('Any order history')],
            ['value' => 'complete', 'label' => __('Has a completed order')],
            ['value' => 'none', 'label' => __('Has no completed orders')],
        ];
    }
}
