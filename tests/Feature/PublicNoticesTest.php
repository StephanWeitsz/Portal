<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Packages\Posts\Enums\ModerationStatus;
use Packages\Posts\Enums\PostType;
use Packages\Posts\Models\CommunityPost;

uses(RefreshDatabase::class);

it('shows public notices and communications on the notices page', function (): void {
    $author = User::factory()->create(['name' => 'Estate Office']);

    CommunityPost::query()->create([
        'user_id' => $author->id,
        'type' => PostType::MarketplaceAd,
        'visibility' => 'public',
        'title' => 'Garden tools for sale',
        'body' => 'Includes a spade, rake, and pruning shears.',
        'moderation_status' => ModerationStatus::Approved,
        'published_at' => now(),
        'expires_at' => now()->addDays(7),
    ]);

    CommunityPost::query()->create([
        'user_id' => $author->id,
        'type' => PostType::Announcement,
        'visibility' => 'public',
        'title' => 'Gate maintenance notice',
        'body' => 'The main gate will be serviced tomorrow morning.',
        'moderation_status' => ModerationStatus::Approved,
        'published_at' => now(),
    ]);

    $this->get(route('notices'))
        ->assertOk()
        ->assertDontSee('Garden tools for sale')
        ->assertDontSee('Includes a spade, rake, and pruning shears.')
        ->assertSee('Gate maintenance notice')
        ->assertSee('The main gate will be serviced tomorrow morning.');
});

it('keeps non-public communications off the public notices page', function (): void {
    $author = User::factory()->create();

    CommunityPost::query()->create([
        'user_id' => $author->id,
        'type' => PostType::Alert,
        'visibility' => 'members',
        'title' => 'Members only alert',
        'body' => 'This should stay behind the logged in wall.',
        'moderation_status' => ModerationStatus::Approved,
        'published_at' => now(),
    ]);

    $this->get(route('notices'))
        ->assertOk()
        ->assertDontSee('Members only alert')
        ->assertDontSee('This should stay behind the logged in wall.');
});
