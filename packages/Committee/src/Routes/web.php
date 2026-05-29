<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('committee')->name('committee.')->group(function (): void {
    // Module web routes belong here.
});
