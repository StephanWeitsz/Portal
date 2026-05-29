<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('occupancy')->name('occupancy.')->group(function (): void {
    // Module web routes belong here.
});
