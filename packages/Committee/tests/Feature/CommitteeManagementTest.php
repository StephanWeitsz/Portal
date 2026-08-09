<?php

use App\Models\User;
use Livewire\Livewire;
use Packages\Committee\Livewire\Pages\CommitteeDirectory;
use Packages\Committee\Models\CommitteeMemberProfile;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function committeeUserWithPermissions(array $permissions): User
{
    $user = User::factory()->create();
    $role = Role::findOrCreate('committee-test-'.str()->random(8), 'web');

    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $role->syncPermissions($permissions);
    $user->assignRole($role);

    return $user;
}

it('lets admins assign update and remove committee portfolios', function (): void {
    $admin = committeeUserWithPermissions(['committee.view', 'committee.create', 'committee.update', 'committee.delete']);
    $member = committeeUserWithPermissions(['committee.view']);

    $admin->assignRole(Role::findOrCreate('hoa-admin', 'web'));
    $memberRole = Role::findOrCreate('committee-member', 'web');
    $member->assignRole($memberRole);

    $portfolioKeys = array_keys(config('rbac.committee_portfolios', []));
    $initialPortfolio = $portfolioKeys[0] ?? 'finance';
    $updatedPortfolio = $portfolioKeys[1] ?? $initialPortfolio;

    $this->actingAs($admin)
        ->get(route('admin.committee.index'))
        ->assertOk();

    Livewire::actingAs($admin)
        ->test(CommitteeDirectory::class)
        ->set('user_id', $member->id)
        ->set('portfolio', $initialPortfolio)
        ->set('notes', 'Treasury oversight')
        ->call('save')
        ->assertHasNoErrors();

    $profile = CommitteeMemberProfile::query()->firstOrFail();

    expect($profile->user_id)->toBe($member->id)
        ->and($profile->portfolio)->toBe($initialPortfolio)
        ->and($profile->assigned_by)->toBe($admin->id)
        ->and($profile->assigned_at)->not->toBeNull();

    Livewire::actingAs($admin)
        ->test(CommitteeDirectory::class)
        ->call('edit', $profile->id)
        ->set('portfolio', $updatedPortfolio)
        ->set('notes', 'Security lead')
        ->call('save')
        ->assertHasNoErrors();

    $profile->refresh();

    expect($profile->portfolio)->toBe($updatedPortfolio)
        ->and($profile->notes)->toBe('Security lead');

    Livewire::actingAs($admin)
        ->test(CommitteeDirectory::class)
        ->call('remove', $profile->id)
        ->assertHasNoErrors();

    expect(CommitteeMemberProfile::query()->count())->toBe(0);
});

it('rejects portfolio assignment for users without the committee role', function (): void {
    $admin = committeeUserWithPermissions(['committee.view', 'committee.create']);
    $resident = committeeUserWithPermissions(['committee.view']);
    $portfolio = array_key_first(config('rbac.committee_portfolios', [])) ?? 'finance';

    Livewire::actingAs($admin)
        ->test(CommitteeDirectory::class)
        ->set('user_id', $resident->id)
        ->set('portfolio', $portfolio)
        ->call('save')
        ->assertHasErrors(['user_id']);

    expect(CommitteeMemberProfile::query()->exists())->toBeFalse();
});
