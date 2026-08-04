<?php

use Illuminate\Support\Facades\Route;
use Packages\Vehicles\Http\Controllers\VehicleTagConfirmationController;
use Packages\Vehicles\Livewire\Admin\ManageVehicleApprovals;
use Packages\Vehicles\Livewire\Pages\ManageVehicleTags;

Route::middleware(['web', 'auth', 'verified'])->prefix('vehicles')->name('vehicles.')->group(function (): void {
    Route::livewire('/', ManageVehicleTags::class)->name('index');
    Route::get('/tags/{application}/confirmation', VehicleTagConfirmationController::class)->name('tags.confirmation');
});


Route::middleware(['web', 'auth', 'verified', 'role:super-admin|hoa-admin|managing-agent'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/vehicles', ManageVehicleApprovals::class)->name('vehicles.index');
    });
