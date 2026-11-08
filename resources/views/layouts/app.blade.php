<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="portal-main">
        <div class="portal-context">
            <span>Riebeeck Village HOA <span class="portal-context-divider">/</span> {{ $title ?? __('Community portal') }}</span>
            <a href="{{ route('contact') }}" wire:navigate>{{ __('Contact & support') }} <span aria-hidden="true">↗</span></a>
        </div>
        @unless (request()->routeIs('dashboard'))
            <x-section-banner :title="$title ?? null" />
        @endunless
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
