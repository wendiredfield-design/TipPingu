<?php

declare(strict_types=1);

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminPayoutController;
use App\Http\Controllers\CreatorController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\OverlayController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\YouTubeSearchController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

// Preserve Sanctum authenticated user endpoint
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Public donation endpoints (independent rate-limit buckets)
Route::get('creators/{username}/estimate', [DonationController::class, 'estimate'])->middleware('throttle:60,1,estimate');
Route::get('youtube/search', YouTubeSearchController::class)->middleware('throttle:30,1,youtube_search');
Route::post('donations', [DonationController::class, 'store'])->middleware('throttle:10,1,donations');
Route::get('donations/{orderId}', [DonationController::class, 'show'])->middleware('throttle:60,1,donation_status');

// Midtrans webhook (signature & server key strictly verified)
Route::post('webhooks/midtrans', [DonationController::class, 'webhook'])->middleware('throttle:120,1,midtrans_webhook');

// Auth endpoints
Route::post('register', [CreatorController::class, 'register'])->middleware('throttle:5,1,auth_register');
Route::post('login', [CreatorController::class, 'login'])->middleware('throttle:5,1,auth_login');
Route::post('forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1,auth_forgot_password');
Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1,auth_reset_password');

// Overlay capability-URL endpoints for Browser Source clients (3 channels × fast fallback polling)
Route::middleware('throttle:180,1,overlay')->prefix('overlay/{token}')->controller(OverlayController::class)->group(function (): void {
    Route::get('health', 'health');
    Route::get('pending', 'pending');
    Route::get('tts', 'tts');
    Route::post('ack/{id}', 'ack');
});

// Broadcasting auth for API Bearer token clients (dashboard private channels)
Broadcast::routes(['middleware' => ['auth:sanctum', 'throttle:30,1,broadcast_auth']]);

// Authenticated creator endpoints
Route::middleware(['auth:sanctum', 'throttle:60,1,creator_api'])->group(function (): void {
    Route::post('logout', [CreatorController::class, 'logout']);
    Route::post('profile/photo', [CreatorController::class, 'updateAvatar'])->middleware('throttle:10,1,avatar_upload');

    Route::prefix('creator')->controller(CreatorController::class)->group(function (): void {
        Route::get('me', 'me')->middleware(CheckAbilities::class.':creator:read');
        Route::get('donations', 'donations')->middleware(CheckAbilities::class.':creator:read');
        Route::get('analytics', 'analytics')->middleware(CheckAbilities::class.':creator:read');
        Route::get('wallet', 'wallet')->middleware(CheckAbilities::class.':creator:read');
        Route::patch('profile', 'updateProfile')->middleware(CheckAbilities::class.':creator:read');
        Route::post('profile/avatar', 'updateAvatar')->middleware([CheckAbilities::class.':creator:read', 'throttle:10,1,avatar_upload']);
        Route::patch('settings', 'updateSettings')->middleware(CheckAbilities::class.':creator:read');
        Route::patch('password', 'updatePassword')->middleware([CheckAbilities::class.':creator:read', 'throttle:5,1,password_change']);
        Route::get('payouts', 'payouts')->middleware(CheckAbilities::class.':creator:payout');
        Route::post('payouts', 'requestPayout')->middleware([CheckAbilities::class.':creator:payout', 'throttle:5,1,payout_create']);
        Route::get('overlay/queue', 'overlayQueue')->middleware(CheckAbilities::class.':creator:overlay');
        Route::post('overlay/skip', 'skip')->middleware(CheckAbilities::class.':creator:overlay');
        Route::post('overlay/pause', fn (Request $r, CreatorController $c) => $c->updateControlState($r, 'pause'))->middleware(CheckAbilities::class.':creator:overlay');
        Route::post('overlay/resume', fn (Request $r, CreatorController $c) => $c->updateControlState($r, 'resume'))->middleware(CheckAbilities::class.':creator:overlay');
        Route::post('overlay/stop', fn (Request $r, CreatorController $c) => $c->updateControlState($r, 'stop'))->middleware(CheckAbilities::class.':creator:overlay');
        Route::post('overlay/mute', fn (Request $r, CreatorController $c) => $c->updateControlState($r, 'mute'))->middleware(CheckAbilities::class.':creator:overlay');
        Route::post('overlay/unmute', fn (Request $r, CreatorController $c) => $c->updateControlState($r, 'unmute'))->middleware(CheckAbilities::class.':creator:overlay');
        Route::post('overlay/clear-queue', 'clearOverlayQueue')->middleware(CheckAbilities::class.':creator:overlay');
        Route::post('overlay/replay-last', 'replayLast')->middleware(CheckAbilities::class.':creator:overlay');
        Route::post('overlay/queue/{publicId}/priority', 'setQueuePriority')->middleware(CheckAbilities::class.':creator:overlay');
        Route::post('overlay/queue/{publicId}/hold', 'toggleQueueHold')->middleware(CheckAbilities::class.':creator:overlay');
        Route::delete('overlay/queue/{publicId}', 'removeFromQueue')->middleware(CheckAbilities::class.':creator:overlay');
        Route::patch('overlay/preferences', 'updateAlertPreferences')->middleware(CheckAbilities::class.':creator:overlay');
        Route::post('overlay/replay/{id}', 'replay')->middleware(CheckAbilities::class.':creator:overlay');
        Route::post('overlay/regenerate-token', 'regenerate')->middleware([
            CheckAbilities::class.':creator:overlay',
            'throttle:3,1,creator_overlay_regenerate',
        ]);
        Route::get('overlay/settings', 'overlaySettings')->middleware(CheckAbilities::class.':creator:overlay');
        Route::patch('overlay/settings', 'updateOverlaySettings')->middleware(CheckAbilities::class.':creator:overlay');
        Route::post('overlay/test-alert', 'testOverlayAlert')->middleware([
            CheckAbilities::class.':creator:overlay',
            'throttle:3,1,creator_overlay_test_alert',
        ]);
        Route::post('overlay/test-tts', 'testOverlayTts')->middleware([
            CheckAbilities::class.':creator:overlay',
            'throttle:5,1,creator_overlay_test_tts',
        ]);
        Route::get('tts/preview', 'previewTts')->middleware([
            CheckAbilities::class.':creator:overlay',
            'throttle:10,1,creator_tts_preview',
        ]);
        Route::post('overlay/test-media', 'testOverlayMedia')->middleware([
            CheckAbilities::class.':creator:overlay',
            'throttle:5,1,creator_overlay_test_media',
        ]);
    });

    // Customer Service (CS) multimedia tickets & chat
    Route::prefix('cs')->controller(SupportController::class)->group(function (): void {
        Route::get('tickets', 'index');
        Route::post('tickets', 'store')->middleware('throttle:10,1,cs_ticket_create');
        Route::get('tickets/{id}', 'show')->whereNumber('id');
        Route::post('tickets/{id}/messages', 'reply')->whereNumber('id')->middleware('throttle:20,1,cs_ticket_reply');
    });

    // Admin platform monitoring endpoints
    Route::prefix('admin')->middleware(EnsureUserIsAdmin::class)->controller(AdminDashboardController::class)->group(function (): void {
        Route::get('overview', 'overview');
        Route::get('transactions', 'transactions');
        Route::get('transactions/export', 'exportTransactions');
        Route::get('payouts/export', 'exportPayouts');
        Route::get('users', 'users');
    });

    // Admin Customer Service endpoints
    Route::prefix('admin/cs')->controller(SupportController::class)->group(function (): void {
        Route::get('tickets', 'adminIndex');
        Route::patch('tickets/{id}/status', 'adminUpdateStatus')->whereNumber('id');
    });

    // Admin payout approval endpoints
    Route::prefix('admin/payouts')->middleware(CheckAbilities::class.':admin:payout')->controller(AdminPayoutController::class)->group(function (): void {
        Route::get('/', 'index');
        Route::post('{id}/approve', 'approve');
        Route::post('{id}/pay', 'markPaid');
        Route::post('{id}/reject', 'reject');
    });
});
