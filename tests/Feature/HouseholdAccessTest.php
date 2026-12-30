<?php

use App\Models\HouseholdInvitation;
use App\Models\ResidentApplication;
use App\Models\User;
use App\Services\HouseholdAccess;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;
use Packages\Occupancy\Models\Occupancy;
use Packages\Ownerships\Models\Ownership;
use Packages\Properties\Models\Property;
use Spatie\Permission\Models\Role;

function verifyHouseholdUser($property, $type, $residence = null, $share = null)
{
    $user = User::factory()->create(['access_status' => 'pending']);
    $application = ResidentApplication::create(['user_id' => $user->id, 'property_id' => $property->id,
        'status' => 'pending', 'applicant_name' => $user->name, 'applicant_email' => $user->email,
        'relationship' => 'Primary', 'occupancy_type' => $type, 'owner_residence' => $residence, 'submitted_at' => now()]);
    test()->actingAs(test()->agent)->post(route('admin.resident-applications.approve', $application), ['ownership_percentage' => $share])
        ->assertSessionHasNoErrors()->assertRedirect();

    return $user->fresh();
}

beforeEach(function () {
    $this->travelTo(today()->setHour(10));
    Mail::fake();
    Role::findOrCreate('resident');
    $this->agent = User::factory()->create();
    $this->agent->assignRole(Role::findOrCreate('managing-agent'));
    $this->property = Property::create(['property_number' => 'A17', 'street' => 'Test Lane', 'status' => 'active']);
    $this->tenant = verifyHouseholdUser($this->property, 'tenant');
    $this->head = $this->tenant->occupancies()->firstOrFail();
    $this->owner = verifyHouseholdUser($this->property, 'owner', 'rented');
    $this->details = ['action' => 'save', 'name' => 'Test Member', 'relationship' => 'Sibling',
        'email' => 'member@example.test', 'start_date' => now()->toDateString(), 'invite' => 1];
    $this->end = ['effective_on' => today()->toDateString(), 'reason' => 'Moved out', 'confirm' => 'on', 'affected' => 1];
});

it('shows the designated owner a single test link that creates the invited account', function () {
    $other = Property::create(['property_number' => 'C22', 'street' => 'Example Lane', 'status' => 'active']);
    $owner = verifyHouseholdUser($other, 'owner', 'resident');
    $head = $owner->occupancies()->firstOrFail();
    config(['mail.default' => 'log', 'household.preview_sender' => $owner->email,
        'household.preview_recipient' => $this->details['email']]);
    $this->actingAs($owner)->post(route('household.change', $head), $this->details)
        ->assertRedirect(route('household.index'))->assertSessionHas('householdPreview');
    $page = $this->get(route('household.index'))->assertOk()->assertSee('Test invitation for');
    expect(preg_match('~/household/invite/([a-zA-Z0-9]{64})~', $page->getContent(), $matches))->toBe(1);
    $this->get(route('household.index'))->assertDontSee($matches[1]);
    auth()->logout();
    $url = route('household.accept', $matches[1]);
    $this->get($url)->assertOk();
    $this->post($url, ['password' => 'My-password1!', 'password_confirmation' => 'My-password1!'])
        ->assertSessionHasNoErrors()->assertRedirect(route('login'));
    expect(User::whereEmail($this->details['email'])->firstOrFail()->linkedPropertyIds()->all())->toBe([$other->id]);
    $this->get($url)->assertNotFound();
});

it('writes a normal invitation to the configured mail log without exposing its link to the sender', function () {
    $path = tempnam(sys_get_temp_dir(), 'portal-test-');
    try {
        config(['mail.default' => 'log', 'mail.mailers.log.channel' => 'invite_test',
            'logging.channels.invite_test' => ['driver' => 'single', 'path' => $path, 'level' => 'debug'],
            'household.preview_sender' => $this->tenant->email, 'household.preview_recipient' => 'other@example.test']);
        Mail::swap(new MailManager(app()));
        $this->actingAs($this->tenant)->post(route('household.change', $this->head), $this->details)
            ->assertSessionMissing('householdPreview')->assertSessionHas('status', fn ($message) => str_contains($message, 'log-only'));
        $log = file_get_contents($path);
        expect(str_contains($log, 'Your household invitation'))->toBeTrue();
        expect(preg_match('~/household/invite/([a-zA-Z0-9]{64})~', $log, $matches))->toBe(1);
        expect(HouseholdInvitation::pending()->where('token_hash', hash('sha256', $matches[1]))->exists())->toBeTrue();
        $this->get(route('household.index'))->assertDontSee($matches[1]);
    } finally {
        unlink($path);
    }
});

it('disables previews for other senders and delivery mailers', function () {
    config(['mail.default' => 'log', 'household.preview_sender' => $this->owner->email,
        'household.preview_recipient' => $this->details['email']]);
    expect(HouseholdAccess::previewAllowed($this->tenant, $this->details['email']))->toBeFalse();
    config(['mail.default' => 'smtp']);
    expect(HouseholdAccess::previewAllowed($this->owner, $this->details['email']))->toBeFalse();
});

it('separates owners from tenant managers and accepts an invitation only once', function () {
    $this->actingAs($this->owner)->get(route('household.index'))->assertOk()->assertSee('End Tenancy Record')->assertDontSee('Add resident');
    $this->post(route('household.change', $this->head), $this->details)->assertNotFound();
    $this->actingAs($this->tenant)->post(route('household.change', $this->head), $this->details)->assertSessionHasNoErrors();
    $this->get(route('household.index'))->assertOk()->assertSee('Test Member')->assertSee('Invited');
    $invite = HouseholdInvitation::pending()->firstOrFail();
    $invite->update(['token_hash' => hash('sha256', 'one-use')]);
    auth()->logout();
    $url = route('household.accept', 'one-use');
    $this->get($url)->assertOk();
    $this->post($url, ['password' => 'My-password1!', 'password_confirmation' => 'My-password1!'])->assertSessionHasNoErrors()->assertRedirect();
    $this->post($url)->assertNotFound();
    $member = User::whereEmail('member@example.test')->firstOrFail();
    $this->actingAs($member)->post(route('household.change', $this->head), $this->details)->assertNotFound();
    $this->post(route('household.end', $this->head), $this->end)->assertNotFound();
    $this->actingAs($this->tenant)->post(route('household.change', [$this->head, $invite->occupancy_id]), ['action' => 'remove', 'confirm' => 'on'])->assertRedirect();
    expect($member->fresh()->canAccessPortal())->toBeFalse();
    $this->actingAs($member)->get(route('dashboard'))->assertRedirect(route('login'));
});

it('ends the right tenancy on its effective date and preserves another property', function () {
    $other = Property::create(['property_number' => 'B20', 'street' => 'Test Lane', 'status' => 'active']);
    Ownership::create(['owner_id' => $this->tenant->id, 'property_id' => $other->id, 'start_date' => today()]);
    $this->actingAs($this->tenant)->post(route('household.change', $this->head), $this->details);
    $this->post(route('household.end', $this->head), $this->end)->assertNotFound();
    $this->actingAs($this->owner)->post(route('household.end', $this->head), $this->end)->assertSessionHasErrors('affected');
    $this->post(route('household.end', $this->head), ['affected' => 2, 'effective_on' => today()->addDay()->toDateString()] + $this->end)->assertSessionHasNoErrors();
    expect($this->head->fresh()->end_date)->toBeNull();
    $this->travel(2)->days();
    HouseholdAccess::processDue();
    HouseholdAccess::processDue();
    expect($this->tenant->fresh()->linkedPropertyIds()->all())->toBe([$other->id])
        ->and($this->tenant->fresh()->canAccessPortal())->toBeTrue()
        ->and(Occupancy::whereNull('end_date')->count())->toBe(0)
        ->and(HouseholdInvitation::first()->cancelled_at)->not->toBeNull();
    $this->assertDatabaseHas('tenancy_endings', ['requested_by' => $this->owner->id, 'reason' => 'Moved out']);
});

it('allows committee members and managing agents to end records', function ($role) {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate($role));
    $this->actingAs($user)->post(route('household.end', $this->head), $this->end)->assertSessionHasNoErrors()->assertRedirect();
    expect($this->tenant->fresh()->access_status)->toBe('ended');
})->with(['committee-member', 'managing-agent']);

it('supports co-owners and residents without logins and isolates properties', function () {
    $other = Property::create(['property_number' => 'B21', 'street' => 'Test Lane', 'status' => 'active']);
    $a = verifyHouseholdUser($other, 'owner', 'resident', 50);
    $b = verifyHouseholdUser($other, 'owner', 'resident', 50);
    $head = $a->occupancies()->firstOrFail();
    $this->actingAs($a)->post(route('household.end', $this->head), $this->end)->assertNotFound();
    $this->post(route('household.change', $head), ['invite' => 0, 'email' => null] + $this->details)->assertSessionHasNoErrors();
    $this->actingAs($b)->get(route('household.index'))->assertOk()->assertSee('Test Member')->assertSee('No account');
    expect(HouseholdInvitation::count())->toBe(0);
});

it('reviews registration and residency counts in admin', function () {
    $this->actingAs($this->agent)->get(route('admin.dashboard'))->assertOk()->assertSee('Non-resident owners');
    $this->get(route('admin.resident-applications.show', ResidentApplication::first()))->assertOk();
});

it('cancels, expires and resends invitations and links existing accounts', function () {
    $this->actingAs($this->tenant)->post(route('household.change', $this->head), $this->details)->assertSessionHasNoErrors();
    $first = HouseholdInvitation::pending()->firstOrFail();
    $url = route('household.change', [$this->head, $first->occupancy_id]);
    $this->post($url, ['action' => 'cancel'])->assertRedirect();
    expect($first->fresh()->cancelled_at)->not->toBeNull();
    $this->post($url, ['action' => 'invite'])->assertRedirect();
    $this->travel(73)->hours();
    expect(HouseholdInvitation::pending()->exists())->toBeFalse();
    $this->post($url, ['action' => 'invite'])->assertRedirect();
    $invite = HouseholdInvitation::pending()->firstOrFail();
    $invite->update(['token_hash' => hash('sha256', 'existing')]);
    $url = route('household.accept', 'existing');
    $this->post($url)->assertForbidden();
    $existing = User::factory()->create(['email' => $invite->email]);
    $this->actingAs($existing)->post($url)->assertRedirect(route('dashboard'));
    expect($existing->fresh()->linkedPropertyIds()->contains($this->property->id))->toBeTrue();
});
