<x-layouts::app :title="__('Visitor analytics')">
    @php
        $dailyVisitors = collect($charts['dailyVisitors']['labels'] ?? [])
            ->map(fn ($label, $index) => ['label' => \Illuminate\Support\Carbon::parse($label)->format('d M'), 'value' => (int) ($charts['dailyVisitors']['data'][$index] ?? 0)]);
        $pageViews = collect($charts['pageViews']['labels'] ?? [])
            ->map(fn ($label, $index) => ['label' => \Illuminate\Support\Carbon::parse($label)->format('d M'), 'value' => (int) ($charts['pageViews']['data'][$index] ?? 0)]);
        $devices = collect($charts['devices']['labels'] ?? [])
            ->map(fn ($label, $index) => ['label' => $label, 'value' => (int) ($charts['devices']['data'][$index] ?? 0)])
            ->sortByDesc('value')
            ->values();
        $browsers = collect($charts['browsers']['labels'] ?? [])
            ->map(fn ($label, $index) => ['label' => $label, 'value' => (int) ($charts['browsers']['data'][$index] ?? 0)])
            ->sortByDesc('value')
            ->values();
        $barMax = fn ($items) => max(1, collect($items)->max('value') ?: 0);
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-950 dark:text-white">{{ __('Visitor analytics') }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ __('First-party traffic, visitor activity, and page interest.') }}</p>
            </div>

            <a href="{{ route('visitor-analytics.dashboard') }}" class="inline-flex items-center justify-center rounded-md border border-zinc-200 bg-white px-3 py-2 text-sm font-medium text-zinc-800 shadow-sm hover:border-zinc-300 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:border-zinc-600" wire:navigate>
                {{ __('Refresh') }}
            </a>
        </div>

        @if (session('success'))
            <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
                {{ session('error') }}
            </div>
        @endif

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
            @foreach ([
                __('Visitors today') => $stats['visitors_today'] ?? 0,
                __('Active visitors') => $stats['active_visitors'] ?? 0,
                __('Registered today') => $stats['registered_today'] ?? 0,
                __('Total page views') => $stats['total_page_views'] ?? 0,
                __('Anonymous visitors') => $stats['anonymous_visitors'] ?? 0,
            ] as $label => $value)
                <div class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $label }}</div>
                    <div class="mt-3 text-3xl font-semibold tabular-nums text-zinc-950 dark:text-white">{{ number_format($value) }}</div>
                </div>
            @endforeach
        </div>

        <div class="grid gap-4 xl:grid-cols-2">
            @foreach ([__('Daily visitors') => $dailyVisitors, __('Page views over time') => $pageViews] as $title => $items)
                @php($max = $barMax($items))
                @php($tickStep = $max <= 4 ? 1 : (int) ceil($max / 4))
                @php($chartMax = $max <= 4 ? $max : $tickStep * 4)
                @php($ticks = collect(range($chartMax, 0, -$tickStep)))
                <section class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ $title }}</h2>
                    <div class="mt-5 grid grid-cols-[2.5rem_minmax(0,1fr)] gap-3">
                        <div class="flex h-40 flex-col justify-between text-right text-xs tabular-nums text-zinc-500 dark:text-zinc-400">
                            @foreach ($ticks as $tick)
                                <div>{{ $tick }}</div>
                            @endforeach
                        </div>

                        <div>
                            <div class="relative flex h-40 items-end gap-2 border-b border-l border-zinc-200 pl-2 dark:border-zinc-700">
                                <div class="pointer-events-none absolute inset-0 grid grid-rows-4">
                                    @foreach (range(1, 4) as $line)
                                        <div class="border-t border-zinc-100 dark:border-zinc-800"></div>
                                    @endforeach
                                </div>

                                @foreach ($items as $item)
                                    @php($height = max(0.35, ((float) $item['value'] / max(1, $chartMax)) * 8.5))
                                    <div class="relative z-10 flex min-w-0 flex-1 flex-col items-center justify-end">
                                        <div
                                            class="w-full rounded-t bg-emerald-500"
                                            style="height: {{ $height }}rem"
                                            title="{{ $item['label'] }}: {{ number_format($item['value']) }}"
                                        ></div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="mt-2 flex gap-2 pl-2">
                                @foreach ($items as $item)
                                    <div class="min-w-0 flex-1 text-center text-[11px] leading-tight text-zinc-500 dark:text-zinc-400">{{ $item['label'] }}</div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 flex justify-end text-xs text-zinc-500 dark:text-zinc-400">
                        @foreach ($items as $item)
                            @if ($item['value'] > 0)
                                <span>{{ __('Peak: :count', ['count' => number_format($items->max('value'))]) }}</span>
                                @break
                            @endif
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        <div class="grid gap-4 xl:grid-cols-2">
            @foreach ([__('Device breakdown') => $devices, __('Browser breakdown') => $browsers] as $title => $items)
                @php($max = $barMax($items))
                @php($total = max(1, collect($items)->sum('value')))
                <section class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ $title }}</h2>
                        @if ($items->isNotEmpty())
                            <div class="text-xs tabular-nums text-zinc-500 dark:text-zinc-400">{{ __('Total: :count', ['count' => number_format($items->sum('value'))]) }}</div>
                        @endif
                    </div>

                    <div class="mt-5 overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="text-left text-xs font-medium uppercase text-zinc-500 dark:text-zinc-400">
                                <tr>
                                    <th class="w-12 py-2 pr-3">{{ __('Rank') }}</th>
                                    <th class="py-2 pr-3">{{ __('Type') }}</th>
                                    <th class="w-24 py-2 pr-3 text-right">{{ __('Visitors') }}</th>
                                    <th class="w-24 py-2 pr-3 text-right">{{ __('Share') }}</th>
                                    <th class="w-40 py-2">{{ __('Trend') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                                @forelse ($items as $item)
                                    @php($width = max(4, ((float) $item['value'] / $max) * 100))
                                    @php($share = ((float) $item['value'] / $total) * 100)
                                    <tr>
                                        <td class="whitespace-nowrap py-3 pr-3 tabular-nums text-zinc-500 dark:text-zinc-400">{{ $loop->iteration }}</td>
                                        <td class="py-3 pr-3 font-medium text-zinc-800 dark:text-zinc-100">{{ $item['label'] }}</td>
                                        <td class="whitespace-nowrap py-3 pr-3 text-right tabular-nums text-zinc-700 dark:text-zinc-200">{{ number_format($item['value']) }}</td>
                                        <td class="whitespace-nowrap py-3 pr-3 text-right tabular-nums text-zinc-600 dark:text-zinc-300">{{ number_format($share, 1) }}%</td>
                                        <td class="py-3">
                                            <div class="h-3 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                                <div class="h-full rounded-full bg-sky-500" style="width: {{ $width }}%"></div>
                                            </div>
                                        </td>
                                    </tr>
                        @empty
                                    <tr>
                                        <td colspan="5" class="py-6 text-center text-zinc-500 dark:text-zinc-400">{{ __('No data captured yet.') }}</td>
                                    </tr>
                        @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @endforeach
        </div>

        <section class="rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Recent visitors') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
                    <thead class="bg-zinc-50 text-left text-xs font-medium uppercase text-zinc-500 dark:bg-zinc-950 dark:text-zinc-400">
                        <tr>
                            <th class="px-5 py-3">{{ __('IP') }}</th>
                            <th class="px-5 py-3">{{ __('Browser') }}</th>
                            <th class="px-5 py-3">{{ __('Platform') }}</th>
                            <th class="px-5 py-3">{{ __('Last seen') }}</th>
                            <th class="px-5 py-3">{{ __('Current page') }}</th>
                            <th class="px-5 py-3">{{ __('User') }}</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse ($recentVisitors as $visitor)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-4 text-zinc-700 dark:text-zinc-200">{{ $visitor->ip_address ?: __('Unknown') }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-zinc-700 dark:text-zinc-200">{{ $visitor->browser ?: __('Unknown') }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-zinc-700 dark:text-zinc-200">{{ $visitor->platform ?: __('Unknown') }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-zinc-600 dark:text-zinc-300">{{ $visitor->last_seen_at?->diffForHumans() }}</td>
                                <td class="max-w-xs truncate px-5 py-4 text-zinc-600 dark:text-zinc-300">{{ $visitor->pageVisits->first()?->url ?: __('Unknown') }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-zinc-700 dark:text-zinc-200">{{ $visitor->user?->name ?: __('Anonymous') }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <a href="{{ route('visitor-analytics.visitors.show', $visitor) }}" class="text-sm font-medium text-emerald-600 hover:text-emerald-700 dark:text-emerald-400 dark:hover:text-emerald-300" wire:navigate>{{ __('Journey') }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-8 text-center text-zinc-500 dark:text-zinc-400">{{ __('No visitors tracked yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="grid gap-4 xl:grid-cols-2">
            <section class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Live page activity') }}</h2>
                <div class="mt-5 space-y-4">
                    @forelse ($activityFeed as $visit)
                        <div>
                            <div class="truncate text-sm font-medium text-zinc-800 dark:text-zinc-100">{{ $visit->url }}</div>
                            <div class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $visit->visited_at?->diffForHumans() }}</div>
                        </div>
                    @empty
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('No page activity yet.') }}</p>
                    @endforelse
                </div>
            </section>

            <section class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Top referrers') }}</h2>
                <div class="mt-5 space-y-3">
                    @forelse ($referrers as $referrer)
                        <div class="flex flex-wrap items-start justify-between gap-4 text-sm">
                            <span class="break-all text-zinc-600 dark:text-zinc-300">{{ $referrer->referrer }}</span>
                            <strong class="tabular-nums text-zinc-950 dark:text-white">{{ number_format($referrer->visitors) }}</strong>
                        </div>
                    @empty
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('No referrers captured yet.') }}</p>
                    @endforelse
                </div>
            </section>
        </div>

        <section class="rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Most visited pages') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
                    <thead class="bg-zinc-50 text-left text-xs font-medium uppercase text-zinc-500 dark:bg-zinc-950 dark:text-zinc-400">
                        <tr>
                            <th class="px-5 py-3">{{ __('URL') }}</th>
                            <th class="px-5 py-3">{{ __('Visits') }}</th>
                            <th class="px-5 py-3">{{ __('Unique visitors') }}</th>
                            <th class="px-5 py-3">{{ __('Avg response') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse ($mostVisitedPages as $page)
                            <tr>
                                <td class="max-w-xl truncate px-5 py-4 text-zinc-700 dark:text-zinc-200">{{ $page->url }}</td>
                                <td class="whitespace-nowrap px-5 py-4 tabular-nums text-zinc-600 dark:text-zinc-300">{{ number_format($page->visits) }}</td>
                                <td class="whitespace-nowrap px-5 py-4 tabular-nums text-zinc-600 dark:text-zinc-300">{{ number_format($page->unique_visitors) }}</td>
                                <td class="whitespace-nowrap px-5 py-4 tabular-nums text-zinc-600 dark:text-zinc-300">{{ $page->average_response_time ? number_format($page->average_response_time).' ms' : __('n/a') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-zinc-500 dark:text-zinc-400">{{ __('No page visits tracked yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <form
            method="POST"
            action="{{ route('visitor-analytics.reset') }}"
            onsubmit="return confirm('{{ __('Are you sure you want to reset all visitor analytics data? A backup will be created first.') }}')"
            class="flex justify-end"
        >
            @csrf

            <button type="submit" class="inline-flex items-center justify-center rounded-md bg-red-600 px-3 py-2 text-sm font-medium text-white shadow-sm hover:bg-red-700">
                {{ __('Reset analytics') }}
            </button>
        </form>
    </div>
</x-layouts::app>
