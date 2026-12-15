<?php

use App\Http\Controllers\Api\V1\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use Illuminate\Support\Facades\Route;

Route::get('/categories', [CategoryController::class, 'index'])
    ->name('api.v1.categories.index');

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

Route::prefix('admin')
    ->middleware(['auth:sanctum', 'active'])
    ->group(function () {
        Route::get('/categories', [AdminCategoryController::class, 'index'])
            ->name('api.v1.admin.categories.index');
        Route::post('/categories', [AdminCategoryController::class, 'store'])
            ->name('api.v1.admin.categories.store');
        Route::get('/categories/{id}', [AdminCategoryController::class, 'show'])
            ->whereNumber('id')
            ->name('api.v1.admin.categories.show');
        Route::put('/categories/{id}', [AdminCategoryController::class, 'update'])
            ->whereNumber('id')
            ->name('api.v1.admin.categories.update');
        Route::delete('/categories/{id}', [AdminCategoryController::class, 'destroy'])
            ->whereNumber('id')
            ->name('api.v1.admin.categories.destroy');
        Route::post('/categories/{id}/restore', [AdminCategoryController::class, 'restore'])
            ->whereNumber('id')
            ->name('api.v1.admin.categories.restore');
    });
