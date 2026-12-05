<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Newsletter;

class GetResponse implements ProviderInterface
{
    private const URL = 'https://api.getresponse.com/v3/';

    public function __construct(private readonly ApiClient $api)
    {
    }

    public function subscribe(string $email): void
    {
        if ($this->getSubscriptionStatus($email) === 'subscribed') {
            return;
        }

        $this->api->request(self::URL . 'contacts', $this->headers(), [
            'email' => $email,
            'campaign' => ['campaignId' => $this->campaignId()],
        ]);
    }

    public function getSubscriptionStatus(string $email): ?string
    {
        $query = http_build_query(['query' => ['email' => $email]], '', '&', PHP_QUERY_RFC3986);
        $contacts = $this->api->request(
            self::URL . 'campaigns/' . $this->campaignId() . '/contacts?' . $query,
            $this->headers()
        );

        foreach ($contacts as $contact) {
            if (strcasecmp((string) ($contact['email'] ?? ''), $email) === 0) {
                return 'subscribed';
            }
        }

        // The list of contacts does not distinguish pending confirmation from a missing contact.
        return null;
    }

    private function campaignId(): string
    {
        return $this->api->identifier('getresponse_campaign_id');
    }

    private function headers(): array
    {
        return ['X-Auth-Token' => 'api-key ' . $this->api->apiKey('getresponse')];
    }
}
