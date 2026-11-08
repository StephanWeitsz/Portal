<div class="portal-dashboard space-y-6">
    <x-section-banner :dashboard="true">
        <h1>Your community, connected.</h1>
        <p>Keep your community running smoothly. Your village at a glance.</p>
        <span class="portal-welcome-label">{{ __('HOA Admin Dashboard') }}</span>
    </x-section-banner>

    @include('livewire.dashboards.partials.summary-cards', ['cards' => $dashboard['summaryCards']])

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
        <section class="portal-panel rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold">Community stats</h2>
            <div class="mt-5">
                @include('livewire.dashboards.partials.bar-chart', ['items' => $dashboard['communityChart']])
            </div>
            <dl class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($dashboard['stats'] as $stat)
                    <div class="rounded-md bg-zinc-50 p-3 dark:bg-zinc-800">
                        <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ $stat['label'] }}</dt>
                        <dd class="mt-1 text-2xl font-semibold">{{ $stat['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="portal-panel rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold">Approvals</h2>
            <div class="mt-4 space-y-3">
                @forelse ($dashboard['approvals'] as $approval)
                    <div class="rounded-md border border-zinc-200 p-3 dark:border-zinc-800">
                        <div class="text-xs font-medium uppercase text-zinc-500">{{ $approval['type'] }}</div>
                        <div class="mt-1 font-medium">{{ $approval['title'] }}</div>
                        <div class="mt-1 text-xs text-zinc-500">{{ $approval['meta'] }}</div>
                    </div>
                @empty
                    <p class="text-sm text-zinc-500">No approvals waiting.</p>
                @endforelse
            </div>
        </section>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="portal-panel rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold">Incidents</h2>
            <div class="mt-4 space-y-4">
                @forelse ($dashboard['incidents'] as $incident)
                    <article>
                        <h3 class="font-medium">{{ $incident->title }}</h3>
                        <p class="mt-1 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">{{ $incident->body }}</p>
                    </article>
                @empty
                    <p class="text-sm text-zinc-500">No active incidents.</p>
                @endforelse
            </div>
        </section>

        <section class="portal-panel rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold">Violations</h2>
            <div class="mt-4 space-y-3">
                @forelse ($dashboard['violations'] as $violation)
                    <div class="rounded-md border border-zinc-200 p-3 dark:border-zinc-800">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <div class="font-medium">{{ $violation->title }}</div>
                                <div class="mt-1 text-xs text-zinc-500">{{ $violation->resident?->name ?? 'Resident' }} · {{ $violation->rule_reference ?? 'Rule reference pending' }}</div>
                            </div>
                            <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-800 dark:bg-amber-900 dark:text-amber-100">
                                {{ str($violation->state::getMorphClass())->headline() }}
                            </span>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-zinc-500">No violation cases.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
