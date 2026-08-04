<?php

namespace Packages\Core\Support;

class ModuleRegistry
{
    /** @var array<string, array<string, mixed>> */
    private array $modules = [];

    public function register(string $name, array $metadata = []): void
    {
        $this->modules[$name] = $metadata;
    }

    public function all(): array
    {
        return $this->modules;
    }

    public function enabled(string $name): bool
    {
        return (bool) data_get($this->modules, $name.'.enabled', true);
    }
}