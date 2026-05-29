<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('finance')->name('finance.')->group(function (): void {
    // Module web routes belong here.
});
