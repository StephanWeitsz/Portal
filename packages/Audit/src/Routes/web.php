<?php

use Illuminate\Support\Facades\Route;
use Packages\Audit\Http\Controllers\AuditLogController;

Route::middleware(['auth', 'permission:audit.view'])
    ->prefix('admin/audit')
    ->name('admin.audit.')
    ->group(function (): void {
        Route::get('/', [AuditLogController::class, 'index'])->name('index');
        Route::get('{activity}', [AuditLogController::class, 'show'])->name('show');
    });
