<?php

use App\Http\Controllers\Api\V1\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\V1\Admin\MediaController as AdminMediaController;
use App\Http\Controllers\Api\V1\Admin\PageController as AdminPageController;
use App\Http\Controllers\Api\V1\Admin\PostController as AdminPostController;
use App\Http\Controllers\Api\V1\Admin\TagController as AdminTagController;
use App\Http\Controllers\Api\V1\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\MediaController;
use App\Http\Controllers\Api\V1\PageController;
use App\Http\Controllers\Api\V1\PostController;
use App\Http\Controllers\Api\V1\TagController;
use Illuminate\Support\Facades\Route;

Route::get('/categories', [CategoryController::class, 'index'])
    ->name('api.v1.categories.index');
Route::get('/tags', [TagController::class, 'index'])
    ->name('api.v1.tags.index');
Route::get('/posts', [PostController::class, 'index'])
    ->name('api.v1.posts.index');
Route::get('/posts/{slug}', [PostController::class, 'show'])
    ->name('api.v1.posts.show');
Route::get('/pages/{slug}', [PageController::class, 'show'])
    ->name('api.v1.pages.show');
Route::get('/media/{id}/file', [MediaController::class, 'show'])
    ->whereNumber('id')
    ->name('api.v1.media.file');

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

        Route::get('/tags', [AdminTagController::class, 'index'])
            ->name('api.v1.admin.tags.index');
        Route::post('/tags', [AdminTagController::class, 'store'])
            ->name('api.v1.admin.tags.store');
        Route::get('/tags/{id}', [AdminTagController::class, 'show'])
            ->whereNumber('id')
            ->name('api.v1.admin.tags.show');
        Route::put('/tags/{id}', [AdminTagController::class, 'update'])
            ->whereNumber('id')
            ->name('api.v1.admin.tags.update');
        Route::delete('/tags/{id}', [AdminTagController::class, 'destroy'])
            ->whereNumber('id')
            ->name('api.v1.admin.tags.destroy');
        Route::post('/tags/{id}/restore', [AdminTagController::class, 'restore'])
            ->whereNumber('id')
            ->name('api.v1.admin.tags.restore');

        Route::get('/media', [AdminMediaController::class, 'index'])
            ->name('api.v1.admin.media.index');
        Route::post('/media', [AdminMediaController::class, 'store'])
            ->name('api.v1.admin.media.store');
        Route::get('/media/{id}/file', [AdminMediaController::class, 'file'])
            ->whereNumber('id')
            ->name('api.v1.admin.media.file');
        Route::delete('/media/{id}', [AdminMediaController::class, 'destroy'])
            ->whereNumber('id')
            ->name('api.v1.admin.media.destroy');
        Route::post('/media/{id}/restore', [AdminMediaController::class, 'restore'])
            ->whereNumber('id')
            ->name('api.v1.admin.media.restore');

        Route::get('/posts', [AdminPostController::class, 'index'])
            ->name('api.v1.admin.posts.index');
        Route::post('/posts', [AdminPostController::class, 'store'])
            ->name('api.v1.admin.posts.store');
        Route::get('/posts/{id}', [AdminPostController::class, 'show'])
            ->whereNumber('id')
            ->name('api.v1.admin.posts.show');
        Route::put('/posts/{id}', [AdminPostController::class, 'update'])
            ->whereNumber('id')
            ->name('api.v1.admin.posts.update');
        Route::delete('/posts/{id}', [AdminPostController::class, 'destroy'])
            ->whereNumber('id')
            ->name('api.v1.admin.posts.destroy');
        Route::post('/posts/{id}/restore', [AdminPostController::class, 'restore'])
            ->whereNumber('id')
            ->name('api.v1.admin.posts.restore');
        Route::post('/posts/{id}/publish', [AdminPostController::class, 'publish'])
            ->whereNumber('id')
            ->name('api.v1.admin.posts.publish');
        Route::post('/posts/{id}/unpublish', [AdminPostController::class, 'unpublish'])
            ->whereNumber('id')
            ->name('api.v1.admin.posts.unpublish');

        Route::get('/pages', [AdminPageController::class, 'index'])
            ->name('api.v1.admin.pages.index');
        Route::post('/pages', [AdminPageController::class, 'store'])
            ->name('api.v1.admin.pages.store');
        Route::get('/pages/{id}', [AdminPageController::class, 'show'])
            ->whereNumber('id')
            ->name('api.v1.admin.pages.show');
        Route::put('/pages/{id}', [AdminPageController::class, 'update'])
            ->whereNumber('id')
            ->name('api.v1.admin.pages.update');
        Route::delete('/pages/{id}', [AdminPageController::class, 'destroy'])
            ->whereNumber('id')
            ->name('api.v1.admin.pages.destroy');
        Route::post('/pages/{id}/restore', [AdminPageController::class, 'restore'])
            ->whereNumber('id')
            ->name('api.v1.admin.pages.restore');
        Route::post('/pages/{id}/publish', [AdminPageController::class, 'publish'])
            ->whereNumber('id')
            ->name('api.v1.admin.pages.publish');
        Route::post('/pages/{id}/unpublish', [AdminPageController::class, 'unpublish'])
            ->whereNumber('id')
            ->name('api.v1.admin.pages.unpublish');

        Route::get('/users', [AdminUserController::class, 'index'])
            ->name('api.v1.admin.users.index');
        Route::post('/users', [AdminUserController::class, 'store'])
            ->name('api.v1.admin.users.store');
        Route::get('/users/{id}', [AdminUserController::class, 'show'])
            ->whereNumber('id')
            ->name('api.v1.admin.users.show');
        Route::put('/users/{id}', [AdminUserController::class, 'update'])
            ->whereNumber('id')
            ->name('api.v1.admin.users.update');
    });
