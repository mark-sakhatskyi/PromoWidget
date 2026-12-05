<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Newsletter;

class Mailjet implements ProviderInterface
{
    private const URL = 'https://api.mailjet.com/v3/REST/';

    public function __construct(private readonly ApiClient $api)
    {
    }

    public function subscribe(string $email): void
    {
        $this->api->request(self::URL . 'contactslist/' . $this->listId() . '/managemanycontacts', $this->headers(), [
            'Action' => 'addnoforce',
            'Contacts' => [['Email' => $email]],
        ]);
    }

    public function getSubscriptionStatus(string $email): ?string
    {
        $listId = $this->listId();
        $response = $this->api->request(
            self::URL . 'contact/' . rawurlencode($email),
            $this->headers(),
            allowNotFound: true
        );
        if ($response === null) {
            return 'unsubscribed';
        }
        $contact = $response['Data'][0] ?? [];
        $contactId = (int) ($contact['ID'] ?? 0);
        if ($contactId < 1 || !empty($contact['IsExcludedFromCampaigns'])) {
            return null;
        }

        $response = $this->api->request(
            self::URL . 'contact/' . $contactId . '/getcontactslists',
            $this->headers()
        );
        foreach ($response['Data'] ?? [] as $membership) {
            if ((string) ($membership['ListID'] ?? '') === $listId) {
                return match ($membership['IsUnsubscribed'] ?? null) {
                    false => 'subscribed',
                    true => 'unsubscribed',
                    default => null,
                };
            }
        }

        return null;
    }

    private function listId(): string
    {
        return $this->api->identifier('mailjet_list_id', '/^[1-9][0-9]*$/D');
    }

    private function headers(): array
    {
        $public = $this->api->identifier('mailjet_public_key');
        $secret = $this->api->apiKey('mailjet');

        return ['Authorization' => 'Basic ' . base64_encode($public . ':' . $secret)];
    }
}
