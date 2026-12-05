<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Newsletter;

use Magento\Store\Model\StoreManagerInterface;

class Brevo implements ProviderInterface
{
    private const URL = 'https://api.brevo.com/v3/contacts/';

    public function __construct(
        private readonly ApiClient $api,
        private readonly StoreManagerInterface $stores
    ) {
    }

    public function subscribe(string $email): void
    {
        if ($this->getSubscriptionStatus($email) === 'subscribed') {
            return;
        }

        $this->api->request(self::URL . 'doubleOptinConfirmation', $this->headers(), [
            'email' => $email,
            'includeListIds' => [$this->listId()],
            'templateId' => (int) $this->api->identifier('brevo_template_id', '/^[1-9][0-9]{0,9}$/D'),
            'redirectionUrl' => $this->stores->getStore()->getBaseUrl(),
        ]);
    }

    public function getSubscriptionStatus(string $email): ?string
    {
        $listId = $this->listId();
        $contact = $this->api->request(self::URL . rawurlencode($email), $this->headers(), allowNotFound: true);
        if ($contact === null) {
            return 'unsubscribed';
        }
        if (!isset($contact['emailBlacklisted'], $contact['listIds'])) {
            return null;
        }

        return $contact['emailBlacklisted'] === false && in_array($listId, $contact['listIds'], true)
            ? 'subscribed'
            : null;
    }

    private function listId(): int
    {
        return (int) $this->api->identifier('brevo_list_id', '/^[1-9][0-9]{0,9}$/D');
    }

    private function headers(): array
    {
        return ['api-key' => $this->api->apiKey('brevo')];
    }
}
