<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Newsletter;

class CampaignMonitor implements ProviderInterface
{
    public function __construct(private readonly ApiClient $api)
    {
    }

    public function subscribe(string $email): void
    {
        if ($this->subscriber($email) !== null) {
            return;
        }

        $this->api->request($this->url(), $this->headers(), [
            'EmailAddress' => $email,
            'Resubscribe' => false,
            'ConsentToTrack' => 'No',
        ]);
    }

    public function getSubscriptionStatus(string $email): ?string
    {
        $subscriber = $this->subscriber($email);
        if ($subscriber === null) {
            return 'unsubscribed';
        }

        return match ($subscriber['State'] ?? null) {
            'Active' => 'subscribed',
            'Unsubscribed', 'Deleted' => 'unsubscribed',
            default => null,
        };
    }

    private function subscriber(string $email): ?array
    {
        return $this->api->request(
            $this->url() . '?email=' . rawurlencode($email),
            $this->headers(),
            missingErrorCode: 203
        );
    }

    private function url(): string
    {
        $listId = $this->api->identifier('campaignmonitor_list_id');

        return 'https://api.createsend.com/api/v3.2/subscribers/' . $listId . '.json';
    }

    private function headers(): array
    {
        return ['Authorization' => 'Basic ' . base64_encode($this->api->apiKey('campaignmonitor') . ':x')];
    }
}
