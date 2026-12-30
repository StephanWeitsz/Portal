<?php

use App\Mail\ResidentApplicationReviewed;
use App\Models\ResidentApplication;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Features;
use Packages\Occupancy\Models\Occupancy;
use Packages\Properties\Models\Property;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk()
        ->assertSeeInOrder(['Select occupancy type', 'value="owner"', 'value="tenant"'], false)
        ->assertDontSee('>Resident</option>', false)
        ->assertSee('Do you currently live at this property?')
        ->assertSee('href="'.route('contact').'#contact-form"', false)
        ->assertDontSee('name="relationship"', false);

    $this->get(route('contact'))->assertOk()
        ->assertSee('<form id="contact-form"', false);
});


test('registration page does not list all properties before search', function () {
    Property::create([
        'property_number' => 'VRP-777',
        'street' => 'Hidden Street',
        'status' => 'active',
    ]);

    $response = $this->get(route('register'));

    $response->assertOk()
        ->assertDontSee('VRP-777')
        ->assertDontSee('Hidden Street');
});

test('registration property search returns limited matches after enough input', function () {
    Property::create([
        'property_number' => 'VRP-888',
        'street' => 'Search Lane',
        'status' => 'active',
    ]);
    Property::create([
        'property_number' => '8',
        'street' => 'Crake Street',
        'status' => 'active',
    ]);

    $this->getJson(route('register.properties.search', ['q' => 'VR']))
        ->assertOk()
        ->assertJson(['data' => []]);

    $this->getJson(route('register.properties.search', ['q' => 'VRP-888']))
        ->assertOk()
        ->assertJsonPath('data.0.label', 'VRP-888 Search Lane');

    $this->getJson(route('register.properties.search', ['q' => '8 Crake']))
        ->assertOk()
        ->assertJsonPath('data.0.label', '8 Crake Street');
});

test('registration property search ignores case even when LIKE is case sensitive', function () {
    Property::create([
        'property_number' => '8',
        'street' => 'Crake Street',
        'status' => 'active',
    ]);

    $sqlite = DB::getDriverName() === 'sqlite';
    if ($sqlite) {
        DB::statement('PRAGMA case_sensitive_like = ON');
    }

    try {
        foreach (['8 crake', '8 Cra', '8 CRAKE', '8 cRaKe'] as $search) {
            $this->getJson(route('register.properties.search', ['q' => $search]))
                ->assertOk()
                ->assertJsonPath('data.0.label', '8 Crake Street');
        }
    } finally {
        if ($sqlite) {
            DB::statement('PRAGMA case_sensitive_like = OFF');
        }
    }
});

test('registration requires an owner or tenant selection', function ($type) {
    $this->post(route('register.store'), ['occupancy_type' => $type])
        ->assertSessionHasErrors('occupancy_type');
})->with(['resident', '']);

test('new users submit a registration for verification', function (string $type) {
    Storage::fake('public');

    $property = Property::create([
        'property_number' => 'VRP-101',
        'street' => 'Valley Road',
        'status' => 'active',
    ]);

    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'property_id' => $property->id,
        'phone' => '0820000000',
        'owner_residence' => 'resident',
        'relationship' => 'Primary resident',
        'occupancy_type' => $type,
        'proof_document' => UploadedFile::fake()->create('rates.pdf', 100, 'application/pdf'),
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('login', absolute: false));

    $this->assertGuest();
    $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'access_status' => 'pending']);
    $this->assertDatabaseHas('resident_applications', [
        'applicant_email' => 'test@example.com',
        'property_id' => $property->id,
        'status' => 'pending',
        'occupancy_type' => $type,
    ]);
})->with(['owner', 'tenant']);

test('pending residents cannot log in before verification', function () {
    User::factory()->create([
        'email' => 'pending@example.com',
        'password' => 'password',
        'access_status' => 'pending',
    ]);

    $response = $this->post(route('login.store'), [
        'email' => 'pending@example.com',
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors(['email' => 'Your registration is awaiting verification.']);
    $this->assertGuest();
});

test('admin can approve resident applications and activate portal access', function () {
    Mail::fake();

    Role::findOrCreate('managing-agent');
    Role::findOrCreate('resident');

    $admin = User::factory()->create(['access_status' => 'approved']);
    $admin->assignRole('managing-agent');

    $user = User::factory()->create([
        'name' => 'Jane Resident',
        'email' => 'jane@example.com',
        'access_status' => 'pending',
    ]);
    $property = Property::create([
        'property_number' => 'VRP-102',
        'street' => 'Valley Road',
        'status' => 'active',
    ]);
    $application = ResidentApplication::create([
        'user_id' => $user->id,
        'property_id' => $property->id,
        'status' => 'pending',
        'applicant_name' => $user->name,
        'applicant_email' => $user->email,
        'owner_residence' => 'resident',
        'relationship' => 'Primary resident',
        'occupancy_type' => 'owner',
        'submitted_at' => now(),
    ]);

    $response = $this->actingAs($admin)->post(route('admin.resident-applications.approve', $application), [
        'review_notes' => 'Proof accepted.',
    ]);

    $response->assertRedirect(route('admin.resident-applications.show', $application));

    expect($user->fresh()->access_status)->toBe('approved')
        ->and($user->fresh()->hasRole('resident'))->toBeTrue()
        ->and(Occupancy::query()->where('resident_id', $user->id)->where('property_id', $property->id)->exists())->toBeTrue();

    expect($application->fresh()->statusLabel())->toBe('Verified');
    Mail::assertSent(ResidentApplicationReviewed::class, fn ($mail) => $mail->envelope()->subject === 'Resident portal registration verified');
});
