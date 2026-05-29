<?php

use Illuminate\Support\Facades\Route;
use Packages\Households\Livewire\Pages\HouseholdDirectory;

Route::middleware(['web', 'auth'])->prefix('households')->name('households.')->group(function (): void {
    Route::get('/', HouseholdDirectory::class)->name('index');
});
