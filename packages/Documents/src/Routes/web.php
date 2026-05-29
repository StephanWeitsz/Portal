<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('documents')->name('documents.')->group(function (): void {
    // Module web routes belong here.
});
