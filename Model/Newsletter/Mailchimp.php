<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Newsletter;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\ScopeInterface;
use MarkSakhatskyi\PromoWidget\Model\Config\Source\SubscriptionProvider;

class Mailchimp
{
    private const CONFIG_PREFIX = 'promo_widget/newsletter/';

    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly EncryptorInterface $encryptor,
        private readonly CurlFactory $curlFactory,
        private readonly Json $json
    ) {
    }

    public function isSelected(): bool
    {
        return $this->setting('provider') === SubscriptionProvider::MAILCHIMP;
    }

    public function subscribe(string $email): void
    {
        [$client, $url] = $this->prepareMemberRequest($email, 8);
        $client->setOption(CURLOPT_CUSTOMREQUEST, 'PUT');
        $client->addHeader('Content-Type', 'application/json');
        $client->post($url, $this->json->serialize([
            'email_address' => $email,
            'status_if_new' => 'pending',
        ]));

        if ($client->getStatus() !== 200) {
            throw new \RuntimeException('Mailchimp rejected the subscription.', (int) $client->getStatus());
        }
    }

    public function getSubscriptionStatus(string $email): ?string
    {
        [$client, $url] = $this->prepareMemberRequest($email, 2);
        $client->get($url . '?fields=status');

        if ($client->getStatus() === 404) {
            $audienceUrl = strstr($url, '/members/', true);
            $client->get($audienceUrl . '?fields=id');

            return $client->getStatus() === 200 ? 'unsubscribed' : null;
        }

        if ($client->getStatus() !== 200) {
            return null;
        }

        $member = $this->json->unserialize($client->getBody());
        return match ($member['status'] ?? null) {
            'subscribed' => 'subscribed',
            'unsubscribed' => 'unsubscribed',
            default => null,
        };
    }

    /** @return array{0: \Magento\Framework\HTTP\Client\Curl, 1: string} */
    private function prepareMemberRequest(string $email, int $timeout): array
    {
        $apiKey = trim($this->encryptor->decrypt($this->setting('mailchimp_api_key')));
        $audienceId = $this->setting('mailchimp_audience_id');
        if (!preg_match('/^[a-zA-Z0-9]+-(us[0-9]+)$/D', $apiKey, $matches)
            || !preg_match('/^[a-zA-Z0-9]+$/D', $audienceId)
        ) {
            throw new \RuntimeException('Mailchimp credentials or audience are missing or invalid.');
        }

        $subscriberHash = md5(strtolower($email));
        $url = sprintf(
            'https://%s.api.mailchimp.com/3.0/lists/%s/members/%s',
            $matches[1],
            $audienceId,
            $subscriberHash
        );

        $client = $this->curlFactory->create();
        $client->setTimeout($timeout);
        $client->setOption(CURLOPT_CONNECTTIMEOUT, 3);
        $client->setOption(CURLOPT_FOLLOWLOCATION, false);
        $client->addHeader('Authorization', 'Bearer ' . $apiKey);

        return [$client, $url];
    }

    private function setting(string $key): string
    {
        return trim((string) $this->config->getValue(self::CONFIG_PREFIX . $key, ScopeInterface::SCOPE_STORE));
    }
}
