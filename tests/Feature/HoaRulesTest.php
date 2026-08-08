<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Packages\Rules\Livewire\Pages\ManageHoaRules;
use Packages\Rules\Models\HoaRule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

it('creates searchable draft rules with version history and audit logging', function (): void {
    $user = rulesUser(['rules.view', 'rules.create', 'rules.update']);

    Livewire::actingAs($user)
        ->test(ManageHoaRules::class)
        ->call('create')
        ->set('category', 'Conduct')
        ->set('title', 'Quiet hours')
        ->set('description', 'Residents must observe quiet hours after 22:00.')
        ->set('effectiveDate', '2026-08-01')
        ->call('save')
        ->assertHasNoErrors();

    $rule = HoaRule::query()->firstOrFail();

    expect($rule->status)->toBe(HoaRule::STATUS_DRAFT)
        ->and($rule->versions)->toHaveCount(1)
        ->and($rule->versions()->first()->title)->toBe('Quiet hours');

    $this->assertDatabaseHas('activity_log', [
        'log_name' => 'rules',
        'description' => 'hoa rule created',
    ]);

    Livewire::actingAs($user)
        ->test(ManageHoaRules::class)
        ->set('search', 'quiet')
        ->assertSee('Quiet hours');
});

it('lets committee approve or discard draft rules', function (): void {
    $committee = rulesUser(['rules.view', 'rules.approve']);

    $rule = HoaRule::query()->create([
        'category' => 'Conduct',
        'title' => 'Pet etiquette',
        'description' => 'Pets must be supervised in common areas.',
        'effective_date' => '2026-08-01',
        'status' => HoaRule::STATUS_DRAFT,
    ]);

    $discardedRule = HoaRule::query()->create([
        'category' => 'Conduct',
        'title' => 'Draft parking update',
        'description' => 'Draft only.',
        'effective_date' => '2026-08-01',
        'status' => HoaRule::STATUS_DRAFT,
    ]);

    Livewire::actingAs($committee)
        ->test(ManageHoaRules::class)
        ->call('approve', $rule->id)
        ->call('discard', $discardedRule->id)
        ->assertHasNoErrors();

    expect($rule->refresh()->status)->toBe(HoaRule::STATUS_APPROVED)
        ->and($discardedRule->refresh()->status)->toBe(HoaRule::STATUS_DISCARD)
        ->and($rule->versions)->toHaveCount(1)
        ->and($discardedRule->versions)->toHaveCount(1);
});

it('shows only approved rules on the HOA rules tab and keeps setup on the admin side', function (): void {
    $resident = rulesUser(['rules.view']);
    $admin = rulesUser(['rules.view', 'rules.create', 'rules.update']);
    $admin->assignRole(Role::findOrCreate('hoa-admin', 'web'));

    HoaRule::query()->create([
        'category' => 'Conduct',
        'title' => 'Pet etiquette',
        'description' => 'Pets must be supervised in common areas.',
        'effective_date' => '2026-08-01',
        'status' => HoaRule::STATUS_APPROVED,
    ]);

    HoaRule::query()->create([
        'category' => 'Conduct',
        'title' => 'Draft parking update',
        'description' => 'Draft only.',
        'effective_date' => '2026-08-01',
        'status' => HoaRule::STATUS_DRAFT,
    ]);

    HoaRule::query()->create([
        'category' => 'Security',
        'title' => 'Discarded gate rule',
        'description' => 'Discarded only.',
        'effective_date' => '2026-08-02',
        'status' => HoaRule::STATUS_DISCARD,
    ]);

    $this->actingAs($resident)
        ->get(route('rules.index'))
        ->assertOk()
        ->assertSee('Pet etiquette')
        ->assertDontSee('Draft parking update')
        ->assertDontSee('Discarded gate rule')
        ->assertDontSee('New rule');

    $this->actingAs($admin)
        ->get(route('admin.rules.index'))
        ->assertOk()
        ->assertSee('New rule');
});

it('downloads a printable pdf of approved rules only', function (): void {
    $user = rulesUser(['rules.view']);

    foreach ([
        [HoaRule::STATUS_APPROVED, 'Gate access'],
        [HoaRule::STATUS_DRAFT, 'Draft parking update'],
        [HoaRule::STATUS_DISCARD, 'Discarded access rule'],
    ] as [$status, $title]) {
        HoaRule::query()->create([
            'category' => 'Security',
            'title' => $title,
            'description' => $title.' description.',
            'effective_date' => '2026-08-01',
            'status' => $status,
        ]);
    }

    $this->actingAs($user)
        ->get(route('rules.pdf'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertSee('Gate access', false)
        ->assertDontSee('Draft parking update', false)
        ->assertDontSee('Discarded access rule', false);
});

function rulesUser(array $permissions): User
{
    $user = User::factory()->create();
    $role = Role::create(['name' => 'rules-tester-'.User::query()->count(), 'guard_name' => 'web']);

    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $role->givePermissionTo($permissions);
    $user->assignRole($role);

    return $user;
}
