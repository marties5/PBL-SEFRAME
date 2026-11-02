<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\SessionController as AdminSessionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Creator\DashboardController as CreatorDashboardController;
use App\Http\Controllers\Creator\FrameController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FrameCatalogController;
use App\Http\Controllers\User\DashboardController as UserDashboardController;
use App\Http\Controllers\User\PhotoSessionController;
use Illuminate\Support\Facades\Route;

// Publik (guest + semua role)
Route::view('/', 'welcome')->name('home');

// Tautan Cepat Masuk Bilik Foto & Akses Sesi Real untuk Tamu / Guest (Tanpa Login)
Route::get('/room/{code}', [PhotoSessionController::class, 'joinByCode'])->name('room.join');

Route::prefix('user')->name('user.')->group(function () {
    Route::get('/sessions/{session:uuid}', [PhotoSessionController::class, 'show'])->name('sessions.show');
    Route::post('/sessions/{session:uuid}/photos', [PhotoSessionController::class, 'uploadPhoto'])->name('sessions.photos.store');
    Route::post('/sessions/join', [PhotoSessionController::class, 'join'])->name('sessions.join');
});

// Alias rute sesi langsung: /sessions/{uuid}
Route::get('/sessions/{session:uuid}', [PhotoSessionController::class, 'show']);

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

    // Katalog publik semua frame yang dipublikasikan kreator
    Route::get('/frames', [FrameCatalogController::class, 'index'])->name('frames.index');

    // Group Khusus Super Admin
    Route::middleware('role:superadmin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');

        // User Management [NEWREQ002]
        Route::resource('users', UserController::class);
        Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');

        Route::get('/sessions', [AdminSessionController::class, 'index'])->name('sessions.index');
        Route::get('/sessions/{session}', [AdminSessionController::class, 'show'])->name('sessions.show');
        Route::delete('/sessions/{session}', [AdminSessionController::class, 'destroy'])->name('sessions.destroy');
        Route::delete('/sessions', [AdminSessionController::class, 'destroyBatch'])->name('sessions.destroy-batch');
    });

    Route::middleware('role:creator,superadmin')->prefix('creator')->name('creator.')->group(function () {
        Route::get('/dashboard', CreatorDashboardController::class)->name('dashboard');
        Route::get('/frames/select-ratio', [FrameController::class, 'selectRatio'])->name('frames.select-ratio');
        Route::resource('frames', FrameController::class);
    });

    // Tindakan Sesi yang Memerlukan Login (Buat & Hapus Sesi)
    Route::prefix('user')->name('user.')->group(function () {
        Route::get('/dashboard', UserDashboardController::class)->middleware('role:user')->name('dashboard');
        Route::post('/sessions', [PhotoSessionController::class, 'store'])->name('sessions.store');
        Route::delete('/sessions/{session}', [PhotoSessionController::class, 'destroy'])->name('sessions.destroy');
    });

    Route::get('/booth/room', function () {
        return view('booth.room');
    });
});