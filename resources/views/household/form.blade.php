<form class="mt-4 grid gap-4 sm:grid-cols-2" method="POST" action="{{ route('household.change', [$head->id, $member?->id]) }}">
    @csrf
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="form_id" value="{{ $formId }}">
    @php($values = old('form_id') === $formId ? session()->getOldInput() : [])
    <flux:input label="Full name" name="name" :value="$values['name'] ?? $member?->occupant?->name" required />
    <flux:input label="Relationship" name="relationship" placeholder="Spouse, child, parent or other" :value="$values['relationship'] ?? $member?->occupant?->relationship" required />
    <flux:input label="Phone" name="phone" :value="$values['phone'] ?? $member?->occupant?->phone" />
    <flux:input label="Email" name="email" type="email" :readonly="(bool) $member?->resident_id" :value="$values['email'] ?? $member?->occupant?->email" />
    <flux:input label="Move-in date" name="start_date" type="date" :max="today()->toDateString()" :value="$values['start_date'] ?? ($member?->start_date ?? today())->toDateString()" required />
    <flux:input label="Notes" name="notes" :value="$values['notes'] ?? $member?->occupant?->notes" />
    @unless($member?->resident_id)
        <label class="sm:col-span-2"><input type="checkbox" name="invite" value="1" @checked(isset($values['invite']))> Send a portal invitation by email (valid for 72 hours)</label>
    @endunless
    <div><flux:button type="submit" variant="primary">Save resident</flux:button></div>
</form>
