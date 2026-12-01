<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class Accent implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => 'ink', 'label' => __('Ink')],
            ['value' => 'forest', 'label' => __('Forest')],
            ['value' => 'ocean', 'label' => __('Ocean')],
            ['value' => 'berry', 'label' => __('Berry')],
        ];
    }
}
