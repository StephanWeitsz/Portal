<x-layouts::app :title="$user->exists ? __('Edit user') : __('Add user')">
    @php($heading = $user->exists ? __('Edit user') : __('Add user'))
    @php($subheading = __('Admin-created users replace public self-registration.'))
    @include('admin.partials.header')

    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="max-w-2xl space-y-4">
        @csrf @if($user->exists) @method('PUT') @endif
        <label class="block text-sm font-medium">Name<input name="name" value="{{ old('name', $user->name) }}" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900" required></label>
        <label class="block text-sm font-medium">Email<input name="email" type="email" value="{{ old('email', $user->email) }}" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900" required></label>
        <label class="block text-sm font-medium">Password<input name="password" type="password" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900" @if(! $user->exists) required @endif></label>
        <label class="block text-sm font-medium">Confirm password<input name="password_confirmation" type="password" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900" @if(! $user->exists) required @endif></label>
        <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700"><div class="mb-3 font-medium">Roles</div><div class="grid gap-2 md:grid-cols-2">@foreach($roles as $role)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="roles[]" value="{{ $role->name }}" @checked($user->hasRole($role->name))> {{ $role->name }}</label>@endforeach</div></div>
        @include('admin.partials.errors')
        <button class="rounded-md bg-zinc-900 px-4 py-2 text-white dark:bg-white dark:text-zinc-900">Save user</button>
    </form>
</x-layouts::app>
