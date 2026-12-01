<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Block\Adminhtml\Form\Element;

use Magento\Framework\Data\Form\Element\Textarea as MagentoTextarea;

class Textarea extends MagentoTextarea
{
    public function getHtmlAttributes(): array
    {
        return [...parent::getHtmlAttributes(), 'placeholder'];
    }
}
