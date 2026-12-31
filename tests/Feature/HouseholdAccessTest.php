<?php

use App\Models\HouseholdInvitation;
use App\Models\ResidentApplication;
use App\Models\User;
use App\Services\HouseholdAccess;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Laravel\Telescope\Telescope;
use Laravel\Telescope\TelescopeServiceProvider;
use Laravel\Telescope\Watchers\MailWatcher;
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

it('captures a usable invitation in Telescope only for the designated super admin', function () {
    $property = Property::create(['property_number' => 'C22', 'street' => 'Example Lane', 'status' => 'active']);
    $owner = verifyHouseholdUser($property, 'owner', 'resident');
    $head = $owner->occupancies()->firstOrFail();
    $admin = User::factory()->create(['access_status' => 'approved']);
    $admin->assignRole(Role::findOrCreate('super-admin'));
    $other = User::factory()->create(['access_status' => 'approved']);
    $other->assignRole('super-admin');

    config(['mail.default' => 'array', 'telescope.admin_email' => $admin->email]);
    Mail::swap(new MailManager(app()));
    if (! config('telescope.enabled')) {
        $this->get('/telescope/mail')->assertNotFound();
        config(['telescope.enabled' => true]);
        app()->register(TelescopeServiceProvider::class, true);
    }
    expect(config('telescope.watchers'))->toBe([MailWatcher::class => true]);
    try {
        $this->actingAs($owner)->post(route('household.change', $head), $this->details)
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'test mode'));
        $member = HouseholdInvitation::pending()->firstOrFail()->occupancy_id;
        $this->post(route('household.change', [$head, $member]), ['action' => 'invite'])->assertSessionHasNoErrors();
        $entries = DB::table('telescope_entries')->orderByDesc('sequence')->get();
        expect($entries)->toHaveCount(2)->and($entries->first()->type)->toBe('mail');
        $preview = '/telescope/telescope-api/mail/'.$entries->first()->uuid.'/preview';
        $this->get($preview)->assertForbidden();
        $this->actingAs($other)->get('/telescope/mail')->assertForbidden();
        $this->actingAs($this->agent)->postJson('/telescope/telescope-api/mail')->assertForbidden();
        $this->actingAs($admin)->get('/telescope/mail')->assertOk();
        $this->postJson('/telescope/telescope-api/mail')->assertOk()->assertJsonPath('status', 'enabled')
            ->assertJsonPath('entries.0.content.subject', 'Your household invitation');
        $body = $this->get($preview)->assertOk()->getContent();
        expect(preg_match('~/household/invite/([a-zA-Z0-9]{64})~', $body, $matches))->toBe(1);
        $this->actingAs($owner)->get(route('household.index'))->assertDontSee($matches[1]);
        auth()->logout();
        $this->get($preview)->assertRedirect(route('login'));
        $this->post(route('household.accept', $matches[1]), [
            'password' => 'My-password1!', 'password_confirmation' => 'My-password1!',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));
        expect(User::whereEmail($this->details['email'])->firstOrFail()->linkedPropertyIds()->all())->toBe([$property->id]);
        $this->travel(25)->hours();
        $this->artisan('telescope:prune --hours=24')->assertSuccessful();
        $this->assertDatabaseCount('telescope_entries', 0);
    } finally {
        Telescope::stopRecording();
    }
});

it('writes a normal invitation to the configured mail log without exposing its link to the sender', function () {
    $path = tempnam(sys_get_temp_dir(), 'portal-test-');
    try {
        config(['mail.default' => 'log', 'mail.mailers.log.channel' => 'invite_test',
            'logging.channels.invite_test' => ['driver' => 'single', 'path' => $path, 'level' => 'debug']]);
        Mail::swap(new MailManager(app()));
        $this->actingAs($this->tenant)->post(route('household.change', $this->head), $this->details)
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'log-only'));
        $log = file_get_contents($path);
        expect(str_contains($log, 'Your household invitation'))->toBeTrue();
        expect(preg_match('~/household/invite/([a-zA-Z0-9]{64})~', $log, $matches))->toBe(1);
        expect(HouseholdInvitation::pending()->where('token_hash', hash('sha256', $matches[1]))->exists())->toBeTrue();
        $this->get(route('household.index'))->assertDontSee($matches[1]);
    } finally {
        unlink($path);
    }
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
