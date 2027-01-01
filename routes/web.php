<?php

declare(strict_types=1);

use App\Http\Controllers\CreatorController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\OverlayController;
use App\Http\Controllers\PasswordResetController;
use App\Models\Creator;
use App\Models\Donation;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

Route::get('/storage/avatars/{filename}', function (string $filename) {
    $disk = Storage::disk((string) config('filesystems.avatar_disk', 'public'));
    $path = 'avatars/'.$filename;
    abort_unless($disk->exists($path), 404);

    return response($disk->get($path), 200)
        ->header('Content-Type', $disk->mimeType($path) ?: 'image/png')
        ->header('Cache-Control', 'public, max-age=86400');
})->where('filename', '[A-Za-z0-9._-]+');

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
// Return address for payment apps: sends the donor back to the donation's status view
Route::get('donasi/{orderId}', function (string $orderId) {
    $donation = Donation::with('creator:id,username')->where('order_id', $orderId)->firstOrFail();

    return redirect('/u/'.$donation->creator->username.'?order='.$donation->order_id);
})->where('orderId', '[A-Za-z0-9\-_]{1,64}');
Route::post('donations', [DonationController::class, 'store'])
    ->middleware('throttle:10,1,donations')
    ->name('donations.store');
Route::get('overlay/{token}', [OverlayController::class, 'show'])
    ->middleware('throttle:60,1,overlay_page')
    ->name('overlay.show')
    ->where('token', '[a-f0-9]{64}|[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}');
Route::get('overlay/{token}/mediashare', [OverlayController::class, 'showMediashare'])
    ->middleware('throttle:60,1,overlay_page')
    ->name('overlay.mediashare')
    ->where('token', '[a-f0-9]{64}|[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}');
Route::get('overlay/{token}/music', [OverlayController::class, 'showMusic'])
    ->middleware('throttle:60,1,overlay_page')
    ->name('overlay.music')
    ->where('token', '[a-f0-9]{64}|[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}');
Route::view('panduan-overlay', 'overlay-guide')->name('overlay.guide');

// Protected media streaming (valid signed URL or authorized session)
Route::get('media/{media:uuid}', [MediaController::class, 'show'])
    ->middleware('throttle:120,1,media_stream')
    ->whereUuid('media')
    ->name('media.show');

// Community Bug Report Forum & Contact Admin
Route::get('forum', [ForumController::class, 'index'])->name('forum.index');
Route::post('forum', [ForumController::class, 'store'])
    ->middleware('throttle:10,1,forum_create')
    ->name('forum.store');
Route::post('forum/{code}/reply', [ForumController::class, 'reply'])
    ->middleware('throttle:20,1,forum_reply')
    ->name('forum.reply');
Route::post('kontak-admin', [ForumController::class, 'contactAdmin'])
    ->middleware('throttle:10,1,contact_admin')
    ->name('contact.admin');

// Dashboard & direct tab deep-links
Route::view('dashboard', 'dashboard')->name('dashboard');
Route::get('support', fn () => view('dashboard', ['initialTab' => 'support']))->name('support');
Route::get('profile', fn () => view('dashboard', ['initialTab' => 'profile']))->name('profile');
Route::get('settings', fn () => view('dashboard', ['initialTab' => 'settings']))->name('settings');
Route::get('history', fn () => view('dashboard', ['initialTab' => 'donations']))->name('history');
Route::post('dashboard/overlay/control', [CreatorController::class, 'dashboardOverlayControl'])
    ->middleware(['auth:sanctum,web', 'throttle:60,1,dashboard_overlay_control'])
    ->name('dashboard.overlay.control');
