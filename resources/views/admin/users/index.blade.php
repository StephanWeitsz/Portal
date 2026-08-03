<x-layouts::app :title="__('Users')">
    @php($heading = __('Users'))
    @php($subheading = __('Create members and assign portal roles.'))
    @php($actionHref = route('admin.users.create'))
    @php($actionLabel = __('Add user'))
    @include('admin.partials.header')

    <div class="overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm"><thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300"><tr><th class="p-3">Name</th><th class="p-3">Email</th><th class="p-3">Roles</th><th class="p-3"></th></tr></thead><tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse($users as $user)<tr><td class="p-3 font-medium">{{ $user->name }}</td><td class="p-3">{{ $user->email }}</td><td class="p-3">{{ $user->roles->pluck('name')->join(', ') ?: '-' }}</td><td class="p-3 text-right"><a class="text-blue-600" href="{{ route('admin.users.edit', $user) }}">Edit</a></td></tr>@empty<tr><td colspan="4" class="p-6 text-center text-zinc-500">No users yet.</td></tr>@endforelse
        </tbody></table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts::app>
