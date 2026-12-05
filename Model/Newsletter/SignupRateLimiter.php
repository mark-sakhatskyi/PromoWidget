<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Newsletter;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\Lock\LockManagerInterface;

class SignupRateLimiter
{
    private const WINDOW_SECONDS = 900;
    private const IP_LIMIT = 10;
    private const EMAIL_LIMIT = 3;

    public function __construct(
        private readonly CacheInterface $cache,
        private readonly LockManagerInterface $locks,
        private readonly RemoteAddress $remoteAddress
    ) {
    }

    public function allow(string $email): bool
    {
        $address = $this->remoteAddress->getRemoteAddress();
        $ip = filter_var($address, FILTER_VALIDATE_IP) === false ? false : inet_pton($address);
        $now = time();
        $bucket = intdiv($now, self::WINDOW_SECONDS);
        $ttl = self::WINDOW_SECONDS - ($now % self::WINDOW_SECONDS);

        return $this->consume('ip', $ip === false ? 'unknown' : $ip, $bucket, $ttl, self::IP_LIMIT)
            && $this->consume('email', strtolower($email), $bucket, $ttl, self::EMAIL_LIMIT);
    }

    private function consume(string $kind, string $value, int $bucket, int $ttl, int $limit): bool
    {
        $key = 'promo_widget_signup_' . hash('sha256', $kind . ':' . $bucket . ':' . $value);
        if (!$this->locks->lock($key, 1)) {
            return false;
        }

        try {
            $count = (int) $this->cache->load($key);

            return $count < $limit && $this->cache->save((string) ($count + 1), $key, [], $ttl);
        } finally {
            $this->locks->unlock($key);
        }
    }
}
