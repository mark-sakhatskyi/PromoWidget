<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class Pages implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => 'cms_index_index', 'label' => __('Home Page')],
            ['value' => 'cms_page_view', 'label' => __('CMS Pages')],
            ['value' => 'catalog_category_view', 'label' => __('Category Pages')],
            ['value' => 'catalog_product_view', 'label' => __('Product Pages')],
            ['value' => 'catalogsearch_result_index', 'label' => __('Search Results')],
        ];
    }
}
