<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Newsletter;

class ActiveCampaign implements ProviderInterface
{
    public function __construct(private readonly ApiClient $api)
    {
    }

    public function subscribe(string $email): void
    {
        $list = $this->listId();
        $result = $this->api->request($this->url() . 'contact/sync', $this->headers(), [
            'contact' => ['email' => $email],
        ]);
        $contactId = (int) ($result['contact']['id'] ?? 0);
        if ($contactId < 1) {
            throw new \RuntimeException('ActiveCampaign did not return a contact ID.');
        }

        if ($this->getSubscriptionStatus($email) === 'subscribed') {
            return;
        }

        $this->api->request($this->url() . 'contactLists', $this->headers(), [
            'contactList' => ['list' => $list, 'contact' => $contactId, 'status' => 1],
        ]);
    }

    public function getSubscriptionStatus(string $email): ?string
    {
        $query = http_build_query(
            ['email' => $email, 'listid' => $this->listId(), 'limit' => 1],
            '',
            '&',
            PHP_QUERY_RFC3986
        );
        $url = $this->url() . 'contacts?' . $query;
        $headers = $this->headers();
        $result = $this->api->request($url . '&status=1', $headers);
        if (strcasecmp((string) ($result['contacts'][0]['email'] ?? ''), $email) === 0) {
            return 'subscribed';
        }

        $result = $this->api->request($url, $headers);
        return ($result['contacts'] ?? null) === [] ? 'unsubscribed' : null;
    }

    private function listId(): int
    {
        return (int) $this->api->identifier('activecampaign_list_id', '/^[1-9][0-9]{0,9}$/D');
    }

    private function url(): string
    {
        $host = $this->api->identifier('activecampaign_host', '/^[a-z0-9-]+\.api-[a-z]{2}[0-9]+\.com$/Di');

        return 'https://' . $host . '/api/3/';
    }

    private function headers(): array
    {
        return ['Api-Token' => $this->api->apiKey('activecampaign')];
    }
}
