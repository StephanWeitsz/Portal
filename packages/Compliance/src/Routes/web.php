<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('compliance')->name('compliance.')->group(function (): void {
    // Module web routes belong here.
});
