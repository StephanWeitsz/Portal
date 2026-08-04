<?php

namespace Packages\Core\Actions\Contracts;

interface Action
{
    /**
     * Execute the application use case.
     *
     * @param  mixed  ...$arguments
     */
    public function execute(mixed ...$arguments): mixed;
}