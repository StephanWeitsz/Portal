<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('marketplace')->name('marketplace.')->group(function (): void {
    // Module web routes belong here.
});
