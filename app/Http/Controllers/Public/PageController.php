<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\View\View;

class PageController extends Controller
{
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
