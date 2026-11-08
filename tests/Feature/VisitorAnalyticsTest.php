<?php

use App\Models\User;
use Database\Seeders\RbacSeeder;
use Universal\VisitorAnalytics\Models\PageVisit;
use Universal\VisitorAnalytics\Models\VisitorSession;

beforeEach(function (): void {
    $this->withoutVite();
    config(['app.key' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=']);
});

it('tracks anonymous public pages and Livewire navigation in the same session', function (): void {
    $this->withHeaders([
        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0.0.0 Safari/537.36',
    ])->get('/')->assertOk();

    $sessionId = VisitorSession::query()->sole()->session_id;

    $this->withCookie(config('session.cookie'), $sessionId)
        ->withHeaders(['X-Livewire-Navigate' => ''])
        ->get('/about-community')->assertOk();

    expect(VisitorSession::query()->count())->toBe(1);

    $visitor = VisitorSession::query()->sole();

    expect($visitor->user_id)->toBeNull()
        ->and($visitor->browser)->toBe('Chrome')
        ->and($visitor->platform)->toBe('Windows')
        ->and($visitor->device_type)->toBe('desktop')
        ->and($visitor->pageVisits()->orderBy('id')->pluck('route_name')->all())
        ->toBe(['home', 'community.about']);
});

it('associates authenticated page visits with the resident account', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/about-community')->assertOk();

    expect(VisitorSession::query()->sole()->user_id)->toBe($user->id)
        ->and(PageVisit::query()->sole()->user_id)->toBe($user->id);
});

it('excludes authentication and background requests from visitor analytics', function (): void {
    $this->get('/login')->assertOk();
    $this->getJson('/about-community')->assertOk();
    $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->get('/contact')->assertOk();

    expect(PageVisit::query()->count())->toBe(0)
        ->and(VisitorSession::query()->count())->toBe(0);
});

it('can disable visitor tracking through configuration', function (): void {
    config(['visitor-analytics.enabled' => false]);

    $this->get('/')->assertOk();

    expect(PageVisit::query()->count())->toBe(0)
        ->and(VisitorSession::query()->count())->toBe(0);
});

it('removes sensitive parameters from recorded page URLs', function (): void {
    $this->get('/about-community?token=secret&signature=signed&password=hidden&password_confirmation=hidden&tab=overview')
        ->assertOk();

    $url = PageVisit::query()->sole()->url;

    expect($url)->toContain('tab=overview')
        ->not->toContain('secret', 'signed', 'hidden', 'password');
});

it('requires authentication to access analytics', function (): void {
    $this->get(route('visitor-analytics.dashboard'))->assertRedirect(route('login'));
});

it('denies residents access to analytics and visitor journeys', function (): void {
    $this->seed(RbacSeeder::class);
    $this->get('/about-community')->assertOk();
    $visitor = VisitorSession::query()->sole();
    $resident = User::factory()->create();
    $resident->assignRole('resident');

    $this->actingAs($resident)->get(route('visitor-analytics.dashboard'))->assertForbidden();
    $this->get(route('visitor-analytics.visitors.show', $visitor))->assertForbidden();
    $this->post(route('visitor-analytics.reset'))->assertForbidden();
});

it('allows configured support administrators to inspect analytics and journeys', function (string $role): void {
    $this->seed(RbacSeeder::class);
    $this->get('/about-community')->assertOk();
    $visitor = VisitorSession::query()->sole();
    $admin = User::factory()->create();
    $admin->assignRole($role);

    $this->actingAs($admin)->get(route('visitor-analytics.dashboard'))
        ->assertOk()
        ->assertSee('Recent visitors')
        ->assertSee('about-community')
        ->assertSee(route('visitor-analytics.dashboard'), false);

    $this->get(route('visitor-analytics.visitors.show', $visitor))
        ->assertOk()
        ->assertSee('community.about');

    expect(PageVisit::query()->count())->toBe(1);
})->with(['super-admin', 'hoa-admin', 'managing-agent']);
