<?php

use Illuminate\Support\Facades\Route;
use Packages\Queries\Livewire\Pages\ManageTickets;

Route::middleware(['web', 'auth', 'verified'])->prefix('queries')->name('queries.')->group(function (): void {
    Route::livewire('/', ManageTickets::class)->name('index');
});
