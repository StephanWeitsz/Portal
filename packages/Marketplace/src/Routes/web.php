<?php

use Illuminate\Support\Facades\Route;
use Packages\Marketplace\Livewire\Pages\MarketplaceAds;

Route::middleware(['web', 'auth', 'verified'])->prefix('marketplace')->name('marketplace.')->group(function (): void {
    Route::get('/fee-payments/{payment}/proof', function (\Packages\Marketplace\Models\MarketplaceFeePayment $payment) {
        abort_unless(\Packages\Marketplace\Models\MarketplaceFeePayment::canManage(auth()->user()), 403);
        abort_unless($payment->proof_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($payment->proof_path), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->download($payment->proof_path);
    })->name('fee-payments.proof');

    Route::livewire('/', MarketplaceAds::class)->name('index');
});
