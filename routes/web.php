<?php

declare(strict_types=1);

use App\Models\Creator;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('u/{username}', fn (string $username) => view('donate', ['creator' => Creator::where('username', $username)->firstOrFail()]));
Route::get('overlay/{token}', fn (string $token) => view('overlay', ['creator' => Creator::where('overlay_token', $token)->firstOrFail()]))->whereUuid('token');
Route::view('dashboard', 'dashboard');
