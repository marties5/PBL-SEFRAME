<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Creator\FrameController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Publik (guest + semua role)
Route::view('/', 'welcome')->name('home');

// Khusus guest
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])
        ->middleware('throttle:5,1')->name('password.email');

    Route::get('/reset-password', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])
        ->middleware('throttle:5,1')->name('password.update');
});

// Khusus yang sudah login
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Redirect otomatis sesuai role
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::middleware('role:superadmin')->prefix('admin')->name('admin.')->group(function () {
        Route::view('/dashboard', 'admin.dashboard')->name('dashboard');
    });

    Route::middleware('role:creator,superadmin')->prefix('creator')->name('creator.')->group(function () {
        Route::view('/dashboard', 'creator.dashboard')->name('dashboard');
        Route::resource('frames', FrameController::class);
    });

    Route::middleware('role:user')->prefix('user')->name('user.')->group(function () {
        Route::view('/dashboard', 'user.dashboard')->name('dashboard');
    });
});
