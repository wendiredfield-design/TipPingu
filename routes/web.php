<?php

declare(strict_types=1);

use App\Http\Controllers\MediaController;
use App\Http\Controllers\PasswordResetController;
use App\Models\Creator;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Authentication & Password Reset pages
Route::view('login', 'auth.login')->name('login');
Route::view('register', 'auth.register')->name('register');
Route::get('forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
Route::post('forgot-password', [PasswordResetController::class, 'sendResetLink'])
    ->middleware('throttle:5,1,web_forgot_password')
    ->name('password.email');
Route::get('reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('reset-password', [PasswordResetController::class, 'reset'])
    ->middleware('throttle:5,1,web_reset_password')
    ->name('password.update');

// Public creator donation & overlay routes
Route::get('u/{username}', fn (string $username) => view('donate', ['creator' => Creator::where('username', $username)->firstOrFail()]));
Route::get('overlay/{token}', fn (string $token) => response()
    ->view('overlay', ['creator' => Creator::where('overlay_token', $token)->firstOrFail()])
    ->header('Cache-Control', 'no-store, private'))
    ->whereUuid('token');

// Protected media streaming (valid signed URL or authorized session)
Route::get('media/{media:uuid}', [MediaController::class, 'show'])
    ->middleware('throttle:120,1,media_stream')
    ->whereUuid('media')
    ->name('media.show');

// Dashboard & direct tab deep-links
Route::view('dashboard', 'dashboard')->name('dashboard');
Route::get('support', fn () => view('dashboard', ['initialTab' => 'support']))->name('support');
Route::get('profile', fn () => view('dashboard', ['initialTab' => 'profile']))->name('profile');
Route::get('settings', fn () => view('dashboard', ['initialTab' => 'settings']))->name('settings');
Route::get('history', fn () => view('dashboard', ['initialTab' => 'donations']))->name('history');
