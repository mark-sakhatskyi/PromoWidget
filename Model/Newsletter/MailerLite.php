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
        $groupId = $this->api->identifier('mailerlite_group_id', '/^[0-9]+$/D');
        $result = $this->api->request(self::URL . '/' . rawurlencode($email), $this->headers(), allowNotFound: true);
        if ($result === null) {
            return 'unsubscribed';
        }

        $subscriber = $result['data'] ?? [];
        if (($subscriber['status'] ?? null) === 'unsubscribed') {
            return 'unsubscribed';
        }
        if (($subscriber['status'] ?? null) !== 'active' || !is_array($subscriber['groups'] ?? null)) {
            return null;
        }

        foreach ($subscriber['groups'] as $group) {
            if ((string) ($group['id'] ?? '') === $groupId) {
                return 'subscribed';
            }
        }

        return 'unsubscribed';
    }

    private function headers(): array
    {
        return ['Authorization' => 'Bearer ' . $this->api->apiKey('mailerlite')];
    }
}
