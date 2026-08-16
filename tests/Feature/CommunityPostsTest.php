<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Packages\Posts\Enums\ModerationStatus;
use Packages\Posts\Enums\PostType;
use Packages\Posts\Livewire\Pages\PostShow;
use Packages\Posts\Livewire\Pages\PostIndex;
use Packages\Posts\Models\CommunityPost;
use Packages\Posts\Models\CommunityPostPollVote;

uses(RefreshDatabase::class);

it('shows only resident community post types in the community feed', function (): void {
    $resident = User::factory()->create();

    foreach ([
        [PostType::General, 'Neighbour request'],
        [PostType::Notice, 'Pool notice'],
        [PostType::Poll, 'Braai day poll'],
        [PostType::MarketplaceAd, 'Garden tools for sale'],
        [PostType::Event, 'Legacy event post'],
        [PostType::Alert, 'Gate alert'],
    ] as [$type, $title]) {
        CommunityPost::query()->create([
            'user_id' => $resident->id,
            'type' => $type,
            'visibility' => 'members',
            'title' => $title,
            'body' => $title.' body',
            'moderation_status' => ModerationStatus::Approved,
            'published_at' => now(),
        ]);
    }

    Livewire::actingAs($resident)
        ->test(PostIndex::class)
        ->assertSee('Neighbour request')
        ->assertSee('Pool notice')
        ->assertSee('Braai day poll')
        ->assertDontSee('Garden tools for sale')
        ->assertDontSee('Legacy event post')
        ->assertDontSee('Gate alert');
});

it('lets residents vote on polls without comments', function (): void {
    $resident = User::factory()->create();
    $author = User::factory()->create();

    $post = CommunityPost::query()->create([
        'user_id' => $author->id,
        'type' => PostType::Poll,
        'visibility' => 'members',
        'title' => 'Pool hours',
        'body' => 'Choose the preferred closing time.',
        'metadata' => [
            'poll' => [
                'anonymous' => false,
                'options' => [
                    ['key' => 'early', 'label' => '18:00'],
                    ['key' => 'late', 'label' => '20:00'],
                ],
            ],
        ],
        'moderation_status' => ModerationStatus::Approved,
        'comments_enabled' => false,
        'published_at' => now(),
    ]);

    Livewire::actingAs($resident)
        ->test(PostShow::class, ['post' => $post])
        ->assertSee('Submit vote')
        ->set('selectedPollOption', 'late')
        ->call('votePoll')
        ->assertHasNoErrors()
        ->assertSee('1 total vote');

    $this->assertDatabaseHas('community_post_poll_votes', [
        'community_post_id' => $post->id,
        'user_id' => $resident->id,
        'option_key' => 'late',
    ]);

    Livewire::actingAs($resident)
        ->test(PostShow::class, ['post' => $post])
        ->set('selectedPollOption', 'early')
        ->call('votePoll')
        ->assertHasNoErrors();

    expect(CommunityPostPollVote::query()->where('community_post_id', $post->id)->where('user_id', $resident->id)->count())->toBe(1);
    $this->assertDatabaseHas('community_post_poll_votes', [
        'community_post_id' => $post->id,
        'user_id' => $resident->id,
        'option_key' => 'early',
    ]);
});
