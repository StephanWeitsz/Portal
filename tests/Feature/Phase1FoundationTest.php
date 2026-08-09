<?php

use Packages\Notifications\Models\NotificationPreference;
use App\Models\User;
use Livewire\Livewire;
use Packages\Notifications\Livewire\Pages\NotificationPreferences;

it('stores resident notification preferences from the Livewire preference form', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(NotificationPreferences::class)
        ->set('preferences.payments.email', false)
        ->set('preferences.payments.in_app', true)
        ->call('save')
        ->assertHasNoErrors();

    expect(NotificationPreference::where([
        'user_id' => $user->id,
        'category' => 'payments',
        'channel' => 'email',
    ])->firstOrFail()->enabled)->toBeFalse()
        ->and(NotificationPreference::where([
            'user_id' => $user->id,
            'category' => 'payments',
            'channel' => 'in_app',
        ])->firstOrFail()->enabled)->toBeTrue();
});
