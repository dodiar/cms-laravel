<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\PostController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])
    ->name('public.home');

Route::get('/artikel', [PostController::class, 'index'])
    ->name('public.posts.index');

Route::get('/artikel/{slug}', [PostController::class, 'show'])
    ->name('public.posts.show');

Route::get('/halaman', [PageController::class, 'index'])
    ->name('public.pages.index');

Route::get('/halaman/{slug}', [PageController::class, 'show'])
    ->name('public.pages.show');

Route::prefix('admin')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLoginForm'])
            ->name('admin.login');
        Route::post('/login', [AdminAuthController::class, 'login'])
            ->middleware('throttle:auth-login')
            ->name('admin.login.store');
    });

    Route::middleware('auth:web')->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])
            ->name('admin.logout');

        Route::middleware('active')->group(function () {
            Route::get('/', [AdminDashboardController::class, 'index'])
                ->name('admin.dashboard');
        });
    });
});
