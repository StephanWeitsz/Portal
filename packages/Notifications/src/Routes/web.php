<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('notifications')->name('notifications.')->group(function (): void {
    // Module web routes belong here.
});
