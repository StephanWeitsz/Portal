<?php

use Illuminate\Support\Facades\Route;
use Packages\Occupancy\Livewire\Pages\OccupancyDirectory;

Route::middleware(['auth'])->prefix('occupancy')->name('occupancy.')->group(function (): void {
    Route::get('/', OccupancyDirectory::class)->name('index');
});

Route::middleware(['auth', 'role:super-admin|hoa-admin|managing-agent'])
    ->prefix('admin/occupancy')
    ->name('admin.occupancy.')
    ->group(function (): void {
        Route::get('/', OccupancyDirectory::class)->name('index');
    });
