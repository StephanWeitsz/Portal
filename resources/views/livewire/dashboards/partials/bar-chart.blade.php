@php
    $max = max(1, collect($items)->max('value') ?: 0);
@endphp

<div class="space-y-3">
    @foreach ($items as $item)
        @php($width = max(4, ((float) $item['value'] / $max) * 100))
        <div class="grid grid-cols-[3rem_minmax(0,1fr)_4.5rem] sm:grid-cols-[4rem_minmax(0,1fr)_6rem] items-center gap-3 text-sm">
            <div class="font-medium text-zinc-600 dark:text-zinc-300">{{ $item['label'] }}</div>
            <div class="h-3 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                <div class="h-full rounded-full bg-emerald-500" style="width: {{ $width }}%"></div>
            </div>
            <div class="text-right tabular-nums text-zinc-600 dark:text-zinc-300">
                {{ is_float($item['value']) ? 'R '.number_format($item['value'], 0, '.', ' ') : number_format((float) $item['value'], 0, '.', ' ') }}
            </div>
        </div>
    @endforeach
</div>
