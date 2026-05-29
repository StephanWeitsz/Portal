<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('households')->name('households.')->group(function (): void {
    // Module web routes belong here.
});
