<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
    @foreach ($cards as $card)
        <section class="portal-stat rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $card['label'] }}</div>
            <div class="mt-3 text-3xl font-semibold tracking-tight tabular-nums text-zinc-950 dark:text-white">{{ $card['value'] }}</div>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">{{ $card['description'] }}</p>
        </section>
    @endforeach
</div>
