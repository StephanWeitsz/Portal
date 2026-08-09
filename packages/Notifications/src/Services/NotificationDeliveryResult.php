<?php

namespace Packages\Notifications\Services;

class NotificationDeliveryResult
{
    public function __construct(
        public readonly string $status,
        public readonly ?string $providerMessageId = null,
        public readonly ?string $error = null,
    ) {
    }

    public static function sent(?string $providerMessageId = null): self
    {
        return new self('sent', $providerMessageId);
    }

    public static function skipped(string $reason): self
    {
        return new self('skipped', null, $reason);
    }

    public static function failed(string $error): self
    {
        return new self('failed', null, $error);
    }
}
