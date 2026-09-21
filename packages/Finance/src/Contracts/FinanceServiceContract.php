<?php

namespace Packages\Finance\Contracts;

use Packages\Finance\Models\BillingPayment;
use Packages\Finance\Models\BillingStatement;
use Packages\Finance\Models\PaymentImport;
use Packages\Finance\Models\RecurringPayment;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Packages\Finance\DTOs\BillingPaymentData;
use Packages\Finance\DTOs\EftImportData;
use Packages\Finance\DTOs\FinanceData;
use Packages\Finance\DTOs\LedgerImportData;
use Packages\Finance\DTOs\LedgerEntryData;
use Packages\Finance\DTOs\LevyRunData;
use Packages\Finance\DTOs\RecurringPaymentData;
use Packages\Finance\DTOs\StatementRunData;
use Packages\Finance\Models\LedgerTransaction;
use Packages\Properties\Models\Property;

interface FinanceServiceContract
{
    public function moduleName(): string;

    public function summary(CarbonInterface|string|null $periodStart = null, CarbonInterface|string|null $periodEnd = null): FinanceData;

    public function postLedgerEntry(LedgerEntryData $data): LedgerTransaction;

    public function runMonthlyLevies(LevyRunData $data): array;

    public function generateStatements(StatementRunData $data): int;

    public function generateStatementForAccount(int $billingAccountId, StatementRunData $data): BillingStatement;

    public function recordBillingPayment(BillingPaymentData $data): BillingPayment;

    public function createRecurringPayment(RecurringPaymentData $data): RecurringPayment;

    public function createEftImport(EftImportData $data): PaymentImport;

    public function createLedgerImport(LedgerImportData $data): PaymentImport;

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
