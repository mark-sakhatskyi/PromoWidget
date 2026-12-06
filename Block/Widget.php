<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Block;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Template;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use MarkSakhatskyi\PromoWidget\Model\Config\Backend\ButtonColor;

class Widget extends Template
{
    private const CONFIG_PREFIX = 'promo_widget/';

    /** @var StoreManagerInterface */
    private $storeManager;

    public function __construct(
        Template\Context $context,
        StoreManagerInterface $storeManager,
        array $data = []
    ) {
        $this->storeManager = $storeManager;
        parent::__construct($context, $data);
    }

    public function setting(string $path): string
    {
        return trim((string) $this->_scopeConfig->getValue(self::CONFIG_PREFIX . $path, ScopeInterface::SCOPE_STORE));
    }

    public function getStoreId(): int
    {
        return (int) $this->storeManager->getStore()->getId();
    }

    public function getRepeatMinutes(): int
    {
        $minutes = $this->setting('general/repeat_minutes');
        if (ctype_digit($minutes)) {
            return (int) $minutes;
        }

        $days = $this->setting('general/repeat_days');

        return ctype_digit($days) ? min((int) $days, intdiv(PHP_INT_MAX, 1440)) * 1440 : 15;
    }

    public function getButtonColor(): string
    {
        $color = $this->setting('general/button_color');

        return preg_match(ButtonColor::PATTERN, $color) ? $color : '';
    }

    public function getOfferImage(): string
    {
        $image = $this->setting('offer/image');
        if ($image === '') {
            return '';
        }

        $baseUrl = $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_MEDIA);

        return rtrim($baseUrl, '/') . '/promo_widget/' . ltrim($image, '/');
    }

    public function getCallToActionUrl(): string
    {
        $url = $this->setting('offer/cta_url');
        if ($url === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }

        if (preg_match('#^(?:[a-z][a-z0-9+.-]*:|[\\\\/]{2})#i', $url)) {
            return '';
        }

        return $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_LINK) . ltrim($url, '/');
    }

    public function getNewsletterHtml(): string
    {
        if ($this->setting('newsletter/enabled') !== '1') {
            return '';
        }

        return $this->getChildHtml('newsletter');
    }

    protected function _toHtml()
    {
        $pages = explode(',', $this->setting('general/pages'));

        if (!in_array($this->getRequest()->getFullActionName(), $pages, true)) {
            return '';
        }

        return parent::_toHtml();
    }
}
