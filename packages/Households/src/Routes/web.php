<?php

use Illuminate\Support\Facades\Route;
use Packages\Households\Http\Controllers\Admin\HouseholdController;
use Packages\Households\Livewire\Pages\HouseholdDirectory;

Route::middleware(['auth', 'role:super-admin|hoa-admin|managing-agent'])->prefix('households')->name('households.')->group(function (): void {
    Route::get('/', HouseholdDirectory::class)->name('index');
});

Route::middleware(['auth', 'role:super-admin|hoa-admin|managing-agent'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::resource('households', HouseholdController::class)->except(['show']);
    });
