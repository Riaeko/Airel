<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\VaultExportController;
use App\Livewire\SharedPageView;
use App\Livewire\WorkspaceShell;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('workspace')
        : redirect()->route('login');
})->name('home');

Route::get('/s/{token}', SharedPageView::class)
    ->middleware('throttle:60,1')
    ->name('pages.shared');
Route::post('/locale', [AuthController::class, 'switchLocale'])
    ->middleware('throttle:30,1')
    ->name('locale.switch');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    Route::post('/login/demo', [AuthController::class, 'demoLogin'])->middleware('throttle:15,1')->name('login.demo');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/email/verify', [AuthController::class, 'showVerifyEmail'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerificationEmail'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::middleware('verified.if_required')->group(function (): void {
        Route::get('/workspace/{workspace:slug?}', WorkspaceShell::class)->name('workspace');
        Route::get('/workspace/{workspace:slug}/export-zip', [VaultExportController::class, 'exportWorkspace'])->name('workspace.export');
        Route::get('/workspace/{workspace:slug}/pages/{page}/export-md', [VaultExportController::class, 'exportPage'])->name('page.export');
    });
});
