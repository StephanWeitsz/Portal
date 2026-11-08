<div class="portal-dashboard space-y-6">
    <x-section-banner :dashboard="true">
        <h1>Your village at a glance.</h1>
        <p>A clear view of your community’s finances, collections, and accounts.</p>
        <span class="portal-welcome-label">{{ __('Managing Agent Dashboard') }}</span>
    </x-section-banner>

    @include('livewire.dashboards.partials.summary-cards', ['cards' => $dashboard['summaryCards']])

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_26rem]">
        <section class="portal-panel rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-lg font-semibold">Collections</h2>
                <span class="text-sm text-zinc-500">6 months</span>
            </div>
            <div class="mt-5">
                @include('livewire.dashboards.partials.bar-chart', ['items' => $dashboard['collectionsChart']])
            </div>
        </section>

        <section class="portal-panel rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold">Aging report</h2>
            <div class="mt-4 space-y-3">
                @foreach ($dashboard['aging'] as $bucket)
                    <div class="flex items-center justify-between gap-4 rounded-md bg-zinc-50 p-3 dark:bg-zinc-800">
                        <span class="font-medium">{{ $bucket['label'] }}</span>
                        <span class="tabular-nums">{{ $metrics->money($bucket['value']) }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="portal-panel rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold">Imports</h2>
            <div class="mt-4 overflow-hidden rounded-md border border-zinc-200 dark:border-zinc-800">
                <table class="w-full text-left text-sm">
                    <thead class="bg-zinc-50 text-zinc-500 dark:bg-zinc-800">
                        <tr>
                            <th class="p-3">Source</th>
                            <th class="p-3">Status</th>
                            <th class="p-3 text-right">Matched</th>
                            <th class="p-3 text-right">Failed</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($dashboard['imports'] as $import)
                            <tr>
                                <td class="p-3">{{ str($import->source)->headline() }}</td>
                                <td class="p-3">{{ str($import->status)->headline() }}</td>
                                <td class="p-3 text-right">{{ $import->matched_rows }}</td>
                                <td class="p-3 text-right">{{ $import->failed_rows }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-6 text-center text-zinc-500">No imports yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="portal-panel rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold">Reconciliations</h2>
            <div class="mt-4 space-y-3">
                @forelse ($dashboard['reconciliations'] as $payment)
                    <div class="rounded-md border border-zinc-200 p-3 dark:border-zinc-800">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <div class="font-medium">{{ $payment->reference }}</div>
                                <div class="mt-1 text-xs text-zinc-500">{{ $payment->user?->name ?? 'Unlinked payer' }} · {{ str($payment->status)->headline() }}</div>
                            </div>
                            <div class="tabular-nums">{{ $metrics->money($payment->amount) }}</div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-zinc-500">No reconciliation items.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
