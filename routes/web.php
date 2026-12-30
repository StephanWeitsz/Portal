<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ImportTableExportController;
use App\Http\Controllers\Admin\ResidentApplicationController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\RegistrationPropertySearchController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HouseholdController;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], 'household/invite/{token}', [HouseholdController::class, 'accept'])
    ->withoutMiddleware(\Universal\VisitorAnalytics\Http\Middleware\TrackVisitor::class)->middleware('throttle:10,1')->name('household.accept');
Route::middleware('auth')->group(function () {
    Route::get('household', [HouseholdController::class, 'index'])->name('household.index');
    Route::post('household/manage/{manager}/{member?}', [HouseholdController::class, 'change'])->middleware('throttle:30,1')->name('household.change');
    Route::post('household/end/{tenant}', [HouseholdController::class, 'end'])->name('household.end');
});

Route::view('/', 'welcome')->name('home');

Route::view('about-community', 'portal.community')->name('community.about');
Route::view('documents', 'portal.documents')->name('documents');
Route::view('contact', 'portal.contact')->name('contact');
Route::post('/contact/send', [ContactController::class, 'send'])->name('contact.send');
Route::view('privacy', 'portal.policy')->name('privacy');
Route::view('terms', 'portal.terms')->name('terms');
Route::get('register/properties/search', RegistrationPropertySearchController::class)->name('register.properties.search');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['auth', 'role:super-admin|hoa-admin|managing-agent'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('import-exports/{type}', ImportTableExportController::class)->name('import-exports.download');
        Route::post('users/{user}/password-reset', [UserController::class, 'sendPasswordResetLink'])->name('users.password-reset');
        Route::resource('users', UserController::class)->except(['show']);
        Route::post('occupancy/{occupancy}/classify', [HouseholdController::class, 'classify'])->name('occupancy.classify');
        Route::get('resident-applications', [ResidentApplicationController::class, 'index'])->name('resident-applications.index');
        Route::get('resident-applications/{residentApplication}', [ResidentApplicationController::class, 'show'])->name('resident-applications.show');
        Route::post('resident-applications/{residentApplication}/approve', [ResidentApplicationController::class, 'approve'])->name('resident-applications.approve');
        Route::post('resident-applications/{residentApplication}/reject', [ResidentApplicationController::class, 'reject'])->name('resident-applications.reject');
        Route::resource('roles', RoleController::class)->only(['index', 'edit', 'update']);
    });

require __DIR__.'/settings.php';
