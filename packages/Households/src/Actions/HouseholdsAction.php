<?php

namespace Packages\Households\Actions;

use Packages\Core\Actions\BaseAction;
use Packages\Core\Services\ServiceResult;
use Packages\Households\Contracts\HouseholdsServiceContract;
use Packages\Households\DTOs\HouseholdsData;
use Packages\Households\Models\Household;

class HouseholdsAction extends BaseAction
{
    public function __construct(private readonly HouseholdsServiceContract $households) {}

    protected function handle(mixed ...$arguments): ServiceResult
    {
        $data = $arguments[0] ?? null;
        $household = $arguments[1] ?? null;

        if (! $data instanceof HouseholdsData) {
            $data = HouseholdsData::fromArray((array) $data);
        }

        return $household instanceof Household
            ? $this->households->update($household, $data)
            : $this->households->create($data);
    }
}
