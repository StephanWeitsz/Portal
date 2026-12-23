<x-layouts::app :title="__('Resident applications')">
    @php($heading = __('Resident applications'))
    @php($subheading = __('Review resident access requests before portal access is granted.'))
    @include('admin.partials.header')

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach(['pending' => __('Pending'), 'approved' => __('Approved'), 'rejected' => __('Rejected'), 'all' => __('All')] as $value => $label)
            <a href="{{ route('admin.resident-applications.index', $value === 'all' ? [] : ['status' => $value]) }}" class="rounded-md px-3 py-2 text-sm font-medium {{ $status === $value || ($value === 'all' && ! in_array($status, ['pending', 'approved', 'rejected'], true)) ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-800' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">
                <tr>
                    <th class="p-3">{{ __('Applicant') }}</th>
                    <th class="p-3">{{ __('Property') }}</th>
                    <th class="p-3">{{ __('Status') }}</th>
                    <th class="p-3">{{ __('Submitted') }}</th>
                    <th class="p-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse($applications as $application)
                    <tr>
                        <td class="p-3">
                            <div class="font-medium">{{ $application->applicant_name }}</div>
                            <div class="text-xs text-zinc-500">{{ $application->applicant_email }}</div>
                        </td>
                        <td class="p-3">{{ $application->property?->property_number }} {{ $application->property?->street }}</td>
                        <td class="p-3">{{ str($application->status)->headline() }}</td>
                        <td class="p-3">{{ $application->submitted_at?->format('Y-m-d H:i') ?? '-' }}</td>
                        <td class="p-3 text-right">
                            <a class="text-blue-600" href="{{ route('admin.resident-applications.show', $application) }}">{{ __('Review') }}</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-6 text-center text-zinc-500">{{ __('No resident applications found.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $applications->links() }}</div>
</x-layouts::app>
