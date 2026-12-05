<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Newsletter;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\ScopeInterface;

class ApiClient
{
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly EncryptorInterface $encryptor,
        private readonly CurlFactory $curlFactory,
        private readonly Json $json
    ) {
    }

    public function setting(string $key): string
    {
        return trim((string) $this->config->getValue('promo_widget/newsletter/' . $key, ScopeInterface::SCOPE_STORE));
    }

    public function apiKey(string $provider): string
    {
        $value = trim($this->encryptor->decrypt($this->setting($provider . '_api_key')));
        if ($value === '' || preg_match('/[\r\n]/', $value)) {
            throw new \RuntimeException('The newsletter API key is missing or invalid.');
        }

        return $value;
    }

    public function identifier(string $key, string $pattern = '/^[a-zA-Z0-9_-]+$/D'): string
    {
        $value = $this->setting($key);
        if (!preg_match($pattern, $value)) {
            throw new \RuntimeException('A newsletter integration identifier is missing or invalid.');
        }

        return $value;
    }

    public function request(
        string $url,
        array $headers,
        ?array $payload = null,
        bool $allowNotFound = false,
        string $method = 'POST',
        ?int $missingErrorCode = null,
        ?int $timeout = null,
        bool $expectList = false
    ): ?array {
        $client = $this->curlFactory->create();
        $client->setTimeout($timeout ?? ($payload === null ? 2 : 8));
        $client->setOption(CURLOPT_CONNECTTIMEOUT, 2);
        $client->setOption(CURLOPT_FOLLOWLOCATION, false);

        foreach ($headers + ['Accept' => 'application/json'] as $name => $value) {
            $client->addHeader($name, $value);
        }

        if ($payload === null) {
            $client->get($url);
        } else {
            if ($method !== 'POST') {
                $client->setOption(CURLOPT_CUSTOMREQUEST, $method);
            }
            if (!isset($headers['Content-Type'])) {
                $client->addHeader('Content-Type', 'application/json');
            }
            $client->post($url, $this->json->serialize($payload));
        }

        $status = (int) $client->getStatus();
        if ($allowNotFound && $status === 404) {
            return null;
        }
        if ($status === 400 && $missingErrorCode !== null) {
            $error = $this->json->unserialize($client->getBody());
            if ((int) ($error['Code'] ?? 0) === $missingErrorCode) {
                return null;
            }
        }
        if ($status < 200 || $status >= 300) {
            throw new \RuntimeException('The newsletter provider rejected the request.', $status);
        }

        $body = $client->getBody();
        $result = trim($body) === '' ? null : $this->json->unserialize($body);

        if ($expectList && (!str_starts_with(ltrim($body), '[') || !is_array($result) || !array_is_list($result))) {
            throw new \RuntimeException('The newsletter provider returned an unexpected response.');
        }

        return is_array($result) ? $result : [];
    }
}
