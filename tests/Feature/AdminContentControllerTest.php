<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Packages\Posts\Enums\ModerationStatus;
use Packages\Posts\Enums\PostType;
use Packages\Posts\Models\CommunityPost;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

function adminContentUser(): User
{
    $role = Role::findOrCreate('super-admin', 'web');

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

it('opens the communications edit form for marketplace ads', function (): void {
    $admin = adminContentUser();
    $author = User::factory()->create();

    $post = CommunityPost::query()->create([
        'user_id' => $author->id,
        'type' => PostType::MarketplaceAd,
        'visibility' => 'members',
        'title' => 'Garden tools for sale',
        'body' => 'Includes a spade and rake.',
        'moderation_status' => ModerationStatus::Pending,
        'expires_at' => now()->addDays(7),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.communications.edit', $post))
        ->assertOk()
        ->assertSee('Garden tools for sale');
});

it('does not open marketplace ads through the admin posts section', function (): void {
    $admin = adminContentUser();
    $author = User::factory()->create();

    $post = CommunityPost::query()->create([
        'user_id' => $author->id,
        'type' => PostType::MarketplaceAd,
        'visibility' => 'members',
        'title' => 'Wrong section ad',
        'moderation_status' => ModerationStatus::Pending,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.posts.edit', $post))
        ->assertNotFound();
});
