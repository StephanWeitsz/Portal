<x-layouts::app :title="__('RBAC')">
    @php($heading = __('RBAC'))
    @php($subheading = __('Roles, permissions, and user assignment. User role assignment is managed from Users.'))
    @include('admin.partials.header')

    <div class="grid gap-4 md:grid-cols-2">
        @foreach($roles as $role)
            <div class="rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-start justify-between gap-3"><div><div class="font-semibold">{{ $role->name }}</div><div class="text-sm text-zinc-500">{{ $role->users_count }} users</div></div>@if($role->name !== 'super-admin')<a class="text-sm text-blue-600" href="{{ route('admin.roles.edit', $role) }}">Permissions</a>@endif</div>
                <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-300">{{ $role->name === 'super-admin' ? 'All permissions by policy.' : $role->permissions->pluck('name')->take(8)->join(', ') }}</p>
            </div>
        @endforeach
    </div>
</x-layouts::app>
