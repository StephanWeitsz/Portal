<?php

namespace Packages\Core\Actions;

use Packages\Core\Actions\Contracts\Action;
use Illuminate\Support\Facades\DB;

abstract class BaseAction implements Action
{
    protected bool $withinTransaction = true;

    abstract protected function handle(mixed ...$arguments): mixed;

    public function execute(mixed ...$arguments): mixed
    {
        if (! $this->withinTransaction) {
            return $this->handle(...$arguments);
        }

        return DB::transaction(fn () => $this->handle(...$arguments));
    }
}