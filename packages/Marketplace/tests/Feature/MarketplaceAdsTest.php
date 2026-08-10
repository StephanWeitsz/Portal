<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Packages\Marketplace\Livewire\Pages\MarketplaceAds;
use Packages\Marketplace\Models\MarketplaceAdSelection;
use Packages\Posts\Enums\ModerationStatus;
use Packages\Posts\Enums\PostType;
use Packages\Posts\Models\CommunityPost;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

function marketplaceUserWithPermissions(array $permissions): User
{
    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $role = Role::findOrCreate('marketplace-test-'.str()->random(8), 'web');
    $role->syncPermissions($permissions);

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

it('lets residents browse and select approved marketplace ads', function (): void {
    $resident = marketplaceUserWithPermissions(['marketplace.view', 'marketplace.create', 'marketplace.update']);
    $seller = User::factory()->create(['name' => 'Seller Resident']);

    $ad = CommunityPost::query()->create([
        'user_id' => $seller->id,
        'type' => PostType::MarketplaceAd,
        'visibility' => 'members',
        'title' => 'Garden bench',
        'body' => 'Solid wooden bench available this week.',
        'moderation_status' => ModerationStatus::Approved,
        'published_at' => now(),
        'expires_at' => now()->addDays(5),
    ]);

    CommunityPost::query()->create([
        'user_id' => $seller->id,
        'type' => PostType::MarketplaceAd,
        'visibility' => 'members',
        'title' => 'Expired listing',
        'body' => 'This should not be visible.',
        'moderation_status' => ModerationStatus::Approved,
        'published_at' => now()->subDays(10),
        'expires_at' => now()->subDay(),
    ]);

    Livewire::actingAs($resident)
        ->test(MarketplaceAds::class)
        ->assertSee('Garden bench')
        ->assertDontSee('Expired listing')
        ->set('selectedAdId', $ad->id)
        ->set('selectionNote', 'Please contact me.')
        ->call('selectAd', $ad->id)
        ->assertHasNoErrors();

    $this->assertDatabaseHas('marketplace_ad_selections', [
        'community_post_id' => $ad->id,
        'user_id' => $resident->id,
        'note' => 'Please contact me.',
    ]);
});

it('removes a marketplace ad selection', function (): void {
    $resident = marketplaceUserWithPermissions(['marketplace.view', 'marketplace.create', 'marketplace.update']);
    $seller = User::factory()->create();
    $ad = CommunityPost::query()->create([
        'user_id' => $seller->id,
        'type' => PostType::MarketplaceAd,
        'visibility' => 'members',
        'title' => 'Planter boxes',
        'body' => 'Two planter boxes.',
        'moderation_status' => ModerationStatus::Approved,
        'published_at' => now(),
        'expires_at' => now()->addDays(5),
    ]);

    MarketplaceAdSelection::query()->create([
        'community_post_id' => $ad->id,
        'user_id' => $resident->id,
        'selected_at' => now(),
    ]);

    Livewire::actingAs($resident)
        ->test(MarketplaceAds::class)
        ->call('removeSelection', $ad->id)
        ->assertHasNoErrors();

    $this->assertDatabaseMissing('marketplace_ad_selections', [
        'community_post_id' => $ad->id,
        'user_id' => $resident->id,
    ]);
});

it('shows residents their own pending marketplace ads', function (): void {
    $resident = marketplaceUserWithPermissions(['marketplace.view']);

    CommunityPost::query()->create([
        'user_id' => $resident->id,
        'type' => PostType::MarketplaceAd,
        'visibility' => 'members',
        'title' => 'Pending bicycle',
        'body' => 'Waiting for approval.',
        'moderation_status' => ModerationStatus::Pending,
        'expires_at' => now()->addDays(7),
    ]);

    Livewire::actingAs($resident)
        ->test(MarketplaceAds::class)
        ->assertSee('Pending bicycle')
        ->assertSee('Pending');
});
