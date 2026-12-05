<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Newsletter;

class Kit implements ProviderInterface
{
    private const URL = 'https://api.kit.com/v4/subscribers';

    public function __construct(private readonly ApiClient $api)
    {
    }

    public function subscribe(string $email): void
    {
        $this->api->request(self::URL, $this->headers(), ['email_address' => $email, 'state' => 'active']);
    }

    public function getSubscriptionStatus(string $email): ?string
    {
        $query = http_build_query(['email_address' => $email, 'status' => 'all'], '', '&', PHP_QUERY_RFC3986);
        $response = $this->api->request(self::URL . '?' . $query, $this->headers());
        if (($response['subscribers'] ?? null) === []) {
            return 'unsubscribed';
        }

        return match ($response['subscribers'][0]['state'] ?? null) {
            'active' => 'subscribed',
            'cancelled' => 'unsubscribed',
            default => null,
        };
    }

    private function headers(): array
    {
        return ['X-Kit-Api-Key' => $this->api->apiKey('kit')];
    }
}
