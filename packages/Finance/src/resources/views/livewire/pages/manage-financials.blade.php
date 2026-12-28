<div class="space-y-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100">Financials</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $canManageFinancials ? 'Manage ledger activity, levies, statements, payments, recurring payments, and EFT reconciliation.' : 'Submit payments and proof of payment.' }}</p>
        </div>
        @if ($canManageFinancials)
            <a href="{{ route('marketplace.index') }}#marketplace-fee-ledger" class="text-sm font-medium underline">Marketplace fee ledger</a>
        @endif
    </div>

    @if (session('status'))
        <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">
            {{ session('status') }}
        </div>
    @endif

    @if($canManageFinancials)
    <div class="flex flex-col gap-3 rounded-lg border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 md:flex-row md:items-end">
        <div class="grid gap-3 md:grid-cols-2">
            <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Summary start
                <input wire:model.live="summaryPeriodStart" type="date" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
            </label>
            <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Summary end
                <input wire:model.live="summaryPeriodEnd" type="date" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
            </label>
        </div>
        <div class="text-sm text-zinc-500 dark:text-zinc-400">Cards show charges and payments for the selected period. Outstanding is live across all unpaid charges.</div>
    </div>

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
                'levies' => 'Levies',
                'accounts' => 'Billing accounts',
                'ledger' => 'Ledger',
                'eft' => 'EFT reconciliation',
                'payments' => 'Payments',
                'statements' => 'Statements',
                'reports' => 'Reports',
                'recurring' => 'Recurring payments',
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
            <div class="space-y-6">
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

                <form wire:submit="createLedgerImport" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Import ledger CSV</h2>
                <a href="{{ asset('samples/imports/ledger.csv') }}" download="ledger-sample.csv" class="inline-block text-sm font-medium text-blue-600 underline dark:text-blue-400">Download sample CSV</a>
                <a href="{{ route('admin.import-exports.download', 'ledger') }}" class="ml-4 inline-block text-sm font-medium text-blue-600 underline dark:text-blue-400">Download current table CSV</a>
                <p class="text-sm text-zinc-600 dark:text-zinc-300">Replace the example row with your own data. The property address must match an existing property. Table downloads include importable ledger entry types; reversal entries are excluded.</p>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">Ledger file
                        <input wire:model="ledgerImportFile" type="file" accept=".csv,.txt,text/csv" class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        @error('ledgerImportFile') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>
                    <button type="submit" wire:loading.attr="disabled" wire:target="ledgerImportFile,createLedgerImport" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white disabled:opacity-60 dark:bg-white dark:text-zinc-900">Queue ledger import</button>
                </form>
            </div>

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

    @if($missingAccounts)
        <div role="alert" class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
            Active properties without billing accounts: {{ $missingAccounts }}. They will be skipped.
            <button type="button" class="font-semibold underline" wire:click="$set('tab', 'accounts')">Review billing accounts</button>
        </div>
    @endif

    @if($canManageFinancials && in_array($tab, ['accounts', 'levies']) && $errors->any())
        <div role="alert" class="rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-800">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    @if($accounts)
        <section class="space-y-5 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="font-semibold">Sync billing accounts</h2>
            <p class="text-sm">Create missing accounts for active properties, refresh owner and household details and fill in zero rates. Inactive accounts stay inactive. Existing charges stay unchanged.</p>
            <form wire:submit="syncAccounts" wire:confirm="Sync accounts using the selected rate and replacement option?" class="flex flex-wrap items-end gap-4 text-sm">
                <label>Monthly levy (R)
                    <input required type="number" min="0.01" step="0.01" wire:model="syncAmount" class="mt-1 block w-full rounded-md border-zinc-300 dark:bg-zinc-950">
                </label>
                <label class="py-2"><input type="checkbox" wire:model="replaceRates"> Replace all existing rates for active properties</label>
                <button class="rounded-md bg-zinc-900 px-4 py-2 font-medium text-white dark:bg-white dark:text-zinc-900">Sync Billing Accounts</button>
            </form>
        </section>
        <section class="space-y-4 rounded-lg border border-zinc-200 p-5 dark:border-zinc-700">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold">Billing accounts ({{ $accounts->total() }})</h2>
                <input type="search" aria-label="Find billing accounts" placeholder="Account, owner or property" wire:model.live.debounce.350ms="accountSearch" class="w-full rounded-md border-zinc-300 text-sm md:w-80 dark:bg-zinc-950">
            </div>
            @forelse($accounts as $account)
                <div wire:key="billing-{{ $account->id }}" class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 pt-3 text-sm dark:border-zinc-700">
                    <div><strong>{{ $account->account_number }}</strong> · {{ $account->property_reference }}<p>{{ $account->owner_name }}</p></div>
                    @if($editingAccount === $account->id)
                        <form wire:submit="saveAccount" class="flex flex-wrap items-center gap-3">
                            <label>Monthly R <input type="number" min="0" step="0.01" required wire:model="accountRate" class="w-32 rounded-md border-zinc-300 dark:bg-zinc-950"></label>
                            <label><input type="checkbox" wire:model="accountActive"> Active</label>
                            <button class="rounded-md bg-blue-700 px-3 py-2 text-white">Save</button>
                            <button type="button" wire:click="cancelAccountEdit">Cancel</button>
                        </form>
                    @else
                        <div>{{ ucfirst($account->status) }} · R {{ number_format($account->monthly_levy_amount, 2) }} / month
                            <button class="ml-3 font-medium underline" wire:click="editAccount({{ $account->id }})">Edit</button>
                        </div>
                    @endif
                </div>
            @empty
                <p>No matching billing accounts.</p>
            @endforelse
            <div class="billing-account-pagination">
                {{ $accounts->onEachSide(1)->links() }}
            </div>
        </section>
    @endif

    @if($canManageFinancials && $tab === 'levies')
        <div class="grid gap-6 xl:grid-cols-[420px_minmax(0,1fr)]">
            <form wire:submit="runLevies" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Generate monthly levies</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Period start<input wire:model.live.debounce.350ms="levyPeriodStart" type="date" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Period end<input wire:model.live.debounce.350ms="levyPeriodEnd" type="date" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Due date<input wire:model.live.debounce.350ms="levyDueDate" type="date" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Override amount<input wire:model.live.debounce.350ms="levyAmount" type="number" step="0.01" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label>
                </div>
                <div class="space-y-2 rounded-lg bg-blue-50 p-4 text-sm text-blue-950 dark:bg-blue-950 dark:text-blue-100" aria-live="polite">
                    <h3 class="font-semibold">Levy preview</h3>
                    @if($preview)
                        <p class="text-base font-semibold">{{ $preview['count'] }} new levies · R {{ number_format($preview['total'], 2) }}</p>
                        @if($preview['fixed'])
                            <p>This period already has charges or invoices. Its original due date ({{ $preview['due'] }}) and {{ $preview['override'] ? 'override of R '.number_format($preview['override'], 2) : 'individual account rates' }} apply. Changes above are ignored for these two fields.</p>
                        @else
                            <p>Leave the override blank to use account rates. An override applies to every active account, including zero rates.</p>
                        @endif
                        @if(!$preview['active']) <p>No active billing accounts. Sync or activate accounts first.</p> @endif
                        @if($preview['billed']) <p>Already billed for this period: {{ $preview['billed'] }}. Duplicate charges will be skipped.</p> @endif
                        @if($preview['missing']) <p>Skipped without a positive monthly rate: {{ $preview['missing'] }}. Set rates in Billing accounts.</p> @endif
                        <button type="button" class="underline" wire:click="$set('tab', 'accounts')">Manage billing accounts</button>
                    @else
                        <p>Check the billing period and optional override amount.</p>
                    @endif
                </div>
                <button type="submit" wire:confirm="Generate charges and invoices for this period?" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">Generate levies</button>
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
                <a href="{{ asset('samples/imports/eft.csv') }}" download="eft-sample.csv" class="inline-block text-sm font-medium text-blue-600 underline dark:text-blue-400">Download sample CSV</a>
                <a href="{{ route('admin.import-exports.download', 'eft') }}" class="ml-4 inline-block text-sm font-medium text-blue-600 underline dark:text-blue-400">Download current table CSV</a>
                <p class="text-sm text-zinc-600 dark:text-zinc-300">Replace the example row with your own data. Use an existing billing account number, property reference or owner email for account_reference.</p>
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">EFT file
                    <input wire:model="eftImportFile" type="file" accept=".csv,.txt,text/csv" class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('eftImportFile') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <button type="submit" wire:loading.attr="disabled" wire:target="eftImportFile,createEftImport" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white disabled:opacity-60 dark:bg-white dark:text-zinc-900">Queue import</button>
            </form>

            <div class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Queued imports</h2>
                <div class="mt-4 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse($imports as $import)
                        <div class="py-3 text-sm">
                            <div class="flex items-center justify-between gap-4">
                                <div>
                                    <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $import->path }}</div>
                                    <div class="text-zinc-500">{{ str_replace('_', ' ', $import->source) }} - {{ $import->processed_rows }}/{{ $import->total_rows }} rows</div>
                                </div>
                                <div class="text-right">
                                    <div class="font-medium">{{ $import->status }}</div>
                                    <div class="text-xs text-zinc-500">{{ $import->matched_rows }} matched / {{ $import->failed_rows }} failed</div>
                                </div>
                            </div>
                            @if(! empty($import->errors))
                                <div class="mt-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
                                    <div class="font-medium">Import errors</div>
                                    <ul class="mt-1 list-disc space-y-1 pl-4">
                                        @foreach(array_slice($import->errors, 0, 8) as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                    @if(count($import->errors) > 8)
                                        <div class="mt-1 text-red-700 dark:text-red-300">{{ count($import->errors) - 8 }} more errors not shown.</div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="py-6 text-sm text-zinc-500">No EFT imports queued.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    @if($tab === 'reports')
        <div class="space-y-6">
            <section class="overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Member payment status</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
                        <thead class="bg-zinc-50 text-left text-xs uppercase text-zinc-500 dark:bg-zinc-800">
                            <tr>
                                <th class="px-5 py-3">Member / household</th>
                                <th class="px-5 py-3">Property</th>
                                <th class="px-5 py-3">Account</th>
                                <th class="px-5 py-3">Payment status</th>
                                <th class="px-5 py-3 text-right">Balance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                            @forelse($paymentStatusReport as $row)
                                <tr class="{{ $row['balance'] > 0 ? 'bg-red-50/60 dark:bg-red-950/20' : '' }}">
                                    <td class="px-5 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $row['account']->owner?->name ?? $row['account']->owner_name }}</td>
                                    <td class="px-5 py-3 text-zinc-600 dark:text-zinc-300">{{ $row['account']->property_reference ?? '-' }}</td>
                                    <td class="px-5 py-3 text-zinc-600 dark:text-zinc-300">{{ $row['account']->account_number }}</td>
                                    <td class="px-5 py-3">
                                        <span class="{{ $row['balance'] > 0 ? 'text-red-700 dark:text-red-300' : 'text-green-700 dark:text-green-300' }}">{{ $row['status'] }}</span>
                                        @if($row['last_statement'])
                                            <div class="text-xs text-zinc-500">Last statement {{ $row['last_statement']->period_end?->toDateString() }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-right font-medium">R {{ number_format($row['balance'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-8 text-sm text-zinc-500">No active billing accounts found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Vehicle tags linked to non-paying members</h2>
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Review these manually before deactivation. The current vehicle workflow does not define an automatic deactivation state.</p>
                </div>
                <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse($nonPayingVehicleTags as $tag)
                        <div class="grid gap-3 px-5 py-4 text-sm md:grid-cols-[1fr_1fr_140px] md:items-center">
                            <div>
                                <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $tag->resident?->name ?? $tag->occupant?->displayName() ?? 'Resident' }}</div>
                                <div class="text-zinc-500">{{ $tag->household?->property?->property_number }} {{ $tag->household?->property?->street }}</div>
                            </div>
                            <div class="text-zinc-600 dark:text-zinc-300">{{ $tag->plate_number }} · {{ $tag->vehicleDescription() }} · Tag {{ $tag->tag_number ?? '-' }}</div>
                            <a href="{{ route('admin.vehicles.index', ['tag' => $tag->id]) }}" class="text-sm font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400">Review tag</a>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-sm text-zinc-500">No collected vehicle tags matched non-paying accounts.</div>
                    @endforelse
                </div>
            </section>
        </div>
    @endif
</div>
