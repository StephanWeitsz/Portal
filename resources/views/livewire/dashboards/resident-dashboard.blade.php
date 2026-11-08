<div class="portal-dashboard space-y-6">
    <x-section-banner :dashboard="true">
        <h1>Welcome home, <span>{{ str(auth()->user()->name)->before(' ') }}.</span></h1>
        <p>Your home, your community. Everything you need, all in one place.</p>
        <span class="portal-welcome-label">{{ __('Resident Dashboard') }}</span>
    </x-section-banner>

    @include('livewire.dashboards.partials.summary-cards', ['cards' => $dashboard['summaryCards']])

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)]">
        <section class="portal-panel rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-lg font-semibold">Recent payments</h2>
                <span class="text-sm text-zinc-500">6 months</span>
            </div>
            <div class="mt-5">
                @include('livewire.dashboards.partials.bar-chart', ['items' => $dashboard['paymentChart']])
            </div>
            <div class="mt-6 divide-y divide-zinc-200 dark:divide-zinc-800">
                @forelse ($dashboard['payments'] as $payment)
                    <div class="flex items-center justify-between gap-4 py-3 text-sm">
                        <div>
                            <div class="font-medium">{{ $payment['reference'] }}</div>
                            <div class="text-zinc-500">{{ optional($payment['date'])->format('d M Y') ?? 'Date pending' }} · {{ $payment['status'] }}</div>
                        </div>
                        <div class="font-semibold">{{ $metrics->money($payment['amount']) }}</div>
                    </div>
                @empty
                    <p class="py-6 text-sm text-zinc-500">No recent payments yet.</p>
                @endforelse
            </div>
        </section>

        <section class="portal-panel rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold">Tickets</h2>
            <div class="mt-4 space-y-3">
                @forelse ($dashboard['tickets'] as $ticket)
                    <div class="rounded-md border border-zinc-200 p-3 dark:border-zinc-800">
                        <div class="font-medium">{{ $ticket->subject }}</div>
                        <div class="mt-1 text-xs text-zinc-500">#{{ $ticket->id }} · {{ $ticket->categoryLabel() }} · {{ $ticket->state->label() }}</div>
                    </div>
                @empty
                    <p class="text-sm text-zinc-500">No tickets logged.</p>
                @endforelse
            </div>
        </section>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="portal-panel rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold">Notices</h2>
            <div class="mt-4 space-y-4">
                @forelse ($dashboard['notices'] as $notice)
                    <article>
                        <h3 class="font-medium">{{ $notice->title }}</h3>
                        <p class="mt-1 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">{{ $notice->body }}</p>
                    </article>
                @empty
                    <p class="text-sm text-zinc-500">No current notices.</p>
                @endforelse
            </div>
        </section>

        <section class="portal-panel rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold">Events</h2>
            <div class="mt-4 space-y-4">
                @forelse ($dashboard['events'] as $event)
                    <article>
                        <h3 class="font-medium">{{ $event->title }}</h3>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $event->starts_at->format('d M Y, H:i') }} · {{ $event->location ?? 'Venue TBC' }}</p>
                    </article>
                @empty
                    <p class="text-sm text-zinc-500">No upcoming events.</p>
                @endforelse
            </div>
        </section>

        <section class="portal-panel rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold">Ads</h2>
            <div class="mt-4 space-y-4">
                @forelse ($dashboard['ads'] as $ad)
                    <article>
                        <h3 class="font-medium">{{ $ad->title }}</h3>
                        <p class="mt-1 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">{{ $ad->body }}</p>
                    </article>
                @empty
                    <p class="text-sm text-zinc-500">No marketplace ads available.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
