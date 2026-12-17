<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MediaController as AdminMediaController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Admin\TagController as AdminTagController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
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

            Route::prefix('posts')->name('admin.posts.')->group(function () {
                Route::get('/', [AdminPostController::class, 'index'])
                    ->name('index');
                Route::get('/create', [AdminPostController::class, 'create'])
                    ->name('create');
                Route::post('/', [AdminPostController::class, 'store'])
                    ->name('store');
                Route::get('/{id}/edit', [AdminPostController::class, 'edit'])
                    ->whereNumber('id')
                    ->name('edit');
                Route::put('/{id}', [AdminPostController::class, 'update'])
                    ->whereNumber('id')
                    ->name('update');
                Route::delete('/{id}', [AdminPostController::class, 'destroy'])
                    ->whereNumber('id')
                    ->name('destroy');
                Route::post('/{id}/publish', [AdminPostController::class, 'publish'])
                    ->whereNumber('id')
                    ->name('publish');
                Route::post('/{id}/unpublish', [AdminPostController::class, 'unpublish'])
                    ->whereNumber('id')
                    ->name('unpublish');
                Route::post('/{id}/restore', [AdminPostController::class, 'restore'])
                    ->whereNumber('id')
                    ->name('restore');
            });

            Route::prefix('pages')->name('admin.pages.')->group(function () {
                Route::get('/', [AdminPageController::class, 'index'])
                    ->name('index');
                Route::get('/create', [AdminPageController::class, 'create'])
                    ->name('create');
                Route::post('/', [AdminPageController::class, 'store'])
                    ->name('store');
                Route::get('/{id}/edit', [AdminPageController::class, 'edit'])
                    ->whereNumber('id')
                    ->name('edit');
                Route::put('/{id}', [AdminPageController::class, 'update'])
                    ->whereNumber('id')
                    ->name('update');
                Route::delete('/{id}', [AdminPageController::class, 'destroy'])
                    ->whereNumber('id')
                    ->name('destroy');
                Route::post('/{id}/publish', [AdminPageController::class, 'publish'])
                    ->whereNumber('id')
                    ->name('publish');
                Route::post('/{id}/unpublish', [AdminPageController::class, 'unpublish'])
                    ->whereNumber('id')
                    ->name('unpublish');
                Route::post('/{id}/restore', [AdminPageController::class, 'restore'])
                    ->whereNumber('id')
                    ->name('restore');
            });

            Route::prefix('categories')->name('admin.categories.')->group(function () {
                Route::get('/', [AdminCategoryController::class, 'index'])
                    ->name('index');
                Route::get('/create', [AdminCategoryController::class, 'create'])
                    ->name('create');
                Route::post('/', [AdminCategoryController::class, 'store'])
                    ->name('store');
                Route::get('/{id}/edit', [AdminCategoryController::class, 'edit'])
                    ->whereNumber('id')
                    ->name('edit');
                Route::put('/{id}', [AdminCategoryController::class, 'update'])
                    ->whereNumber('id')
                    ->name('update');
                Route::delete('/{id}', [AdminCategoryController::class, 'destroy'])
                    ->whereNumber('id')
                    ->name('destroy');
                Route::post('/{id}/restore', [AdminCategoryController::class, 'restore'])
                    ->whereNumber('id')
                    ->name('restore');
            });

            Route::prefix('tags')->name('admin.tags.')->group(function () {
                Route::get('/', [AdminTagController::class, 'index'])
                    ->name('index');
                Route::get('/create', [AdminTagController::class, 'create'])
                    ->name('create');
                Route::post('/', [AdminTagController::class, 'store'])
                    ->name('store');
                Route::get('/{id}/edit', [AdminTagController::class, 'edit'])
                    ->whereNumber('id')
                    ->name('edit');
                Route::put('/{id}', [AdminTagController::class, 'update'])
                    ->whereNumber('id')
                    ->name('update');
                Route::delete('/{id}', [AdminTagController::class, 'destroy'])
                    ->whereNumber('id')
                    ->name('destroy');
                Route::post('/{id}/restore', [AdminTagController::class, 'restore'])
                    ->whereNumber('id')
                    ->name('restore');
            });

            Route::prefix('media')->name('admin.media.')->group(function () {
                Route::get('/', [AdminMediaController::class, 'index'])
                    ->name('index');
                Route::post('/', [AdminMediaController::class, 'store'])
                    ->name('store');
                Route::get('/{id}/file', [AdminMediaController::class, 'file'])
                    ->whereNumber('id')
                    ->name('file');
                Route::delete('/{id}', [AdminMediaController::class, 'destroy'])
                    ->whereNumber('id')
                    ->name('destroy');
                Route::post('/{id}/restore', [AdminMediaController::class, 'restore'])
                    ->whereNumber('id')
                    ->name('restore');
            });

            Route::prefix('users')->name('admin.users.')->group(function () {
                Route::get('/', [AdminUserController::class, 'index'])
                    ->name('index');
                Route::get('/create', [AdminUserController::class, 'create'])
                    ->name('create');
                Route::post('/', [AdminUserController::class, 'store'])
                    ->name('store');
                Route::get('/{id}/edit', [AdminUserController::class, 'edit'])
                    ->whereNumber('id')
                    ->name('edit');
                Route::put('/{id}', [AdminUserController::class, 'update'])
                    ->whereNumber('id')
                    ->name('update');
            });
        });
    });
});
