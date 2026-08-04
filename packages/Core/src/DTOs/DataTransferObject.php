<?php

namespace Packages\Core\DTOs;

use Illuminate\Contracts\Support\Arrayable;

abstract readonly class DataTransferObject implements Arrayable
{
    public static function fromArray(array $attributes): static
    {
        return new static(...$attributes);
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}