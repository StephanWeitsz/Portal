<?php

use Illuminate\Support\Facades\Route;
use Packages\Properties\Http\Controllers\Admin\PropertyController;
use Packages\Properties\Livewire\Pages\PropertyDirectory;

Route::middleware(['auth'])->prefix('properties')->name('properties.')->group(function (): void {
    Route::get('/', PropertyDirectory::class)->name('index');
});

Route::middleware(['auth', 'role:super-admin|hoa-admin|managing-agent'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::resource('properties', PropertyController::class)->except(['show']);
    });
