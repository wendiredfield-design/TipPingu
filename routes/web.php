<?php

declare(strict_types=1);

use App\Models\Creator;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('u/{username}', fn (string $username) => view('donate', ['creator' => Creator::where('username', $username)->firstOrFail()]));
Route::get('overlay/{token}', fn (string $token) => response()
    ->view('overlay', ['creator' => Creator::where('overlay_token', $token)->firstOrFail()])
    ->header('Cache-Control', 'no-store, private'))
    ->whereUuid('token');
Route::view('dashboard', 'dashboard');
