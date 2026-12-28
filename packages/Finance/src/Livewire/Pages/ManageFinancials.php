<?php

namespace Packages\Finance\Livewire\Pages;

use Packages\Finance\Models\BillingAccount;
use Packages\Finance\Services\Billing\BillingAccountSync;
use Packages\Finance\Services\Billing\BillingCycleService;
use Livewire\WithPagination;
use Packages\Finance\Models\BillingCharge;
use Packages\Finance\Models\BillingPayment;
use Packages\Finance\Models\BillingStatement;
use Packages\Finance\Models\PaymentImport;
use Packages\Finance\Models\PaymentMethod;
use Packages\Finance\Models\RecurringPayment;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Packages\Finance\Contracts\FinanceServiceContract;
use Packages\Finance\DTOs\BillingPaymentData;
use Packages\Finance\DTOs\EftImportData;
use Packages\Finance\DTOs\LedgerImportData;
use Packages\Finance\DTOs\LedgerEntryData;
use Packages\Finance\DTOs\LevyRunData;
use Packages\Finance\DTOs\RecurringPaymentData;
use Packages\Finance\DTOs\StatementRunData;
use Packages\Finance\Models\LedgerEntry;
use Packages\Households\Models\Household;
use Packages\Properties\Models\Property;
use Packages\Vehicles\Models\VehicleTagApplication;
use Packages\Vehicles\States\Collected;

#[Title('Financials')]
class ManageFinancials extends Component
{
    use WithFileUploads, WithPagination;

    public string $syncAmount = '';
    public bool $replaceRates = false;
    public string $accountSearch = '';
    #[\Livewire\Attributes\Locked]
    public ?int $editingAccount = null;
    public string $accountRate = '';
    public bool $accountActive = true;

    private const RATE = ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'];

    public function updatedAccountSearch(): void
    {
        $this->resetPage('accountsPage');
    }

    public function syncAccounts(BillingAccountSync $sync): void
    {
        $this->ensureCanManageFinancials();
        $this->validate(['syncAmount' => self::RATE]);

        try {
            $result = $sync->sync((float) $this->syncAmount, $this->replaceRates);
        } catch (\Throwable $error) {
            report($error);
            $this->addError('syncAmount', 'Account sync failed. No changes saved. Check the application log.');

            return;
        }

        $this->reset('replaceRates', 'editingAccount');
        session()->flash('status', "Billing accounts synced. {$result['created']} created, {$result['updated']} updated, {$result['unchanged']} unchanged.");
    }

    public function editAccount(int $id): void
    {
        $this->ensureCanManageFinancials();
        $account = BillingAccount::findOrFail($id);
        $this->editingAccount = $id;
        $this->accountRate = $account->monthly_levy_amount;
        $this->accountActive = $account->status === 'active';
    }

    public function cancelAccountEdit(): void
    {
        $this->reset('editingAccount', 'accountRate', 'accountActive');
        $this->resetValidation('accountRate');
    }

    public function saveAccount(): void
    {
        $this->ensureCanManageFinancials();
        $this->validate(['accountRate' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99']]);
        BillingAccount::findOrFail($this->editingAccount)->update([
            'monthly_levy_amount' => $this->accountRate,
            'status' => $this->accountActive ? 'active' : 'inactive',
        ]);
        $this->reset('editingAccount');
        session()->flash('status', 'Billing account updated. Existing charges are unchanged.');
    }

    private function levyPreview(): ?array
    {
        if (! $this->canManageFinancials() || $this->tab !== 'levies'
            || ! Carbon::hasFormat($this->levyPeriodStart, 'Y-m-d')
            || ! Carbon::hasFormat($this->levyPeriodEnd, 'Y-m-d')
            || $this->levyPeriodEnd < $this->levyPeriodStart
            || ($this->levyAmount !== '' && ! validator(['amount' => $this->levyAmount], ['amount' => self::RATE])->passes())) {
            return null;
        }

        return app(BillingCycleService::class)->preview(
            $this->levyPeriodStart, $this->levyPeriodEnd, $this->levyAmount === '' ? null : (float) $this->levyAmount
        );
    }

    #[Url]
    public string $tab = 'ledger';

    public ?int $ledgerPropertyId = null;

    public string $ledgerType = 'adjustment';

    public string $ledgerDirection = 'debit';

    public string $ledgerAmount = '';

    public ?string $ledgerEffectiveDate = null;

    public string $ledgerDescription = '';

    public string $levyPeriodStart = '';

    public string $levyPeriodEnd = '';

    public string $levyDueDate = '';

    public string $levyAmount = '';

    public string $statementPeriodStart = '';

    public string $statementPeriodEnd = '';

    public string $summaryPeriodStart = '';

    public string $summaryPeriodEnd = '';

    public ?int $paymentBillingAccountId = null;

    public string $paymentAccountSearch = '';

    public string $paymentAmount = '';

    public string $paymentDate = '';

    public string $paymentReference = '';

    public string $paymentMethod = 'eft';

    public $paymentProof = null;

    public ?int $recurringUserId = null;

    public ?int $recurringPaymentMethodId = null;

    public string $recurringAmount = '';

    public string $recurringFrequency = 'monthly';

    public string $recurringStartsOn = '';

    public string $recurringNextRunOn = '';

    public $eftImportFile = null;

    public $ledgerImportFile = null;

    public function mount(): void
    {
        $today = Carbon::today();
        $this->levyPeriodStart = $today->copy()->startOfMonth()->toDateString();
        $this->levyPeriodEnd = $today->copy()->endOfMonth()->toDateString();
        $this->levyDueDate = $today->copy()->endOfMonth()->addDays(7)->toDateString();
        $this->statementPeriodStart = $this->levyPeriodStart;
        $this->statementPeriodEnd = $this->levyPeriodEnd;
        $this->summaryPeriodStart = $this->levyPeriodStart;
        $this->summaryPeriodEnd = $this->levyPeriodEnd;
        $this->ledgerEffectiveDate = $today->toDateString();
        $this->paymentDate = $today->toDateString();
        $this->recurringStartsOn = $today->toDateString();
        $this->recurringNextRunOn = $today->toDateString();
        $this->tab = request('tab', $this->tab);

        if (! $this->canManageFinancials()) {
            $this->tab = 'payments';
        }
    }

    public function postLedgerEntry(FinanceServiceContract $finance): void
    {
        $this->ensureCanManageFinancials();

        $data = $this->validate([
            'ledgerPropertyId' => ['required', 'integer', 'exists:properties,id'],
            'ledgerType' => ['required', 'in:levy,payment,penalty,credit,adjustment'],
            'ledgerDirection' => ['required', 'in:debit,credit'],
            'ledgerAmount' => ['required', 'numeric', 'min:0.01'],
            'ledgerEffectiveDate' => ['nullable', 'date'],
            'ledgerDescription' => ['nullable', 'string', 'max:255'],
        ]);

        $finance->postLedgerEntry(new LedgerEntryData(
            propertyId: (int) $data['ledgerPropertyId'],
            amount: $data['ledgerAmount'],
            entryType: $data['ledgerType'],
            direction: $data['ledgerDirection'],
            effectiveDate: $data['ledgerEffectiveDate'],
            description: $data['ledgerDescription'] ?: null,
        ));

        $this->reset(['ledgerAmount', 'ledgerDescription']);
        session()->flash('status', 'Ledger entry posted.');
    }

    public function runLevies(FinanceServiceContract $finance): void
    {
        $this->ensureCanManageFinancials();

        $data = $this->validate([
            'levyPeriodStart' => ['required', 'date'],
            'levyPeriodEnd' => ['required', 'date', 'after_or_equal:levyPeriodStart'],
            'levyDueDate' => ['required', 'date', 'after_or_equal:levyPeriodStart'],
            'levyAmount' => ['nullable', ...array_slice(self::RATE, 1)],
        ]);

        try {
            $result = $finance->runMonthlyLevies(new LevyRunData(
                periodStart: $data['levyPeriodStart'],
                periodEnd: $data['levyPeriodEnd'],
                dueDate: $data['levyDueDate'],
                defaultLevyAmount: $data['levyAmount'] === '' ? null : (float) $data['levyAmount'],
            ));
        } catch (\Throwable $error) {
            report($error);
            $this->addError('levyRun', 'Levy generation failed. Check recent charges and the application log before retrying.');

            return;
        }

        $this->summaryPeriodStart = $data['levyPeriodStart'];
        $this->summaryPeriodEnd = $data['levyPeriodEnd'];

        if (! $result['charges'] && ! $result['invoices']) {
            $this->addError('levyRun', 'No new charges or invoices. Review the levy preview below.');

            return;
        }

        session()->flash('status', "{$result['charges']} levy charges and {$result['invoices']} invoices generated.");
    }

    public function generateStatements(FinanceServiceContract $finance): void
    {
        $this->ensureCanManageFinancials();

        $data = $this->validate([
            'statementPeriodStart' => ['required', 'date'],
            'statementPeriodEnd' => ['required', 'date', 'after_or_equal:statementPeriodStart'],
        ]);

        $created = $finance->generateStatements(new StatementRunData($data['statementPeriodStart'], $data['statementPeriodEnd'], false));

        $this->summaryPeriodStart = $data['statementPeriodStart'];
        $this->summaryPeriodEnd = $data['statementPeriodEnd'];

        session()->flash('status', $created > 0
            ? "{$created} statements generated."
            : 'No new statements generated. Existing statements for this period were refreshed.'
        );
    }

    public function recordPayment(FinanceServiceContract $finance): void
    {
        $data = $this->validate([
            'paymentBillingAccountId' => ['required', 'integer', 'exists:billing_accounts,id'],
            'paymentAmount' => ['required', 'numeric', 'min:0.01'],
            'paymentDate' => ['required', 'date'],
            'paymentReference' => ['nullable', 'string', 'max:120'],
            'paymentMethod' => ['required', 'in:eft,instant_eft,bank_deposit,cash_deposit,card,debit_order,other'],
            'paymentProof' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        abort_unless($this->canUseBillingAccount((int) $data['paymentBillingAccountId']), 403);

        $proofPath = $this->paymentProof->store('payment-proofs/'.now()->format('Y/m'), 'local');

        $finance->recordBillingPayment(new BillingPaymentData(
            billingAccountId: (int) $data['paymentBillingAccountId'],
            amount: $data['paymentAmount'],
            recordedById: (int) auth()->id(),
            paymentDate: $data['paymentDate'],
            reference: $data['paymentReference'] ?: null,
            method: $data['paymentMethod'] ?: null,
            proofDisk: 'local',
            proofPath: $proofPath,
            proofOriginalName: $this->paymentProof->getClientOriginalName(),
            proofMimeType: $this->paymentProof->getMimeType(),
            proofSize: $this->paymentProof->getSize(),
        ));

        $this->reset(['paymentAmount', 'paymentReference', 'paymentProof']);
        session()->flash('status', 'Payment recorded and allocated.');
    }

    public function createRecurringPayment(FinanceServiceContract $finance): void
    {
        $this->ensureCanManageFinancials();

        $data = $this->validate([
            'recurringUserId' => ['required', 'integer', 'exists:users,id'],
            'recurringPaymentMethodId' => ['required', 'integer', 'exists:payment_methods,id'],
            'recurringAmount' => ['required', 'numeric', 'min:0.01'],
            'recurringFrequency' => ['required', 'in:weekly,monthly,quarterly,annually,yearly'],
            'recurringStartsOn' => ['required', 'date'],
            'recurringNextRunOn' => ['required', 'date'],
        ]);

        $finance->createRecurringPayment(new RecurringPaymentData(
            userId: (int) $data['recurringUserId'],
            paymentMethodId: (int) $data['recurringPaymentMethodId'],
            amount: $data['recurringAmount'],
            frequency: $data['recurringFrequency'],
            startsOn: $data['recurringStartsOn'],
            nextRunOn: $data['recurringNextRunOn'],
        ));

        $this->reset(['recurringAmount']);
        session()->flash('status', 'Recurring payment created.');
    }

    public function createEftImport(FinanceServiceContract $finance): void
    {
        $this->ensureCanManageFinancials();

        $data = $this->validate([
            'eftImportFile' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $path = $data['eftImportFile']->store('imports/eft/'.now()->format('Y/m'), 'local');

        $finance->createEftImport(new EftImportData((int) auth()->id(), 'local', $path));

        $this->reset(['eftImportFile']);
        session()->flash('status', 'EFT import queued.');
    }

    public function createLedgerImport(FinanceServiceContract $finance): void
    {
        $this->ensureCanManageFinancials();

        $data = $this->validate([
            'ledgerImportFile' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $path = $data['ledgerImportFile']->store('imports/ledger/'.now()->format('Y/m'), 'local');

        $finance->createLedgerImport(new LedgerImportData((int) auth()->id(), 'local', $path));

        $this->reset(['ledgerImportFile']);
        session()->flash('status', 'Ledger import queued.');
    }

    public function render(FinanceServiceContract $finance): View
    {
        return view('finance::livewire.pages.manage-financials', [
            'preview' => $this->levyPreview(),
            'missingAccounts' => $this->canManageFinancials() ? Property::query()->where('status', 'active')
                ->whereNotIn('id', BillingAccount::query()->whereNotNull('unit_id')->select('unit_id'))->count() : 0,
            'accounts' => $this->canManageFinancials() && $this->tab === 'accounts'
                ? BillingAccount::query()->when(trim($this->accountSearch) !== '', function ($query) {
                    $term = '%'.trim($this->accountSearch).'%';
                    $query->where('account_number', 'like', $term)->orWhere('owner_name', 'like', $term)
                        ->orWhere('property_reference', 'like', $term);
                })->orderBy('account_number')->paginate(15, ['*'], 'accountsPage') : null,
            'summary' => $finance->summary($this->summaryPeriodStart, $this->summaryPeriodEnd),
            'canManageFinancials' => $this->canManageFinancials(),
            'paymentMethodOptions' => $this->paymentMethodOptions(),
            'properties' => Property::query()->orderBy('property_number')->limit(200)->get(),
            'billingAccounts' => $this->paymentBillingAccounts(),
            'users' => User::query()->orderBy('name')->limit(200)->get(),
            'paymentMethods' => PaymentMethod::query()->with('user')->latest()->limit(200)->get(),
            'ledgerEntries' => LedgerEntry::query()->with(['transaction', 'property'])->latest('effective_date')->latest('id')->limit(15)->get(),
            'charges' => BillingCharge::query()->with('account')->latest('charge_date')->limit(15)->get(),
            'statements' => BillingStatement::query()->with('account')->latest('period_end')->limit(15)->get(),
            'payments' => $this->recentPayments(),
            'recurringPayments' => RecurringPayment::query()->with(['user', 'paymentMethod'])->latest()->limit(15)->get(),
            'imports' => PaymentImport::query()->latest()->limit(15)->get(),
            'paymentStatusReport' => $this->tab === 'reports' ? $this->paymentStatusReport() : collect(),
            'nonPayingVehicleTags' => $this->tab === 'reports' ? $this->nonPayingVehicleTags() : collect(),
        ]);
    }

    public function updatedTab(string $tab): void
    {
        if (! $this->canManageFinancials() && $tab !== 'payments') {
            $this->tab = 'payments';
        }
    }

    private function paymentBillingAccounts()
    {
        $search = trim($this->paymentAccountSearch);

        $accounts = BillingAccount::query()
            ->active()
            ->when(! $this->canManageFinancials(), function ($query): void {
                $user = auth()->user();

                $query->where(function ($query) use ($user): void {
                    $query
                        ->where('owner_user_id', $user?->id)
                        ->orWhere('owner_email', $user?->email);
                });
            })
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';

                $query->where(function ($query) use ($like): void {
                    $query
                        ->where('account_number', 'like', $like)
                        ->orWhere('owner_name', 'like', $like)
                        ->orWhere('owner_email', 'like', $like)
                        ->orWhere('property_reference', 'like', $like);
                });
            })
            ->orderBy('account_number')
            ->limit($search === '' ? 50 : 100)
            ->get();

        if ($this->paymentBillingAccountId === null || $accounts->contains('id', $this->paymentBillingAccountId)) {
            return $accounts;
        }

        $selected = $this->canUseBillingAccount($this->paymentBillingAccountId)
            ? BillingAccount::query()->active()->find($this->paymentBillingAccountId)
            : null;

        return $selected === null ? $accounts : $accounts->prepend($selected);
    }

    private function recentPayments()
    {
        return BillingPayment::query()
            ->with('account')
            ->when(! $this->canManageFinancials(), function ($query): void {
                $query->where('recorded_by_id', auth()->id());
            })
            ->latest('payment_date')
            ->limit(15)
            ->get();
    }

    private function paymentStatusReport()
    {
        if (! $this->canManageFinancials()) {
            return collect();
        }

        return BillingAccount::query()
            ->with(['owner', 'latestStatement'])
            ->withSum(['charges as outstanding_balance' => fn ($query) => $query->where('balance', '>', 0)], 'balance')
            ->active()
            ->orderBy('owner_name')
            ->get()
            ->map(function (BillingAccount $account): array {
                $balance = (float) ($account->outstanding_balance ?? 0);

                return [
                    'account' => $account,
                    'balance' => $balance,
                    'status' => $balance > 0 ? 'Non-paying / outstanding' : 'Paid up',
                    'last_statement' => $account->latestStatement,
                ];
            });
    }

    private function nonPayingVehicleTags()
    {
        if (! $this->canManageFinancials()) {
            return collect();
        }

        $nonPaying = $this->paymentStatusReport()
            ->filter(fn (array $row): bool => $row['balance'] > 0);

        $ownerUserIds = $nonPaying
            ->pluck('account.owner_user_id')
            ->filter()
            ->unique()
            ->values();

        $propertyReferences = $nonPaying
            ->pluck('account.property_reference')
            ->filter()
            ->map(fn (string $reference): string => trim($reference))
            ->filter()
            ->unique()
            ->values();

        $householdIds = Household::query()
            ->whereHas('property', function ($query) use ($propertyReferences): void {
                $query->whereIn('property_number', $propertyReferences)
                    ->orWhereIn('street', $propertyReferences);
            })
            ->pluck('id');

        if ($ownerUserIds->isEmpty() && $householdIds->isEmpty()) {
            return collect();
        }

        return VehicleTagApplication::query()
            ->with(['resident', 'household.property', 'occupant'])
            ->where('state', Collected::$name)
            ->where(function ($query) use ($ownerUserIds, $householdIds): void {
                $query->when($ownerUserIds->isNotEmpty(), fn ($query) => $query->orWhereIn('resident_id', $ownerUserIds))
                    ->when($householdIds->isNotEmpty(), fn ($query) => $query->orWhereIn('household_id', $householdIds));
            })
            ->latest()
            ->limit(200)
            ->get();
    }

    private function paymentMethodOptions(): array
    {
        return [
            'eft' => 'EFT',
            'instant_eft' => 'Instant EFT',
            'bank_deposit' => 'Bank deposit',
            'cash_deposit' => 'Cash deposit',
            'card' => 'Card',
            'debit_order' => 'Debit order',
            'other' => 'Other',
        ];
    }

    private function canUseBillingAccount(int $billingAccountId): bool
    {
        if ($this->canManageFinancials()) {
            return BillingAccount::query()->active()->whereKey($billingAccountId)->exists();
        }

        $user = auth()->user();

        return BillingAccount::query()
            ->active()
            ->whereKey($billingAccountId)
            ->where(function ($query) use ($user): void {
                $query
                    ->where('owner_user_id', $user?->id)
                    ->orWhere('owner_email', $user?->email);
            })
            ->exists();
    }

    private function canManageFinancials(): bool
    {
        return auth()->user()?->hasAnyRole(['super-admin', 'hoa-admin', 'managing-agent']) ?? false;
    }

    private function ensureCanManageFinancials(): void
    {
        abort_unless($this->canManageFinancials(), 403);
    }
}
