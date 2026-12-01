<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Block\Adminhtml\System\Config;

use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

class Placeholder extends Field
{
    protected function _getElementHtml(AbstractElement $element): string
    {
        $example = $element->getData('field_config')['placeholder'] ?? '';
        $element->setPlaceholder($this->escapeHtmlAttr(__($example)));

        return parent::_getElementHtml($element);
    }
}
