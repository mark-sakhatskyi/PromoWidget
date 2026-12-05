<?php
declare(strict_types=1);

// Minimal framework doubles for the standalone provider tests. Never load in Magento.
namespace Magento\Framework\App\Config {
    interface ScopeConfigInterface
    {
        public function getValue($path, $scopeType, $scopeCode = null);
    }
}

namespace Magento\Framework\Encryption {
    interface EncryptorInterface
    {
        public function decrypt($value);
    }
}

namespace Magento\Framework\Serialize\Serializer {
    class Json
    {
        public function serialize($data): string
        {
            return json_encode($data, JSON_THROW_ON_ERROR);
        }

        public function unserialize($data)
        {
            return json_decode($data, true, 512, JSON_THROW_ON_ERROR);
        }
    }
}

namespace Magento\Store\Model {
    interface StoreManagerInterface
    {
        public function getStore($storeId = null);
    }

    interface ScopeInterface
    {
        public const SCOPE_STORE = 'store';
    }
}

namespace Magento\Framework\HTTP\Client {
    class CurlFactory
    {
        public array $requests = [];

        public function __construct(private array $responses)
        {
        }

        public function create(): Curl
        {
            return new Curl($this);
        }

        public function respond(array $request): array
        {
            $this->requests[] = $request;
            if ($this->responses === []) {
                throw new \LogicException('Unexpected HTTP request.');
            }

            return array_shift($this->responses);
        }

        public function pendingResponses(): int
        {
            return count($this->responses);
        }
    }

    class Curl
    {
        private array $headers = [];
        private array $options = [];
        private array $response = [];

        public function __construct(private readonly CurlFactory $factory)
        {
        }

        public function setTimeout($timeout): void
        {
        }

        public function setOption($option, $value): void
        {
            $this->options[$option] = $value;
        }

        public function addHeader($name, $value): void
        {
            $this->headers[$name] = $value;
        }

        public function get($url): void
        {
            $this->send('GET', $url);
        }

        public function post($url, $payload): void
        {
            $this->send('POST', $url, json_decode($payload, true, 512, JSON_THROW_ON_ERROR));
        }

        private function send(string $method, string $url, ?array $payload = null): void
        {
            $method = $this->options[\CURLOPT_CUSTOMREQUEST] ?? $method;
            $headers = $this->headers;
            $followRedirects = $this->options[\CURLOPT_FOLLOWLOCATION] ?? null;
            $this->response = $this->factory->respond(compact('method', 'url', 'headers', 'payload', 'followRedirects'));
        }

        public function getStatus(): int
        {
            return $this->response[0];
        }

        public function getBody(): string
        {
            return isset($this->response[1]) ? json_encode($this->response[1], JSON_THROW_ON_ERROR) : '';
        }
    }
}

namespace Magento\Framework\App {
    interface CacheInterface
    {
        public function load($identifier);

        public function save($data, $identifier, $tags = [], $lifeTime = null);
    }
}

namespace Magento\Framework\HTTP\PhpEnvironment {
    class RemoteAddress
    {
        public function __construct(public string $address)
        {
        }

        public function getRemoteAddress(): string
        {
            return $this->address;
        }
    }
}

namespace Magento\Framework\Lock {
    interface LockManagerInterface
    {
        public function lock(string $name, int $timeout = -1): bool;

        public function unlock(string $name): bool;
    }
}
