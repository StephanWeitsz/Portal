<?php

namespace Packages\Finance\Services;

use Packages\Finance\Models\BillingAccount;
use Packages\Finance\Models\BillingPayment;
use Packages\Finance\Models\BillingStatement;
use Packages\Finance\Models\PaymentImport;
use Packages\Finance\Models\RecurringPayment;
use App\Models\User;
use Packages\Finance\Services\Billing\BillingCycleService;
use Packages\Finance\Services\Billing\FinancialSummaryService;
use Packages\Finance\Services\Billing\InvoiceGenerationService;
use Packages\Finance\Services\Billing\PaymentAllocationService;
use Packages\Finance\Services\Billing\StatementGenerationService;
use Packages\Core\Services\BaseService;
use Packages\Finance\Services\Payments\PaymentImportService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Packages\Finance\Contracts\FinanceServiceContract;
use Packages\Finance\DTOs\BillingPaymentData;
use Packages\Finance\DTOs\EftImportData;
use Packages\Finance\DTOs\FinanceData;
use Packages\Finance\DTOs\LedgerImportData;
use Packages\Finance\DTOs\LedgerEntryData;
use Packages\Finance\DTOs\LevyRunData;
use Packages\Finance\DTOs\RecurringPaymentData;
use Packages\Finance\DTOs\StatementRunData;
use Packages\Finance\Models\LedgerEntry;
use Packages\Finance\Models\LedgerTransaction;
use Packages\Properties\Models\Property;

class FinanceService extends BaseService implements FinanceServiceContract
{
    public function __construct(
        private readonly BillingCycleService $billingCycles,
        private readonly InvoiceGenerationService $invoices,
        private readonly StatementGenerationService $statements,
        private readonly PaymentAllocationService $billingPayments,
        private readonly PaymentImportService $paymentImports,
        private readonly FinancialSummaryService $financialSummary,
    ) {
    }

    public function moduleName(): string
    {
        return 'Finance';
    }

    public function summary(CarbonInterface|string|null $periodStart = null, CarbonInterface|string|null $periodEnd = null): FinanceData
    {
        $summary = $this->financialSummary->summary(
            $periodStart === null ? null : Carbon::parse($periodStart),
            $periodEnd === null ? null : Carbon::parse($periodEnd),
            includeAging: false,
        );

        return new FinanceData(
            periodStart: $summary['period']['start'],
            periodEnd: $summary['period']['end'],
            activeAccounts: $summary['accounts']['active'],
            chargesTotal: $summary['charges_total'],
            paymentsTotal: $summary['payments_total'],
            outstandingTotal: $summary['outstanding_total'],
        );
    }

    public function postLedgerEntry(LedgerEntryData $data): LedgerTransaction
    {
        return match ($data->entryType) {
            'levy' => $this->generateLevy($data->propertyId, $data->amount, $data->effectiveDate, $data->attributes()),
            'payment' => $this->recordPayment($data->propertyId, $data->amount, $data->effectiveDate, $data->attributes()),
            'penalty' => $this->applyPenalty($data->propertyId, $data->amount, $data->effectiveDate, $data->attributes()),
            'credit' => $this->applyCredit($data->propertyId, $data->amount, $data->effectiveDate, $data->attributes()),
            'adjustment' => $this->postAdjustment($data->propertyId, $data->amount, $data->direction, $data->effectiveDate, $data->attributes()),
            default => throw new InvalidArgumentException('Unsupported ledger entry type.'),
        };
    }

    public function runMonthlyLevies(LevyRunData $data): array
    {
        return DB::transaction(function () use ($data): array {
            $cycle = $this->billingCycles->createMonthlyCycle(
                $data->periodStart,
                $data->periodEnd ? CarbonImmutable::parse($data->periodEnd) : null,
                $data->dueDate ? CarbonImmutable::parse($data->dueDate) : null,
                $data->defaultLevyAmount,
                $data->metadata,
            );

            $charges = $this->billingCycles->generateMonthlyLevies($cycle);
            $invoices = $this->invoices->generateForCycle($cycle->fresh());

            return [
                'cycle' => $cycle->fresh(),
                'charges' => $charges,
                'invoices' => $invoices,
            ];
        });
    }

    public function generateStatements(StatementRunData $data): int
    {
        return $this->statements->generateForPeriod($data->periodStart, $data->periodEnd, $data->renderPdf);
    }

    public function generateStatementForAccount(int $billingAccountId, StatementRunData $data): BillingStatement
    {
        return $this->statements->generateForAccount(
            BillingAccount::query()->findOrFail($billingAccountId),
            Carbon::parse($data->periodStart),
            Carbon::parse($data->periodEnd),
            $data->renderPdf,
        );
    }

    public function recordBillingPayment(BillingPaymentData $data): BillingPayment
    {
        return $this->billingPayments->recordPayment(
            BillingAccount::query()->findOrFail($data->billingAccountId),
            (float) $data->amount,
            array_filter($data->attributes(), fn ($value): bool => $value !== null),
        );
    }

    public function createRecurringPayment(RecurringPaymentData $data): RecurringPayment
    {
        User::query()->findOrFail($data->userId);

        $startsOn = $this->date($data->startsOn);

        return RecurringPayment::query()->create([
            'user_id' => $data->userId,
            'payment_method_id' => $data->paymentMethodId,
            'amount' => $this->money($data->amount),
            'currency' => $data->currency,
            'frequency' => $data->frequency,
            'status' => RecurringPayment::STATUS_ACTIVE,
            'starts_on' => $startsOn,
            'next_run_on' => $data->nextRunOn ? $this->date($data->nextRunOn) : $startsOn,
            'ends_on' => $data->endsOn ? $this->date($data->endsOn) : null,
            'metadata' => $data->metadata,
        ]);
    }

    public function createEftImport(EftImportData $data): PaymentImport
    {
        return $this->paymentImports->createEftImport(
            User::query()->findOrFail($data->uploadedBy),
            $data->disk,
            $data->path,
        );
    }

    public function createLedgerImport(LedgerImportData $data): PaymentImport
    {
        return $this->paymentImports->createLedgerImport(
            User::query()->findOrFail($data->uploadedBy),
            $data->disk,
            $data->path,
        );
    }

    public function generateLevy(Property|int $property, string|int|float $amount, CarbonInterface|string|null $effectiveDate = null, array $attributes = []): LedgerTransaction
    {
        return $this->postPropertyEntry('levy', 'debit', $property, $amount, $effectiveDate, $attributes + [
            'description' => 'Levy generated',
        ]);
    }

    public function recordPayment(Property|int $property, string|int|float $amount, CarbonInterface|string|null $effectiveDate = null, array $attributes = []): LedgerTransaction
    {
        return $this->postPropertyEntry('payment', 'credit', $property, $amount, $effectiveDate, $attributes + [
            'description' => 'Payment received',
        ]);
    }

    public function applyPenalty(Property|int $property, string|int|float $amount, CarbonInterface|string|null $effectiveDate = null, array $attributes = []): LedgerTransaction
    {
        return $this->postPropertyEntry('penalty', 'debit', $property, $amount, $effectiveDate, $attributes + [
            'description' => 'Penalty applied',
        ]);
    }

    public function applyCredit(Property|int $property, string|int|float $amount, CarbonInterface|string|null $effectiveDate = null, array $attributes = []): LedgerTransaction
    {
        return $this->postPropertyEntry('credit', 'credit', $property, $amount, $effectiveDate, $attributes + [
            'description' => 'Credit applied',
        ]);
    }

    public function postAdjustment(Property|int $property, string|int|float $amount, string $direction, CarbonInterface|string|null $effectiveDate = null, array $attributes = []): LedgerTransaction
    {
        $this->assertDirection($direction);

        return $this->postPropertyEntry('adjustment', $direction, $property, $amount, $effectiveDate, $attributes + [
            'description' => 'Ledger adjustment',
        ]);
    }

    public function reverseTransaction(LedgerTransaction|int $transaction, string $reason, CarbonInterface|string|null $effectiveDate = null): LedgerTransaction
    {
        $original = $transaction instanceof LedgerTransaction
            ? $transaction->load('entries')
            : LedgerTransaction::query()->with('entries')->findOrFail($transaction);

        if ($original->status !== 'posted') {
            throw new InvalidArgumentException('Only posted ledger transactions can be reversed.');
        }

        if (LedgerTransaction::query()->where('reversed_transaction_id', $original->id)->exists()) {
            throw new InvalidArgumentException('This ledger transaction has already been reversed.');
        }

        return DB::transaction(function () use ($original, $reason, $effectiveDate): LedgerTransaction {
            $date = $this->date($effectiveDate);
            $reversal = $this->createTransaction('reversal', $date, [
                'description' => "Reversal of {$original->transaction_number}",
                'metadata' => ['reason' => $reason],
                'reversed_transaction_id' => $original->id,
            ]);

            foreach ($original->entries as $entry) {
                $reversal->entries()->create([
                    'property_id' => $entry->property_id,
                    'household_id' => $entry->household_id,
                    'owner_id' => $entry->owner_id,
                    'entry_type' => 'reversal',
                    'direction' => $entry->direction === 'debit' ? 'credit' : 'debit',
                    'amount' => $entry->amount,
                    'effective_date' => $date,
                    'description' => $reason,
                    'reference_type' => $entry->reference_type,
                    'reference_id' => $entry->reference_id,
                    'reversed_ledger_entry_id' => $entry->id,
                    'metadata' => ['original_entry_type' => $entry->entry_type],
                ]);
            }

            $this->logLedgerActivity($reversal, 'ledger transaction reversed', [
                'reversed_transaction_number' => $original->transaction_number,
                'reason' => $reason,
            ]);

            return $reversal->load('entries');
        });
    }

    public function balanceForProperty(Property|int $property, CarbonInterface|string|null $asOf = null): string
    {
        return $this->balanceFor('property_id', $this->propertyId($property), $asOf);
    }

    public function balanceForHousehold(int $householdId, CarbonInterface|string|null $asOf = null): string
    {
        return $this->balanceFor('household_id', $householdId, $asOf);
    }

    public function balanceForOwner(int $ownerId, CarbonInterface|string|null $asOf = null): string
    {
        return $this->balanceFor('owner_id', $ownerId, $asOf);
    }

    public function entriesForProperty(Property|int $property, CarbonInterface|string|null $asOf = null): EloquentCollection
    {
        return $this->postedEntryQuery($asOf)
            ->where('property_id', $this->propertyId($property))
            ->with('transaction')
            ->orderBy('effective_date')
            ->orderBy('id')
            ->get();
    }

    private function postPropertyEntry(string $entryType, string $direction, Property|int $property, string|int|float $amount, CarbonInterface|string|null $effectiveDate, array $attributes): LedgerTransaction
    {
        $this->assertDirection($direction);

        return DB::transaction(function () use ($entryType, $direction, $property, $amount, $effectiveDate, $attributes): LedgerTransaction {
            $date = $this->date($effectiveDate);
            $transaction = $this->createTransaction($entryType, $date, $attributes);
            $reference = $attributes['reference'] ?? null;

            $transaction->entries()->create([
                'property_id' => $this->propertyId($property),
                'household_id' => $attributes['household_id'] ?? null,
                'owner_id' => $attributes['owner_id'] ?? null,
                'entry_type' => $entryType,
                'direction' => $direction,
                'amount' => $this->money($amount),
                'effective_date' => $date,
                'description' => $attributes['entry_description'] ?? $attributes['description'] ?? null,
                'reference_type' => $reference instanceof Model ? $reference->getMorphClass() : ($attributes['reference_type'] ?? null),
                'reference_id' => $reference instanceof Model ? $reference->getKey() : ($attributes['reference_id'] ?? null),
                'metadata' => $attributes['entry_metadata'] ?? $attributes['metadata'] ?? null,
            ]);

            $this->logLedgerActivity($transaction, "{$entryType} posted", [
                'amount' => $this->money($amount),
                'direction' => $direction,
                'property_id' => $this->propertyId($property),
            ]);

            return $transaction->load('entries');
        });
    }

    private function createTransaction(string $type, CarbonInterface $date, array $attributes): LedgerTransaction
    {
        $reference = $attributes['reference'] ?? null;

        return LedgerTransaction::query()->create([
            'transaction_number' => $attributes['transaction_number'] ?? $this->nextTransactionNumber(),
            'type' => $type,
            'status' => 'posted',
            'transaction_date' => $date,
            'description' => $attributes['description'] ?? null,
            'reference_type' => $reference instanceof Model ? $reference->getMorphClass() : ($attributes['reference_type'] ?? null),
            'reference_id' => $reference instanceof Model ? $reference->getKey() : ($attributes['reference_id'] ?? null),
            'external_reference' => $attributes['external_reference'] ?? null,
            'metadata' => $attributes['metadata'] ?? null,
            'posted_by_id' => $attributes['posted_by_id'] ?? Auth::id(),
            'reversed_transaction_id' => $attributes['reversed_transaction_id'] ?? null,
        ]);
    }

    private function balanceFor(string $column, int $id, CarbonInterface|string|null $asOf): string
    {
        $balance = $this->postedEntryQuery($asOf)
            ->where($column, $id)
            ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'debit' THEN amount ELSE -amount END), 0) as balance")
            ->value('balance');

        return $this->formatBalance($balance ?? 0);
    }

    private function postedEntryQuery(CarbonInterface|string|null $asOf)
    {
        $query = LedgerEntry::query()->posted();

        if ($asOf !== null) {
            $query->whereDate('effective_date', '<=', $this->date($asOf));
        }

        return $query;
    }

    private function propertyId(Property|int $property): int
    {
        return $property instanceof Property ? (int) $property->getKey() : $property;
    }

    private function date(CarbonInterface|string|null $date): CarbonInterface
    {
        if ($date instanceof CarbonInterface) {
            return $date;
        }

        return $date === null ? CarbonImmutable::today() : CarbonImmutable::parse($date);
    }

    private function money(string|int|float $amount): string
    {
        $amount = round((float) $amount, 2);

        if ($amount <= 0.0) {
            throw new InvalidArgumentException('Ledger amounts must be greater than zero.');
        }

        return number_format($amount, 2, '.', '');
    }

    private function formatBalance(string|int|float $amount): string
    {
        return number_format(round((float) $amount, 2), 2, '.', '');
    }

    private function assertDirection(string $direction): void
    {
        if (! in_array($direction, ['debit', 'credit'], true)) {
            throw new InvalidArgumentException('Ledger entry direction must be debit or credit.');
        }
    }

    private function nextTransactionNumber(): string
    {
        return 'FIN-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6));
    }

    private function logLedgerActivity(LedgerTransaction $transaction, string $description, array $properties = []): void
    {
        activity('finance')
            ->causedBy(Auth::user())
            ->performedOn($transaction)
            ->withProperties($properties)
            ->log($description);
    }
}
