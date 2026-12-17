<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Display the public home page with latest published posts and active categories.
     */
    public function index(): View
    {
        $posts = Post::query()
            ->published()
            ->with(['author', 'category', 'coverMedia'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $categories = Category::query()
            ->orderBy('name')
            ->orderBy('id')
            ->limit(12)
            ->get();

        $pages = Page::query()
            ->published()
            ->orderBy('title')
            ->orderBy('id')
            ->limit(6)
            ->get();

        return view('public.home', [
            'posts' => $posts,
            'categories' => $categories,
            'pages' => $pages,
        ]);
    }
}
