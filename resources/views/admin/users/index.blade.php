<x-layouts::app :title="__('Users')">
    @php($heading = __('Users'))
    @php($subheading = __('Create members and assign portal roles.'))
    @php($actionHref = route('admin.users.create'))
    @php($actionLabel = __('Add user'))
    @include('admin.partials.header')

    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-4 flex flex-col gap-3 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900 sm:flex-row sm:items-end">
        <label class="flex-1 text-sm font-medium">
            {{ __('Search users') }}
            <input
                name="search"
                type="search"
                value="{{ $search }}"
                placeholder="{{ __('Name, email, or role') }}"
                class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-950"
            >
        </label>

        <div class="flex gap-2">
            <button class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                {{ __('Search') }}
            </button>
            @if ($search !== '')
                <a href="{{ route('admin.users.index') }}" class="rounded-md px-4 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-800">
                    {{ __('Clear') }}
                </a>
            @endif
        </div>
    </form>

    <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">
                <tr>
                    <th class="p-3">{{ __('Name') }}</th>
                    <th class="p-3">{{ __('Email') }}</th>
                    <th class="p-3">{{ __('Roles') }}</th>
                    <th class="p-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse($users as $user)
                    <tr>
                        <td class="p-3 font-medium">{{ $user->name }}</td>
                        <td class="p-3">{{ $user->email }}</td>
                        <td class="p-3">{{ $user->roles->pluck('name')->join(', ') ?: '-' }}</td>
                        <td class="p-3 text-right">
                            <a class="text-blue-600" href="{{ route('admin.users.edit', $user) }}">{{ __('Edit') }}</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="p-6 text-center text-zinc-500">
                            {{ $search !== '' ? __('No users match your search.') : __('No users yet.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts::app>
