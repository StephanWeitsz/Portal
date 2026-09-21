<x-layouts::app :title="__('Visitor journey')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a href="{{ route('visitor-analytics.dashboard') }}" class="text-sm font-medium text-emerald-600 hover:text-emerald-700 dark:text-emerald-400 dark:hover:text-emerald-300" wire:navigate>
                    {{ __('Back to analytics') }}
                </a>
                <h1 class="mt-2 text-2xl font-semibold text-zinc-950 dark:text-white">{{ __('Visitor journey') }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">
                    {{ $visitorSession->user?->name ?: __('Anonymous visitor') }}
                    @if ($visitorSession->last_seen_at)
                        <span class="mx-1">&middot;</span>{{ __('Last seen :time', ['time' => $visitorSession->last_seen_at->diffForHumans()]) }}
                    @endif
                </p>
            </div>

            <a href="{{ route('visitor-analytics.visitors.show', $visitorSession) }}" class="inline-flex items-center justify-center rounded-md border border-zinc-200 bg-white px-3 py-2 text-sm font-medium text-zinc-800 shadow-sm hover:border-zinc-300 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:border-zinc-600" wire:navigate>
                {{ __('Refresh') }}
            </a>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                __('IP') => $visitorSession->ip_address ?: __('Unknown'),
                __('Browser') => $visitorSession->browser ?: __('Unknown'),
                __('Platform') => $visitorSession->platform ?: __('Unknown'),
                __('Device') => $visitorSession->device_type ? ucfirst($visitorSession->device_type) : __('Unknown'),
            ] as $label => $value)
                <div class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $label }}</div>
                    <div class="mt-3 truncate text-lg font-semibold text-zinc-950 dark:text-white">{{ $value }}</div>
                </div>
            @endforeach
        </div>

        <section class="rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Journey') }}</h2>
            </div>
            <div class="p-5">
                <div class="space-y-5">
                    @forelse ($journey as $visit)
                        <div class="grid gap-3 border-l-2 border-emerald-500 pl-4 sm:grid-cols-[minmax(0,1fr)_10rem]">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $visit->page_title ?: $visit->route_name ?: $visit->url }}</div>
                                <div class="mt-1 break-all text-sm text-zinc-500 dark:text-zinc-400">{{ $visit->url }}</div>
                            </div>
                            <div class="text-sm text-zinc-500 dark:text-zinc-400 sm:text-right">
                                <div>{{ $visit->visited_at?->format('Y-m-d H:i') }}</div>
                                <div>{{ $visit->response_time ? $visit->response_time.' ms' : '' }}</div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('No page visits tracked for this visitor yet.') }}</p>
                    @endforelse
                </div>
            </div>
        </section>
    </div>
</x-layouts::app>
