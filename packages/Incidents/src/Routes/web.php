<?php

use Illuminate\Support\Facades\Route;
use Packages\Incidents\Http\Controllers\IncidentExportController;
use Packages\Incidents\Livewire\Pages\ManageIncidents;

Route::middleware(['web', 'auth', 'verified'])->prefix('incidents')->name('incidents.')->group(function (): void {
    Route::get('/', ManageIncidents::class)->name('index');
    Route::get('/export', IncidentExportController::class)->name('export');
});
