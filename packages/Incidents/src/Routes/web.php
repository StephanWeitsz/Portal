<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('incidents')->name('incidents.')->group(function (): void {
    // Module web routes belong here.
});
