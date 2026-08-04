<?php

use Illuminate\Support\Facades\Route;
use Packages\Marketplace\Livewire\Pages\MarketplaceAds;

Route::middleware(['web', 'auth', 'verified'])->prefix('marketplace')->name('marketplace.')->group(function (): void {
    Route::livewire('/', MarketplaceAds::class)->name('index');
});
