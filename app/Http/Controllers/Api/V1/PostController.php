<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicPostResource;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PostController extends Controller
{
    /**
     * List published posts with search, category, tag, and per_page (1-50) filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 50);

        $query = Post::query()
            ->published()
            ->with(['author', 'category', 'coverMedia', 'tags']);

        $rawSearch = $request->query('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function (Builder $builder) use ($escaped): void {
                $builder->where('title', 'like', "%{$escaped}%")
                    ->orWhere('slug', 'like', "%{$escaped}%")
                    ->orWhere('excerpt', 'like', "%{$escaped}%");
            });
        }

        $rawCategory = $request->query('category');
        $categorySlug = is_string($rawCategory) ? trim($rawCategory) : '';
        if ($categorySlug !== '') {
            $query->whereHas('category', function (Builder $builder) use ($categorySlug): void {
                $builder->where('slug', $categorySlug);
            });
        }

        $rawTag = $request->query('tag');
        $tagSlug = is_string($rawTag) ? trim($rawTag) : '';
        if ($tagSlug !== '') {
            $query->whereHas('tags', function (Builder $builder) use ($tagSlug): void {
                $builder->where('slug', $tagSlug);
            });
        }

        $posts = $query
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return PublicPostResource::collection($posts);
    }

    /**
     * Show a single published post by slug.
     */
    public function show(string $slug): PublicPostResource
    {
        $post = Post::query()
            ->published()
            ->with(['author', 'category', 'coverMedia', 'tags'])
            ->where('slug', $slug)
            ->firstOrFail();

        return PublicPostResource::make($post);
    }
}
