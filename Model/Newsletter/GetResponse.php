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
        if ($this->getSubscriptionStatus($email) !== 'unsubscribed') {
            return;
        }

        $this->api->request(self::URL . 'contacts', $this->headers(), [
            'email' => $email,
            'campaign' => ['campaignId' => $this->campaignId()],
        ]);
    }

    public function getSubscriptionStatus(string $email): ?string
    {
        $campaignId = $this->campaignId();
        $headers = $this->headers();
        $query = http_build_query(['query' => ['email' => $email]], '', '&', PHP_QUERY_RFC3986);
        $contacts = $this->api->request(
            self::URL . 'campaigns/' . $campaignId . '/contacts?' . $query,
            $headers,
            expectList: true
        );

        foreach ($contacts as $contact) {
            if (strcasecmp((string) ($contact['email'] ?? ''), $email) === 0) {
                return 'subscribed';
            }
        }

        $pending = $this->api->request(self::URL . 'search-contacts/contacts?perPage=1', $headers, [
            'subscribersType' => ['unconfirmed'],
            'sectionLogicOperator' => 'and',
            'section' => [[
                'campaignIdsList' => [$campaignId],
                'subscriberCycle' => ['receiving_autoresponder', 'not_receiving_autoresponder'],
                'subscriptionDate' => 'all_time',
                'logicOperator' => 'and',
                'conditions' => [[
                    'conditionType' => 'email',
                    'operatorType' => 'string_operator',
                    'operator' => 'is',
                    'value' => $email,
                ]],
            ]],
        ], timeout: 2, expectList: true);

        return $pending === [] ? 'unsubscribed' : null;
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
