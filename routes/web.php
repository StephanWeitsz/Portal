<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\ContactController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::view('about-community', 'portal.community')->name('community.about');
Route::view('documents', 'portal.documents')->name('documents');
Route::view('contact', 'portal.contact')->name('contact');
Route::post('/contact/send', [ContactController::class, 'send'])->name('contact.send');
Route::view('privacy', 'portal.policy')->name('privacy');
Route::view('terms', 'portal.terms')->name('terms');
Route::get('register/properties/search', \App\Http\Controllers\Auth\RegistrationPropertySearchController::class)->name('register.properties.search');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['auth', 'role:super-admin|hoa-admin|managing-agent'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::resource('users', \App\Http\Controllers\Admin\UserController::class)->except(['show']);
        Route::get('resident-applications', [\App\Http\Controllers\Admin\ResidentApplicationController::class, 'index'])->name('resident-applications.index');
        Route::get('resident-applications/{residentApplication}', [\App\Http\Controllers\Admin\ResidentApplicationController::class, 'show'])->name('resident-applications.show');
        Route::post('resident-applications/{residentApplication}/approve', [\App\Http\Controllers\Admin\ResidentApplicationController::class, 'approve'])->name('resident-applications.approve');
        Route::post('resident-applications/{residentApplication}/reject', [\App\Http\Controllers\Admin\ResidentApplicationController::class, 'reject'])->name('resident-applications.reject');
        Route::resource('roles', \App\Http\Controllers\Admin\RoleController::class)->only(['index', 'edit', 'update']);
    });

require __DIR__.'/settings.php';
