<x-layouts::app :title="$user->exists ? __('Edit user') : __('Add user')">
    @php($heading = $user->exists ? __('Edit user') : __('Add user'))
    @php($subheading = __('Users should normally register themselves. Create an account here only as an exception.'))
    @include('admin.partials.header')

    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="max-w-2xl space-y-4">
        @csrf @if($user->exists) @method('PUT') @endif
        <label class="block text-sm font-medium">Name<input name="name" value="{{ old('name', $user->name) }}" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900" required></label>
        <label class="block text-sm font-medium">Email<input name="email" type="email" value="{{ old('email', $user->email) }}" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900" required></label>
        @if (! $user->exists)
            <p class="text-sm text-zinc-600 dark:text-zinc-400">The user will receive a welcome email with a link to set their own password when you save.</p>
        @else
            <p class="text-sm text-zinc-600 dark:text-zinc-400">Password changes are handled separately through account security settings or the password reset process.</p>
        @endif
        <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700"><div class="mb-3 font-medium">Roles</div><div class="grid gap-2 md:grid-cols-2">@foreach($roles as $role)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="roles[]" value="{{ $role->name }}" @checked($user->hasRole($role->name))> {{ $role->name }}</label>@endforeach</div></div>
        @include('admin.partials.errors')
        <button class="rounded-md bg-zinc-900 px-4 py-2 text-white dark:bg-white dark:text-zinc-900">Save user</button>
    </form>
    @if ($user->exists)
        <form method="POST" action="{{ route('admin.users.password-reset', $user) }}" class="mt-6 max-w-2xl space-y-3 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
            @csrf
            <h2 class="font-medium">Password reset</h2>
            <p class="text-sm text-zinc-600 dark:text-zinc-400">Email a link to {{ $user->email }} so the user can set their own password. Their current password stays the same until they complete the reset. Save any email changes before sending.</p>
            <button type="submit" class="rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium dark:border-zinc-700">Send password reset link</button>
        </form>
    @endif
</x-layouts::app>
