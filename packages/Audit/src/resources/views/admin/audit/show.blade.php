<x-layouts::app :title="__('Audit entry')">
    @php($heading = __('Audit entry'))
    @php($subheading = $activity->created_at?->format('Y-m-d H:i:s'))
    @php($actionHref = route('admin.audit.index'))
    @php($actionLabel = __('Back to audit log'))
    @include('admin.partials.header')

    <div class="grid gap-4 lg:grid-cols-3">
        <section class="space-y-4 lg:col-span-2">
            <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                <dl class="grid gap-3 text-sm md:grid-cols-2">
                    <div><dt class="font-medium text-zinc-600 dark:text-zinc-300">Description</dt><dd>{{ str($activity->description)->headline() }}</dd></div>
                    <div><dt class="font-medium text-zinc-600 dark:text-zinc-300">Log</dt><dd>{{ $activity->log_name ?: '-' }}</dd></div>
                    <div><dt class="font-medium text-zinc-600 dark:text-zinc-300">Event</dt><dd>{{ $activity->event ?: 'Business event' }}</dd></div>
                    <div><dt class="font-medium text-zinc-600 dark:text-zinc-300">Causer</dt><dd>{{ $audit->causerLabel($activity) }}</dd></div>
                    <div><dt class="font-medium text-zinc-600 dark:text-zinc-300">Subject</dt><dd>{{ $audit->subjectLabel($activity) }}</dd></div>
                    <div><dt class="font-medium text-zinc-600 dark:text-zinc-300">Subject key</dt><dd>{{ class_basename((string) $activity->subject_type) }} #{{ $activity->subject_id ?: '-' }}</dd></div>
                </dl>
            </div>

            <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                <h2 class="mb-3 text-sm font-semibold">Changed attributes</h2>
                @php($changes = ($activity->attribute_changes ?? collect())->toArray())
                @if(filled($changes))
                    <pre class="overflow-auto rounded-md bg-zinc-950 p-4 text-xs text-zinc-100">{{ json_encode($changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                @else
                    <p class="text-sm text-zinc-500">No model diff was recorded for this entry.</p>
                @endif
            </div>

            <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                <h2 class="mb-3 text-sm font-semibold">Properties</h2>
                @php($properties = ($activity->properties ?? collect())->toArray())
                @if(filled($properties))
                    <pre class="overflow-auto rounded-md bg-zinc-950 p-4 text-xs text-zinc-100">{{ json_encode($properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                @else
                    <p class="text-sm text-zinc-500">No extra properties were recorded.</p>
                @endif
            </div>
        </section>

        <aside class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
            <h2 class="mb-3 text-sm font-semibold">Subject history</h2>
            <div class="space-y-3 text-sm">
                @forelse($history as $entry)
                    <a href="{{ route('admin.audit.show', $entry) }}" class="block rounded-md p-2 hover:bg-zinc-100 dark:hover:bg-zinc-800">
                        <span class="block font-medium">{{ str($entry->description)->headline() }}</span>
                        <span class="block text-xs text-zinc-500">{{ $entry->created_at?->format('Y-m-d H:i') }} by {{ $audit->causerLabel($entry) }}</span>
                    </a>
                @empty
                    <p class="text-zinc-500">No related history.</p>
                @endforelse
            </div>
        </aside>
    </div>
</x-layouts::app>
