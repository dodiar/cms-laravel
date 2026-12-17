<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostController extends Controller
{
    /**
     * Display paginated published posts with search, category, and tag filters.
     */
    public function index(Request $request): View
    {
        $perPage = min(max($request->integer('per_page', 9), 1), 50);

        $rawSearch = $request->query('search', $request->query('q'));
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        $rawCategory = $request->query('category');
        $categorySlug = is_string($rawCategory) ? trim($rawCategory) : '';

        $rawTag = $request->query('tag');
        $tagSlug = is_string($rawTag) ? trim($rawTag) : '';

        $query = Post::query()
            ->published()
            ->with(['author', 'category', 'coverMedia', 'tags']);

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function (Builder $builder) use ($escaped): void {
                $builder->where('title', 'like', "%{$escaped}%")
                    ->orWhere('slug', 'like', "%{$escaped}%")
                    ->orWhere('excerpt', 'like', "%{$escaped}%");
            });
        }

        if ($categorySlug !== '') {
            $query->whereHas('category', function (Builder $builder) use ($categorySlug): void {
                $builder->where('slug', $categorySlug);
            });
        }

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

        $categories = Category::query()
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $tags = Tag::query()
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return view('public.posts.index', [
            'posts' => $posts,
            'categories' => $categories,
            'tags' => $tags,
            'search' => $search,
            'categorySlug' => $categorySlug,
            'tagSlug' => $tagSlug,
        ]);
    }

    /**
     * Display a single published post by slug.
     */
    public function show(string $slug): View
    {
        $post = Post::query()
            ->published()
            ->with(['author', 'category', 'coverMedia', 'tags'])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('public.posts.show', [
            'post' => $post,
        ]);
    }
}
