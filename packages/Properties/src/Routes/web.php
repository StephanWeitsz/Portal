<?php

use Illuminate\Support\Facades\Route;
use Packages\Properties\Livewire\Pages\PropertyDirectory;

Route::middleware(['web', 'auth'])->prefix('properties')->name('properties.')->group(function (): void {
    Route::get('/', PropertyDirectory::class)->name('index');
});
