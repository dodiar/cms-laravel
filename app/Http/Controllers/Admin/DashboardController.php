<?php

namespace App\Http\Controllers\Admin;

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
        $user = $request->user();

        $stats = [
            'posts' => Post::query()->visibleTo($user)->count(),
            'pages' => Page::query()->visibleTo($user)->count(),
            'media' => Media::query()->visibleTo($user)->count(),
        ];

        if ($user->can('viewAny', Category::class)) {
            $stats['categories'] = Category::query()->count();
            $stats['tags'] = Tag::query()->count();
        }

        if ($user->can('viewAny', User::class)) {
            $stats['users'] = User::query()->count();
        }

        return view('admin.dashboard', [
            'user' => $user,
            'stats' => $stats,
        ]);
    }
}
