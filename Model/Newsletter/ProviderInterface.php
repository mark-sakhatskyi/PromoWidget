<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Newsletter;

interface ProviderInterface
{
    public function subscribe(string $email): void;

    /** Returns subscribed, unsubscribed, or null when the status is unknown or pending. */
    public function getSubscriptionStatus(string $email): ?string;
}
