<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model;

use Magento\Customer\Model\Session;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Newsletter\Model\Subscriber;
use Magento\Newsletter\Model\SubscriberFactory;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use MarkSakhatskyi\PromoWidget\Model\Newsletter\ProviderRegistry;

class Audience
{
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly Session $session,
        private readonly StoreManagerInterface $stores,
        private readonly CollectionFactory $orders,
        private readonly SubscriberFactory $subscribers,
        private readonly ProviderRegistry $providers
    ) {
    }

    /** @return array{useVariant: bool, hideNewsletter: bool} */
    public function resolve(): array
    {
        $variantEnabled = $this->config->isSetFlag('promo_widget/variant/enabled', ScopeInterface::SCOPE_STORE);
        $hideForSubscribers = $this->config->isSetFlag(
            'promo_widget/newsletter/hide_for_subscribers',
            ScopeInterface::SCOPE_STORE
        );
        $customerId = (int) $this->session->getCustomerId();
        $visitor = $customerId ? 'customer' : 'guest';
        $matches = $variantEnabled && in_array($this->rule('audience'), ['any', $visitor], true);
        $orderRule = $this->rule('order');
        $subscriptionRule = $this->rule('subscription');

        if ($matches && $orderRule !== 'any') {
            $matches = $customerId > 0 && $this->matchesOrder($customerId, $orderRule);
        }

        $status = $customerId && ($hideForSubscribers || ($matches && $subscriptionRule !== 'any'))
            ? $this->subscriptionStatus()
            : null;

        return [
            'useVariant' => $matches && ($subscriptionRule === 'any' || $status === $subscriptionRule),
            'hideNewsletter' => $hideForSubscribers && $status === 'subscribed',
        ];
    }

    private function matchesOrder(int $customerId, string $rule): bool
    {
        $collection = $this->orders->create()
            ->addFieldToFilter('customer_id', $customerId)
            ->addFieldToFilter('store_id', ['in' => $this->stores->getWebsite()->getStoreIds()])
            ->addFieldToFilter('state', Order::STATE_COMPLETE)
            ->setPageSize(1);

        return match ($rule) {
            'complete' => (bool) $collection->getFirstItem()->getId(),
            'none' => !$collection->getFirstItem()->getId(),
            default => false,
        };
    }

    private function subscriptionStatus(): ?string
    {
        $email = (string) $this->session->getCustomerData()->getEmail();
        if ($email === '') {
            return null;
        }

        $provider = $this->providers->selected();
        if ($provider !== null) {
            return $provider->getSubscriptionStatus($email);
        }

        $subscriber = $this->subscribers->create()->loadBySubscriberEmail(
            $email,
            (int) $this->stores->getStore()->getWebsiteId()
        );
        if (!$subscriber->getId()) {
            return 'unsubscribed';
        }

        return match ((int) $subscriber->getSubscriberStatus()) {
            Subscriber::STATUS_SUBSCRIBED => 'subscribed',
            Subscriber::STATUS_UNSUBSCRIBED => 'unsubscribed',
            default => null,
        };
    }

    private function rule(string $name): string
    {
        return (string) $this->config->getValue('promo_widget/variant/' . $name, ScopeInterface::SCOPE_STORE)
            ?: 'any';
    }
}
