<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('queries')->name('queries.')->group(function (): void {
    // Module web routes belong here.
});
