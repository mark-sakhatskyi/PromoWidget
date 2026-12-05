<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Newsletter;

class Klaviyo implements ProviderInterface
{
    private const URL = 'https://a.klaviyo.com/api/';

    public function __construct(private readonly ApiClient $api)
    {
    }

    public function subscribe(string $email): void
    {
        $list = $this->api->identifier('klaviyo_list_id');
        $marketing = $this->marketing($email);
        if (!empty($marketing['suppression']) || !empty($marketing['list_suppressions'])) {
            throw new \RuntimeException('The Klaviyo profile has a subscription suppression.');
        }

        $this->api->request(self::URL . 'profile-subscription-bulk-create-jobs/', $this->headers(), [
            'data' => [
                'type' => 'profile-subscription-bulk-create-job',
                'attributes' => [
                    'profiles' => ['data' => [[
                        'type' => 'profile',
                        'attributes' => [
                            'email' => $email,
                            'subscriptions' => ['email' => ['marketing' => ['consent' => 'SUBSCRIBED']]],
                        ],
                    ]]],
                ],
                'relationships' => ['list' => ['data' => ['type' => 'list', 'id' => $list]]],
            ],
        ]);
    }

    public function getSubscriptionStatus(string $email): ?string
    {
        $list = $this->api->identifier('klaviyo_list_id');
        $marketing = $this->marketing($email, $list);
        if ($marketing === null) {
            return 'unsubscribed';
        }

        return match ($marketing['consent'] ?? null) {
            'SUBSCRIBED' => ($marketing['can_receive_email_marketing'] ?? false) ? 'subscribed' : null,
            'UNSUBSCRIBED' => 'unsubscribed',
            default => null,
        };
    }

    private function marketing(string $email, ?string $list = null): ?array
    {
        $query = http_build_query([
            'filter' => 'equals(email,' . json_encode($email, JSON_THROW_ON_ERROR) . ')',
            'additional-fields[profile]' => 'subscriptions',
        ], '', '&', PHP_QUERY_RFC3986);
        $path = $list === null ? 'profiles/' : 'lists/' . $list . '/profiles/';
        $profiles = $this->api->request(self::URL . $path . '?' . $query, $this->headers());

        if (($profiles['data'] ?? null) === []) {
            return null;
        }

        return $profiles['data'][0]['attributes']['subscriptions']['email']['marketing'] ?? [];
    }

    private function headers(): array
    {
        return [
            'Authorization' => 'Klaviyo-API-Key ' . $this->api->apiKey('klaviyo'),
            'revision' => '2026-10-15',
            'Accept' => 'application/vnd.api+json',
            'Content-Type' => 'application/vnd.api+json',
        ];
    }
}
