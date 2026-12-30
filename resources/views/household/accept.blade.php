<x-layouts::auth :title="__('Household invitation')">
    <h1 class="text-xl font-semibold">Join your household</h1>
    <p class="my-4 text-sm">Accept this invitation for {{ $invite->email }} to access the Riebeeck Village portal.</p>
    <form method="POST" class="space-y-4">
        @csrf
        @foreach($errors->all() as $error)<p role="alert" class="text-red-600">{{ $error }}</p>@endforeach
        @guest
            <flux:input name="password" type="password" :label="$account ? 'Your current password' : 'Create a password'" required />
            @unless($account)
                <flux:input name="password_confirmation" type="password" label="Confirm password" required />
            @endunless
        @endguest
        <flux:button type="submit" variant="primary">Accept invitation</flux:button>
    </form>
</x-layouts::auth>
