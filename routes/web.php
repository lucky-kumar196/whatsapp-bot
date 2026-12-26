<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminClientController;
use App\Http\Controllers\ClientOnboardingController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Public client self-signup onboarding & payment verification routes
Route::get('/onboarding', [ClientOnboardingController::class, 'create'])->name('onboarding.create');
Route::post('/onboarding', [ClientOnboardingController::class, 'store'])->middleware('throttle:5,1')->name('onboarding.store');
Route::post('/onboarding/verify-payment', [ClientOnboardingController::class, 'verifyPayment'])->middleware('throttle:10,1')->name('onboarding.verify-payment');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    Route::middleware('admin.auth')->group(function () {
        Route::get('/clients', [AdminClientController::class, 'index'])->name('clients.index');
        Route::post('/clients', [AdminClientController::class, 'store'])->name('clients.store');
        Route::post('/clients/{client}/approve', [AdminClientController::class, 'approve'])->name('clients.approve');
        Route::post('/clients/{client}/suspend', [AdminClientController::class, 'suspend'])->name('clients.suspend');
    });
});
