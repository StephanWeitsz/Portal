<?php

namespace Packages\Ownerships\Actions;

use Packages\Core\Actions\BaseAction;
use Packages\Core\Services\ServiceResult;
use Packages\Ownerships\Contracts\OwnershipsServiceContract;
use Packages\Ownerships\DTOs\OwnershipsData;

class OwnershipsAction extends BaseAction
{
    public function __construct(private readonly OwnershipsServiceContract $ownerships) {}

    protected function handle(mixed ...$arguments): ServiceResult
    {
        $data = $arguments[0] ?? null;

        if (! $data instanceof OwnershipsData) {
            $data = OwnershipsData::fromArray((array) $data);
        }

        return $this->ownerships->create($data);
    }
}
