<?php

use Illuminate\Support\Facades\Route;
use Packages\Notifications\Livewire\Pages\NotificationPreferences;

Route::middleware(['auth'])->prefix('notifications')->name('notifications.')->group(function (): void {
    Route::get('preferences', NotificationPreferences::class)->name('preferences');
});
