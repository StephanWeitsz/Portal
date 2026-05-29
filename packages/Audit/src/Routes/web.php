<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('audit')->name('audit.')->group(function (): void {
    // Module web routes belong here.
});
