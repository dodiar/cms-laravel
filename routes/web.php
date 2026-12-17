<?php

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
