<?php

use Illuminate\Support\Facades\Route;
use Packages\Occupancy\Livewire\Pages\OccupancyDirectory;

Route::middleware(['web', 'auth'])->prefix('occupancy')->name('occupancy.')->group(function (): void {
    Route::get('/', OccupancyDirectory::class)->name('index');
});
