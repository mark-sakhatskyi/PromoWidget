<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Newsletter;

class Omnisend implements ProviderInterface
{
    private const URL = 'https://api.omnisend.com/api/contacts';

    public function __construct(private readonly ApiClient $api)
    {
    }

    public function subscribe(string $email): void
    {
        $contact = $this->findContact($email);
        if ($this->emailStatus($contact, $email) === 'subscribed') {
            return;
        }

        $payload = ['identifiers' => [[
            'type' => 'email',
            'id' => $email,
            'channels' => ['email' => ['status' => 'subscribed']],
        ]]];
        $contactId = (string) ($contact['contactID'] ?? $contact['id'] ?? '');
        if ($contact !== null && $contactId === '') {
            throw new \RuntimeException('Omnisend did not return a contact ID.');
        }

        $this->api->request(
            $contactId === '' ? self::URL : self::URL . '/' . rawurlencode($contactId),
            $this->headers(),
            $payload,
            method: $contactId === '' ? 'POST' : 'PATCH'
        );
    }

    public function getSubscriptionStatus(string $email): ?string
    {
        $contact = $this->findContact($email);
        if ($contact === null) {
            return 'unsubscribed';
        }

        return match ($this->emailStatus($contact, $email)) {
            'subscribed' => 'subscribed',
            'unsubscribed', 'nonSubscribed' => 'unsubscribed',
            default => null,
        };
    }

    private function findContact(string $email): ?array
    {
        $query = http_build_query(['email' => $email, 'limit' => 1], '', '&', PHP_QUERY_RFC3986);
        $response = $this->api->request(self::URL . '?' . $query, $this->headers());
        $contacts = $response['contacts'] ?? $response['data'] ?? null;
        if (!is_array($contacts)) {
            throw new \RuntimeException('Omnisend returned an unexpected contact response.');
        }

        return $contacts[0] ?? null;
    }

    private function emailStatus(?array $contact, string $email): ?string
    {
        foreach ($contact['identifiers'] ?? [] as $identifier) {
            if (($identifier['type'] ?? '') === 'email'
                && strcasecmp((string) ($identifier['id'] ?? ''), $email) === 0
            ) {
                return $identifier['channels']['email']['status'] ?? null;
            }
        }

        return null;
    }

    private function headers(): array
    {
        return [
            'Authorization' => 'Omnisend-API-Key ' . $this->api->apiKey('omnisend'),
            'Omnisend-Version' => '2026-03-15',
        ];
    }
}
