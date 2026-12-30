<x-layouts::app :title="__('Residents')">
    <main class="mx-auto max-w-5xl space-y-6">
        <h1 class="text-2xl font-semibold">Residents</h1>
        @if($previewUrl)
            <section class="space-y-2 rounded-lg border border-amber-400 p-4" role="status">
                <h2 class="font-semibold">Test invitation for {{ config('household.preview_recipient') }}</h2>
                <p>No email was sent. Copy this private link into a private browser window where you are signed out of the portal.</p>
                <input aria-label="Test invitation link" class="w-full rounded-md dark:bg-zinc-900" type="text" readonly value="{{ $previewUrl }}" onclick="this.select()">
                <p class="text-sm">This link is shown once and expires in 72 hours. Resending replaces the previous link.</p>
            </section>
        @endif
        @if(session('status'))<p role="status" class="rounded-lg bg-blue-50 p-3 text-blue-950">{{ session('status') }}</p>@endif
        @foreach($errors->all() as $error)<p role="alert" class="text-red-600">{{ $error }}</p>@endforeach
        @foreach($managers as $head)
            <section class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <h2 class="text-lg font-semibold">My household &middot; {{ $head->property->property_number }} {{ $head->property->street }}</h2>
                <p class="mt-1 text-sm">{{ $head->household_role === 'primary_tenant' ? 'Primary tenant' : 'Resident owner' }} &middot; {{ auth()->user()->name }}</p>
                <details class="my-4 rounded-lg bg-blue-50 p-4 dark:bg-zinc-900" @if(old('form_id') === 'new-'.$head->id) open @endif>
                    <summary class="cursor-pointer font-semibold">Add resident</summary>
                    <p class="mt-2 text-sm">You can record a household member without creating an account. Select the invitation option only if they need portal access.</p>
                    @include('household.form', ['member' => null, 'formId' => 'new-'.$head->id])
                </details>
                @forelse($members[$head->id] as $member)
                    @php($invited = $pending->contains($member->id))
                    <article class="space-y-3 border-t py-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div><strong>{{ $member->occupant->name }}</strong> &middot; {{ $member->occupant->relationship }}</div>
                            <span class="rounded-full bg-zinc-100 px-3 py-1 text-sm dark:bg-zinc-800">{{ $member->resident_id ? 'Active' : ($invited ? 'Invited' : 'No account') }}</span>
                        </div>
                        <details @if(old('form_id') === 'edit-'.$member->id) open @endif>
                            <summary class="cursor-pointer text-blue-600">Edit details</summary>
                            @include('household.form', ['formId' => 'edit-'.$member->id])
                        </details>
                        @unless($member->resident_id || ! $member->occupant->email)
                            <form method="POST" action="{{ route('household.change', [$head->id, $member->id]) }}" class="flex flex-wrap gap-3">
                                @csrf
                                <flux:button size="sm" type="submit" name="action" value="invite">{{ $invited ? 'Resend invitation' : 'Invite' }}</flux:button>
                                @if($invited)<flux:button size="sm" type="submit" name="action" value="cancel">Cancel invitation</flux:button>@endif
                            </form>
                        @endunless
                        <details>
                            <summary class="cursor-pointer text-red-600">Remove resident</summary>
                            <form method="POST" action="{{ route('household.change', [$head->id, $member->id]) }}" class="mt-3 space-y-3">
                                @csrf
                                <input type="hidden" name="action" value="remove">
                                <label class="block"><input required type="checkbox" name="confirm"> End this resident's household access today and cancel any invitation.</label>
                                <flux:button variant="danger" type="submit">Confirm removal</flux:button>
                            </form>
                        </details>
                    </article>
                @empty
                    <p>No additional residents recorded.</p>
                @endforelse
            </section>
        @endforeach
        @if($tenancies->total())
            <h2 class="text-xl font-semibold">Tenancy records</h2>
            @foreach($tenancies as $tenant)
                @php($affected = 1 + ($counts[$tenant->id] ?? 0))
                <section class="space-y-3 rounded-xl border p-5">
                    <h3 class="font-semibold">{{ $tenant->property->property_number }} {{ $tenant->property->street }}</h3>
                    <p>Primary tenant &middot; {{ $tenant->resident?->name }} &middot; {{ $affected }} {{ Str::plural('resident', $affected) }} affected including the primary tenant</p>
                    @if(isset($endings[$tenant->id]))
                        <p>Scheduled to end on {{ $endings[$tenant->id] }}</p>
                    @else
                        <details>
                            <summary class="cursor-pointer font-medium text-red-600">End Tenancy Record</summary>
                            <form method="POST" class="mt-4 space-y-4" action="{{ route('household.end', $tenant->id) }}">
                                @csrf
                                <p>This records a move-out in the portal. It does not terminate the lease. The primary tenant, registered owners and managing agent will be notified.</p>
                                <input type="hidden" name="affected" value="{{ $affected }}">
                                <flux:input label="Effective date (South Africa)" type="date" name="effective_on" :min="today('Africa/Johannesburg')->toDateString()" required />
                                <flux:textarea label="Reason" name="reason" required maxlength="2000" />
                                <label class="block"><input type="checkbox" required name="confirm"> I confirm that access through this tenancy will end for the whole household on this date, including pending invitations.</label>
                                <flux:button type="submit" variant="danger">Confirm end of tenancy record</flux:button>
                            </form>
                        </details>
                    @endif
                </section>
            @endforeach
            {{ $tenancies->links() }}
        @elseif($managers->isEmpty())
            <p>Only verified resident owners and primary tenants can manage household members. Contact the managing agent if you need to update your registration.</p>
        @endif
    </main>
</x-layouts::app>
