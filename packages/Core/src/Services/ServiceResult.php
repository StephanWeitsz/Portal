<?php

namespace Packages\Core\Services;

use Illuminate\Contracts\Support\Arrayable;

readonly class ServiceResult implements Arrayable
{
    public function __construct(
        public bool $success,
        public string $message = '',
        public mixed $data = null,
    ) {
    }

    public static function success(mixed $data = null, string $message = ''): self
    {
        return new self(true, $message, $data);
    }

    public static function failure(string $message, mixed $data = null): self
    {
        return new self(false, $message, $data);
    }

    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'message' => $this->message,
            'data' => $this->data,
        ];
    }
}