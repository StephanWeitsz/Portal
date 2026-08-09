<?php

namespace Packages\Notifications\Services;

use Illuminate\Contracts\Support\Arrayable;

class NotificationMessage implements Arrayable
{
    public function __construct(
        public readonly string $category,
        public readonly string $subject,
        public readonly string $body,
        public readonly array $payload = [],
        public readonly ?array $channels = null,
    ) {
    }

    public static function make(
        string $category,
        string $subject,
        string $body,
        array $payload = [],
        ?array $channels = null,
    ): self {
        return new self($category, $subject, $body, $payload, $channels);
    }

    public function toArray(): array
    {
        return [
            'category' => $this->category,
            'subject' => $this->subject,
            'body' => $this->body,
            'payload' => $this->payload,
            'channels' => $this->channels,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            $data['category'],
            $data['subject'],
            $data['body'],
            $data['payload'] ?? [],
            $data['channels'] ?? null,
        );
    }
}
