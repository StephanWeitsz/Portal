<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('ownerships')->name('ownerships.')->group(function (): void {
    // Module web routes belong here.
});
