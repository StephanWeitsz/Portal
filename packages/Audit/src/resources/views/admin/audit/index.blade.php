<x-layouts::app :title="__('Audit log')">
    @php($heading = __('Audit log'))
    @php($subheading = __('Central history for financial changes, approvals, moderation, roles, ownership, and rules.'))
    @include('admin.partials.header')

    <form method="GET" class="mb-4 grid gap-3 rounded-lg border border-zinc-200 p-4 text-sm dark:border-zinc-700 md:grid-cols-6">
        <label class="block md:col-span-2">Search
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900" placeholder="Description, properties, changes">
        </label>
        <label class="block">Log
            <select name="log_name" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900">
                <option value="">All</option>
                @foreach($logNames as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['log_name'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="block">Event
            <select name="event" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900">
                <option value="">All</option>
                @foreach($events as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['event'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="block">From
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900">
        </label>
        <label class="block">To
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900">
        </label>
        <div class="flex items-end gap-2 md:col-span-6">
            <button class="rounded-md bg-zinc-900 px-4 py-2 font-medium text-white dark:bg-white dark:text-zinc-950">Filter</button>
            <a href="{{ route('admin.audit.index') }}" class="rounded-md px-4 py-2 text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-800">Reset</a>
        </div>
    </form>

    <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">
                <tr><th class="p-3">When</th><th class="p-3">Log</th><th class="p-3">Activity</th><th class="p-3">Subject</th><th class="p-3">Causer</th><th class="p-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse($activities as $activity)
                    <tr>
                        <td class="p-3 whitespace-nowrap">{{ $activity->created_at?->format('Y-m-d H:i') }}</td>
                        <td class="p-3"><span class="rounded-full bg-zinc-100 px-2 py-1 text-xs dark:bg-zinc-800">{{ $logNames[$activity->log_name] ?? str($activity->log_name)->headline() }}</span></td>
                        <td class="p-3">
                            <div class="font-medium">{{ str($activity->description)->headline() }}</div>
                            <div class="text-xs text-zinc-500">{{ $activity->event ? ucfirst($activity->event) : 'Business event' }}</div>
                        </td>
                        <td class="p-3">{{ $audit->subjectLabel($activity) }}</td>
                        <td class="p-3">{{ $audit->causerLabel($activity) }}</td>
                        <td class="p-3 text-right"><a class="text-blue-600" href="{{ route('admin.audit.show', $activity) }}">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-zinc-500">No audit entries match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $activities->links() }}</div>
</x-layouts::app>
