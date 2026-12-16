<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicPageResource;
use App\Models\Page;

class PageController extends Controller
{
    /**
     * Show a single published page by slug.
     */
    public function show(string $slug): PublicPageResource
    {
        $page = Page::query()
            ->published()
            ->with('author')
            ->where('slug', $slug)
            ->firstOrFail();

        return PublicPageResource::make($page);
    }
}
