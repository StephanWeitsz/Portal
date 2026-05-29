<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('rules')->name('rules.')->group(function (): void {
    // Module web routes belong here.
});
