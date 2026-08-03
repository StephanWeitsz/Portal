<?php

use Illuminate\Support\Facades\Route;
use Packages\Events\Http\Controllers\CalendarFeedController;
use Packages\Events\Livewire\Pages\ManageEvents;

Route::middleware(['web', 'auth', 'verified'])->prefix('events')->name('events.')->group(function (): void {
    Route::livewire('/', ManageEvents::class)->name('index');
    Route::get('/calendar/feed', CalendarFeedController::class)->name('calendar.feed');
});
