<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\IntegrationsController;
use App\Http\Controllers\PrivateFileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['https.only', 'admin.headers', 'guest'])->group(function (): void {
    Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/admin/login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1')->name('admin.login.store');
    Route::get('/admin/two-factor', [AdminAuthController::class, 'showChallenge'])->name('admin.two-factor.challenge');
    Route::post('/admin/two-factor', [AdminAuthController::class, 'challenge'])->middleware('throttle:10,1')->name('admin.two-factor.verify');
    Route::get('/admin/two-factor/enroll', [AdminAuthController::class, 'showEnrollment'])->name('admin.two-factor.enroll');
    Route::post('/admin/two-factor/enroll', [AdminAuthController::class, 'enroll'])->middleware('throttle:admin-enrollment')->name('admin.two-factor.enroll.store');
});

Route::middleware(['https.only', 'admin.headers', 'auth', 'active.account', 'admin.mfa', 'permission:admin.access'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
    Route::get('/recovery-codes', [AdminAuthController::class, 'recoveryCodes'])->name('recovery-codes');
    Route::get('/', [DashboardController::class, 'index'])->middleware('permission:dashboard.view')->name('dashboard');
    Route::get('/health', [DashboardController::class, 'health'])->middleware('permission:health.view')->name('health');
    Route::get('/integrations', [IntegrationsController::class, 'index'])->middleware('permission:system.manage')->name('integrations');
});

Route::get('/lesson-assets/{asset}', [PrivateFileController::class, 'show'])->whereNumber('asset')->name('lesson-assets.show');
