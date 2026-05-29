<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('properties')->name('properties.')->group(function (): void {
    // Module web routes belong here.
});
