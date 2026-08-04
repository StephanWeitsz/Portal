<?php

use Illuminate\Support\Facades\Route;
use Packages\Audit\Http\Controllers\AuditLogController;

Route::middleware(['auth', 'role:super-admin|hoa-admin|managing-agent'])
    ->prefix('admin/audit')
    ->name('admin.audit.')
    ->group(function (): void {
        Route::get('/', [AuditLogController::class, 'index'])->name('index');
        Route::get('{activity}', [AuditLogController::class, 'show'])->name('show');
    });
