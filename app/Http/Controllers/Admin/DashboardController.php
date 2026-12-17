<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the admin dashboard summary scoped to the authenticated user's role.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $posts = $this->contentSummary(Post::class, $user);
        $pages = $this->contentSummary(Page::class, $user);
        $media = [
            'active' => Media::query()->visibleTo($user)->count(),
            'trash' => Media::onlyTrashed()->visibleTo($user)->count(),
        ];

        $stats = [
            'posts' => $posts,
            'pages' => $pages,
            'media' => $media,
        ];

        if ($user->can('viewAny', Category::class)) {
            $stats['categories'] = [
                'active' => Category::query()->count(),
                'trash' => Category::onlyTrashed()->count(),
            ];
        }

        if ($user->can('viewAny', Tag::class)) {
            $stats['tags'] = [
                'active' => Tag::query()->count(),
                'trash' => Tag::onlyTrashed()->count(),
            ];
        }

        if ($user->can('viewAny', User::class)) {
            $stats['users'] = [
                'total' => User::query()->count(),
                'active' => User::query()->where('is_active', true)->count(),
                'inactive' => User::query()->where('is_active', false)->count(),
            ];
        }

        $hasAnyContent = ($posts['active'] + $posts['trash'] + $pages['active'] + $pages['trash'] + $media['active'] + $media['trash']) > 0;

        return view('admin.dashboard', [
            'user' => $user,
            'stats' => $stats,
            'hasAnyContent' => $hasAnyContent,
        ]);
    }

    /**
     * Compute active, draft, published, and trashed counts visible to the user.
     *
     * @param  class-string<Post|Page>  $modelClass
     * @return array{active: int, draft: int, published: int, trash: int}
     */
    private function contentSummary(string $modelClass, User $user): array
    {
        $baseQuery = $modelClass::query()->visibleTo($user);

        return [
            'active' => (clone $baseQuery)->count(),
            'draft' => (clone $baseQuery)->where('status', ContentStatus::Draft)->count(),
            'published' => (clone $baseQuery)->where('status', ContentStatus::Published)->count(),
            'trash' => $modelClass::onlyTrashed()->visibleTo($user)->count(),
        ];
    }
}
