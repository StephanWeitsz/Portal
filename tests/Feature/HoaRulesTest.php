<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Packages\Rules\Livewire\Pages\ManageHoaRules;
use Packages\Rules\Models\HoaRule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

it('creates searchable rules with version history and audit logging', function (): void {
    $user = rulesUser(['rules.view', 'rules.create', 'rules.update']);

    Livewire::actingAs($user)
        ->test(ManageHoaRules::class)
        ->call('create')
        ->set('category', 'Conduct')
        ->set('title', 'Quiet hours')
        ->set('description', 'Residents must observe quiet hours after 22:00.')
        ->set('effectiveDate', '2026-08-01')
        ->set('status', HoaRule::STATUS_ACTIVE)
        ->call('save')
        ->assertHasNoErrors();

    $rule = HoaRule::query()->firstOrFail();

    expect($rule->versions)->toHaveCount(1)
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

it('downloads a printable pdf of active rules', function (): void {
    $user = rulesUser(['rules.view']);

    HoaRule::query()->create([
        'category' => 'Security',
        'title' => 'Gate access',
        'description' => 'Access codes may not be shared.',
        'effective_date' => '2026-08-01',
        'status' => HoaRule::STATUS_ACTIVE,
    ]);

    $this->actingAs($user)
        ->get(route('rules.pdf'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

function rulesUser(array $permissions): User
{
    $user = User::factory()->create();
    $role = Role::create(['name' => 'rules-tester', 'guard_name' => 'web']);

    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $role->givePermissionTo($permissions);
    $user->assignRole($role);

    return $user;
}
