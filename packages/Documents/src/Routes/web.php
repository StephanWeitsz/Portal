<?php

use Illuminate\Support\Facades\Route;
use Packages\Documents\Livewire\Pages\ManageDocuments;

Route::middleware(['web', 'auth'])->prefix('document-library')->name('documents.')->group(function (): void {
    Route::get('/', ManageDocuments::class)->name('index');
});
