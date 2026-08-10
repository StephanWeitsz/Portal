<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Packages\Posts\Enums\ModerationStatus;
use Packages\Posts\Enums\PostType;
use Packages\Posts\Livewire\Pages\PostIndex;
use Packages\Posts\Models\CommunityPost;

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
