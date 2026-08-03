<x-layouts::app :title="__('Edit role')">
    @php($heading = __('Edit role permissions'))
    @php($subheading = $role->name)
    @include('admin.partials.header')

    <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="space-y-6">
        @csrf @method('PUT')
        @foreach($permissions as $module => $items)
            <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700"><div class="mb-3 font-medium">{{ ucfirst($module) }}</div><div class="grid gap-2 md:grid-cols-3 xl:grid-cols-4">@foreach($items as $permission)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked($role->hasPermissionTo($permission->name))> {{ $permission->name }}</label>@endforeach</div></div>
        @endforeach
        @include('admin.partials.errors')
        <button class="rounded-md bg-zinc-900 px-4 py-2 text-white dark:bg-white dark:text-zinc-900">Save permissions</button>
    </form>
</x-layouts::app>
