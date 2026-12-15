<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:auth-login')
        ->name('api.v1.auth.login');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('/me', [AuthController::class, 'me'])
            ->name('api.v1.auth.me');
        Route::post('/logout', [AuthController::class, 'logout'])
            ->name('api.v1.auth.logout');
    });
});
