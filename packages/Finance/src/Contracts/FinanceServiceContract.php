<?php

namespace Packages\Finance\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Packages\Finance\Models\LedgerTransaction;
use Packages\Properties\Models\Property;

interface FinanceServiceContract
{
    public function moduleName(): string;

    public function generateLevy(Property|int $property, string|int|float $amount, CarbonInterface|string|null $effectiveDate = null, array $attributes = []): LedgerTransaction;

    public function recordPayment(Property|int $property, string|int|float $amount, CarbonInterface|string|null $effectiveDate = null, array $attributes = []): LedgerTransaction;

    public function applyPenalty(Property|int $property, string|int|float $amount, CarbonInterface|string|null $effectiveDate = null, array $attributes = []): LedgerTransaction;

    public function applyCredit(Property|int $property, string|int|float $amount, CarbonInterface|string|null $effectiveDate = null, array $attributes = []): LedgerTransaction;

    public function postAdjustment(Property|int $property, string|int|float $amount, string $direction, CarbonInterface|string|null $effectiveDate = null, array $attributes = []): LedgerTransaction;

    public function reverseTransaction(LedgerTransaction|int $transaction, string $reason, CarbonInterface|string|null $effectiveDate = null): LedgerTransaction;

    public function balanceForProperty(Property|int $property, CarbonInterface|string|null $asOf = null): string;

    public function balanceForHousehold(int $householdId, CarbonInterface|string|null $asOf = null): string;

    public function balanceForOwner(int $ownerId, CarbonInterface|string|null $asOf = null): string;

    public function entriesForProperty(Property|int $property, CarbonInterface|string|null $asOf = null): EloquentCollection;
}
