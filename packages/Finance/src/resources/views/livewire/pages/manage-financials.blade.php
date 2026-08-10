<div class="space-y-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100">Financials</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $canManageFinancials ? 'Manage ledger activity, levies, statements, payments, recurring payments, and EFT reconciliation.' : 'Submit payments and proof of payment.' }}</p>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">
            {{ session('status') }}
        </div>
    @endif

    @if($canManageFinancials)
    <div class="grid gap-4 md:grid-cols-4">
        <div class="rounded-lg border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-xs font-medium uppercase text-zinc-500">Active accounts</div>
            <div class="mt-2 text-2xl font-semibold text-zinc-900 dark:text-zinc-100">{{ $summary->activeAccounts }}</div>
        </div>
        <div class="rounded-lg border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-xs font-medium uppercase text-zinc-500">Charges</div>
            <div class="mt-2 text-2xl font-semibold text-zinc-900 dark:text-zinc-100">R {{ number_format($summary->chargesTotal, 2) }}</div>
        </div>
        <div class="rounded-lg border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-xs font-medium uppercase text-zinc-500">Payments</div>
            <div class="mt-2 text-2xl font-semibold text-zinc-900 dark:text-zinc-100">R {{ number_format($summary->paymentsTotal, 2) }}</div>
        </div>
        <div class="rounded-lg border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-xs font-medium uppercase text-zinc-500">Outstanding</div>
            <div class="mt-2 text-2xl font-semibold text-zinc-900 dark:text-zinc-100">R {{ number_format($summary->outstandingTotal, 2) }}</div>
        </div>
    </div>
    @endif

    <div class="overflow-x-auto border-b border-zinc-200 dark:border-zinc-700">
        <nav class="flex min-w-max gap-1">
            @foreach($canManageFinancials ? [
                'ledger' => 'Ledger',
                'levies' => 'Levies',
                'statements' => 'Statements',
                'payments' => 'Payments',
                'recurring' => 'Recurring payments',
                'eft' => 'EFT reconciliation',
            ] : ['payments' => 'Payments'] as $key => $label)
                <button type="button" wire:click="$set('tab', '{{ $key }}')" @class([
                    'border-b-2 px-3 py-2 text-sm font-medium',
                    'border-zinc-900 text-zinc-900 dark:border-zinc-100 dark:text-zinc-100' => $tab === $key,
                    'border-transparent text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-zinc-100' => $tab !== $key,
                ])>{{ $label }}</button>
            @endforeach
        </nav>
    </div>

    @if($tab === 'ledger')
        <div class="grid gap-6 xl:grid-cols-[420px_minmax(0,1fr)]">
            <form wire:submit="postLedgerEntry" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Post ledger entry</h2>

                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">Property
                    <select wire:model="ledgerPropertyId" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        <option value="">Select property</option>
                        @foreach($properties as $property)
                            <option value="{{ $property->id }}">{{ $property->property_number }} {{ $property->street }}</option>
                        @endforeach
                    </select>
                    @error('ledgerPropertyId') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <div class="grid gap-4 md:grid-cols-2">
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Type
                        <select wire:model="ledgerType" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            <option value="levy">Levy</option>
                            <option value="payment">Payment</option>
                            <option value="penalty">Penalty</option>
                            <option value="credit">Credit</option>
                            <option value="adjustment">Adjustment</option>
                        </select>
                    </label>
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Direction
                        <select wire:model="ledgerDirection" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            <option value="debit">Debit</option>
                            <option value="credit">Credit</option>
                        </select>
                    </label>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Amount
                        <input wire:model="ledgerAmount" type="number" step="0.01" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        @error('ledgerAmount') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Effective date
                        <input wire:model="ledgerEffectiveDate" type="date" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    </label>
                </div>

                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">Description
                    <input wire:model="ledgerDescription" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                </label>

                <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">Post entry</button>
            </form>

            <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-700"><h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Recent ledger entries</h2></div>
                <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse($ledgerEntries as $entry)
                        <div class="grid gap-2 px-5 py-4 text-sm md:grid-cols-[1fr_120px_120px]">
                            <div>
                                <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ ucfirst($entry->entry_type) }} - {{ $entry->property?->property_number ?? 'No property' }}</div>
                                <div class="text-zinc-500">{{ $entry->transaction?->transaction_number }} - {{ $entry->description }}</div>
                            </div>
                            <div class="text-zinc-600 dark:text-zinc-300">{{ $entry->effective_date?->toDateString() }}</div>
                            <div class="font-medium {{ $entry->direction === 'debit' ? 'text-red-700 dark:text-red-300' : 'text-green-700 dark:text-green-300' }}">{{ ucfirst($entry->direction) }} R {{ number_format((float) $entry->amount, 2) }}</div>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-sm text-zinc-500">No ledger entries posted.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    @if($tab === 'levies')
        <div class="grid gap-6 xl:grid-cols-[420px_minmax(0,1fr)]">
            <form wire:submit="runLevies" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Generate monthly levies</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Period start<input wire:model="levyPeriodStart" type="date" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Period end<input wire:model="levyPeriodEnd" type="date" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Due date<input wire:model="levyDueDate" type="date" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Override amount<input wire:model="levyAmount" type="number" step="0.01" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                </div>
                <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">Generate levies</button>
            </form>

            <div class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Recent charges</h2>
                <div class="mt-4 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse($charges as $charge)
                        <div class="flex items-center justify-between gap-4 py-3 text-sm">
                            <div><div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $charge->description }}</div><div class="text-zinc-500">{{ $charge->account?->account_number }} - {{ $charge->charge_date?->toDateString() }}</div></div>
                            <div class="text-right"><div class="font-medium">R {{ number_format((float) $charge->amount, 2) }}</div><div class="text-xs text-zinc-500">{{ $charge->status }}</div></div>
                        </div>
                    @empty
                        <div class="py-6 text-sm text-zinc-500">No charges found.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    @if($tab === 'statements')
        <div class="grid gap-6 xl:grid-cols-[420px_minmax(0,1fr)]">
            <form wire:submit="generateStatements" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Generate statements</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Period start<input wire:model="statementPeriodStart" type="date" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Period end<input wire:model="statementPeriodEnd" type="date" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                </div>
                <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">Generate statements</button>
            </form>

            <div class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Recent statements</h2>
                <div class="mt-4 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse($statements as $statement)
                        <div class="flex items-center justify-between gap-4 py-3 text-sm">
                            <div><div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $statement->statement_number }}</div><div class="text-zinc-500">{{ $statement->account?->account_number }} - {{ $statement->period_start?->toDateString() }} to {{ $statement->period_end?->toDateString() }}</div></div>
                            <div class="font-medium">R {{ number_format((float) $statement->closing_balance, 2) }}</div>
                        </div>
                    @empty
                        <div class="py-6 text-sm text-zinc-500">No statements generated.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    @if($tab === 'payments')
        <div class="grid gap-6 xl:grid-cols-[420px_minmax(0,1fr)]">
            <form wire:submit="recordPayment" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Record payment</h2>
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">Billing account
                    <input wire:model.live.debounce.300ms="paymentAccountSearch" type="search" placeholder="Search account, owner, email, or property" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    <select wire:model="paymentBillingAccountId" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        <option value="">Select account</option>
                        @foreach($billingAccounts as $account)
                            <option value="{{ $account->id }}">{{ $account->account_number }} - {{ $account->owner_name }}{{ $account->property_reference ? ' - '.$account->property_reference : '' }}</option>
                        @endforeach
                    </select>
                    <div class="mt-1 text-xs text-zinc-500">{{ $billingAccounts->count() }} matching accounts shown</div>
                </label>
                <div class="grid gap-4 md:grid-cols-2">
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Amount<input wire:model="paymentAmount" type="number" step="0.01" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Date<input wire:model="paymentDate" type="date" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Reference<input wire:model="paymentReference" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Method
                        <select wire:model="paymentMethod" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @foreach($paymentMethodOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">Proof of payment
                    <input wire:model="paymentProof" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('paymentProof') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">Record payment</button>
            </form>

            <div class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Recent payments</h2>
                <div class="mt-4 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse($payments as $payment)
                        <div class="flex items-center justify-between gap-4 py-3 text-sm">
                            <div>
                                <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $payment->reference ?? 'Payment' }}</div>
                                <div class="text-zinc-500">{{ $payment->account?->account_number }} - {{ $payment->payment_date?->toDateString() }}</div>
                                @if($payment->proof_path)
                                    <a href="{{ route('finance.payments.proof', $payment) }}" class="text-xs font-medium text-zinc-700 underline dark:text-zinc-200">Proof of payment</a>
                                @endif
                            </div>
                            <div class="font-medium">R {{ number_format((float) $payment->amount, 2) }}</div>
                        </div>
                    @empty
                        <div class="py-6 text-sm text-zinc-500">No payments recorded.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    @if($tab === 'recurring')
        <div class="grid gap-6 xl:grid-cols-[420px_minmax(0,1fr)]">
            <form wire:submit="createRecurringPayment" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">New recurring payment</h2>
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">Resident
                    <select wire:model="recurringUserId" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        <option value="">Select resident</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }} - {{ $user->email }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">Payment method
                    <select wire:model="recurringPaymentMethodId" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        <option value="">Select method</option>
                        @foreach($paymentMethods as $method)
                            <option value="{{ $method->id }}">{{ $method->user?->name }} - {{ $method->provider }} {{ $method->type }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="grid gap-4 md:grid-cols-2">
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Amount<input wire:model="recurringAmount" type="number" step="0.01" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Frequency<select wire:model="recurringFrequency" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"><option value="weekly">Weekly</option><option value="monthly">Monthly</option><option value="quarterly">Quarterly</option><option value="annually">Annually</option></select></label>
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Starts on<input wire:model="recurringStartsOn" type="date" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Next run<input wire:model="recurringNextRunOn" type="date" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                </div>
                <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">Create recurring payment</button>
            </form>

            <div class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Recurring payments</h2>
                <div class="mt-4 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse($recurringPayments as $payment)
                        <div class="flex items-center justify-between gap-4 py-3 text-sm">
                            <div><div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $payment->user?->name }}</div><div class="text-zinc-500">{{ $payment->frequency }} - next {{ $payment->next_run_on?->toDateString() }}</div></div>
                            <div class="text-right"><div class="font-medium">R {{ number_format((float) $payment->amount, 2) }}</div><div class="text-xs text-zinc-500">{{ $payment->status }}</div></div>
                        </div>
                    @empty
                        <div class="py-6 text-sm text-zinc-500">No recurring payments configured.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    @if($tab === 'eft')
        <div class="grid gap-6 xl:grid-cols-[420px_minmax(0,1fr)]">
            <form wire:submit="createEftImport" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Queue EFT import</h2>
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">Disk<input wire:model="eftDisk" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">Path<input wire:model="eftPath" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">Queue import</button>
            </form>

            <div class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">EFT imports</h2>
                <div class="mt-4 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse($imports as $import)
                        <div class="flex items-center justify-between gap-4 py-3 text-sm">
                            <div><div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $import->path }}</div><div class="text-zinc-500">{{ $import->source }} - {{ $import->processed_rows }}/{{ $import->total_rows }} rows</div></div>
                            <div class="text-right"><div class="font-medium">{{ $import->status }}</div><div class="text-xs text-zinc-500">{{ $import->matched_rows }} matched</div></div>
                        </div>
                    @empty
                        <div class="py-6 text-sm text-zinc-500">No EFT imports queued.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
