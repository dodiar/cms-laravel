<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    /**
     * Display a paginated list of published static pages.
     */
    public function index(Request $request): View
    {
        $perPage = min(max($request->integer('per_page', 12), 1), 50);

        $pages = Page::query()
            ->published()
            ->with('author')
            ->orderBy('title')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('public.pages.index', [
            'pages' => $pages,
        ]);
    }

    /**
     * Display a single published static page by slug.
     */
    public function show(string $slug): View
    {
        $page = Page::query()
            ->published()
            ->with('author')
            ->where('slug', $slug)
            ->firstOrFail();

        return view('public.pages.show', [
            'page' => $page,
        ]);
    }
}
