<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <flux:heading size="xl">{{ $heading }}</flux:heading>
        @isset($subheading)<flux:text>{{ $subheading }}</flux:text>@endisset
    </div>
    @isset($actionHref)
        <a href="{{ $actionHref }}" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">{{ $actionLabel }}</a>
    @endisset
</div>

@include('admin.partials.nav')

@if (session('status'))
    <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-100">{{ session('status') }}</div>
@endif
