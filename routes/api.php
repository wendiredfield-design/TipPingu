<?php

declare(strict_types=1);

use App\Http\Controllers\CreatorController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\OverlayController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('donations', [DonationController::class, 'store'])->middleware('throttle:10,1');
Route::post('webhooks/midtrans', [DonationController::class, 'webhook']);
Route::post('login', [CreatorController::class, 'login'])->middleware('throttle:5,1');
Route::get('overlay/{token}/pending', [OverlayController::class, 'pending']);
Route::post('overlay/{token}/ack/{id}', [OverlayController::class, 'ack']);

Route::middleware('auth:sanctum')->prefix('creator')->controller(CreatorController::class)->group(function (): void {
    Route::get('donations', 'donations');
    Route::post('overlay/skip', 'skip');
    Route::post('overlay/replay/{id}', 'replay');
    Route::post('overlay/regenerate-token', 'regenerate');
});
