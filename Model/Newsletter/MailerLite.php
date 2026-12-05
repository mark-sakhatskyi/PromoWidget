<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Newsletter;

class MailerLite implements ProviderInterface
{
    private const URL = 'https://connect.mailerlite.com/api/subscribers';

    public function __construct(private readonly ApiClient $api)
    {
    }

    public function subscribe(string $email): void
    {
        $this->api->request(self::URL, $this->headers(), [
            'email' => $email,
            'groups' => [$this->api->identifier('mailerlite_group_id', '/^[0-9]+$/D')],
        ]);
    }

    public function getSubscriptionStatus(string $email): ?string
    {
        $result = $this->api->request(self::URL . '/' . rawurlencode($email), $this->headers(), allowNotFound: true);
        if ($result === null) {
            return 'unsubscribed';
        }

        return match ($result['data']['status'] ?? null) {
            'active' => 'subscribed',
            'unsubscribed' => 'unsubscribed',
            default => null,
        };
    }

    private function headers(): array
    {
        return ['Authorization' => 'Bearer ' . $this->api->apiKey('mailerlite')];
    }
}
