<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Post\StorePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\ContentPublicationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PostController extends Controller
{
    /**
     * Display a paginated list of active or trashed posts visible to the user.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Post::class);

        /** @var User $user */
        $user = $request->user();
        $isTrash = $request->boolean('trash');

        $query = $isTrash
            ? Post::onlyTrashed()
            : Post::query();

        $query->visibleTo($user)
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

        $rawStatus = $request->query('status');
        $status = is_string($rawStatus) && in_array($rawStatus, ContentStatus::values(), true)
            ? $rawStatus
            : '';
        if ($status !== '') {
            $query->where('status', $status);
        }

        $posts = $query
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.posts.index', [
            'posts' => $posts,
            'isTrash' => $isTrash,
            'search' => $search,
            'status' => $status,
            'activeCount' => Post::query()->visibleTo($user)->count(),
            'trashCount' => Post::onlyTrashed()->visibleTo($user)->count(),
        ]);
    }

    /**
     * Show the form for creating a new draft post.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Post::class);

        /** @var User $user */
        $user = $request->user();

        return view('admin.posts.create', [
            'post' => new Post(['status' => ContentStatus::Draft]),
            ...$this->formOptions($user),
        ]);
    }

    /**
     * Store a newly created draft post.
     */
    public function store(StorePostRequest $request): RedirectResponse
    {
        Gate::authorize('create', Post::class);

        $validated = $request->validated();
        $tagIds = $validated['tag_ids'] ?? [];
        $attributes = Arr::only($validated, [
            'title',
            'slug',
            'excerpt',
            'body',
            'category_id',
            'cover_media_id',
        ]);

        try {
            $post = DB::transaction(function () use ($attributes, $tagIds, $request): Post {
                $post = Post::create([
                    ...$attributes,
                    'author_id' => $request->user()->id,
                    'status' => ContentStatus::Draft,
                    'published_at' => null,
                ]);

                if ($tagIds !== []) {
                    $post->tags()->sync($tagIds);
                }

                return $post;
            });
        } catch (QueryException $exception) {
            $this->rethrowUnlessSlugUniqueViolation($exception);
        }

        return redirect()
            ->route('admin.posts.edit', ['id' => $post->id])
            ->with('status', 'Artikel draft berhasil dibuat.');
    }

    /**
     * Show the form for editing an existing active post.
     */
    public function edit(Request $request, int $id): View
    {
        Gate::authorize('viewAny', Post::class);

        $post = Post::with([
            'tags',
            'category' => fn ($query) => $query->withTrashed(),
            'coverMedia' => fn ($query) => $query->withTrashed(),
        ])->findOrFail($id);

        Gate::authorize('view', $post);
        Gate::authorize('update', $post);

        /** @var User $user */
        $user = $request->user();

        return view('admin.posts.edit', [
            'post' => $post,
            ...$this->formOptions($user, $post),
        ]);
    }

    /**
     * Update an existing active post, optionally publishing or unpublishing in the same submission.
     */
    public function update(UpdatePostRequest $request, int $id, ContentPublicationService $publicationService): RedirectResponse
    {
        $post = Post::findOrFail($id);

        Gate::authorize('update', $post);

        $validated = $request->validated();
        $attributes = Arr::only($validated, [
            'title',
            'slug',
            'excerpt',
            'body',
            'category_id',
            'cover_media_id',
        ]);

        try {
            DB::transaction(function () use ($id, $attributes, $validated): void {
                $lockedPost = Post::lockForUpdate()->findOrFail($id);

                $body = $attributes['body'] ?? null;
                if ($lockedPost->status === ContentStatus::Published && (! is_string($body) || trim($body) === '')) {
                    throw ValidationException::withMessages([
                        'body' => ['Isi artikel wajib diisi untuk artikel yang sudah dipublikasikan.'],
                    ]);
                }

                $lockedPost->update($attributes);

                $trashedTagIds = DB::table('post_tag')
                    ->join('tags', 'tags.id', '=', 'post_tag.tag_id')
                    ->where('post_tag.post_id', $lockedPost->id)
                    ->whereNotNull('tags.deleted_at')
                    ->pluck('tags.id')
                    ->all();

                $nextTagIds = array_values(array_unique([
                    ...($validated['tag_ids'] ?? []),
                    ...$trashedTagIds,
                ]));

                $lockedPost->tags()->sync($nextTagIds);
            });
        } catch (QueryException $exception) {
            $this->rethrowUnlessSlugUniqueViolation($exception);
        }

        $intent = $request->input('intent');
        if ($intent === 'publish') {
            Gate::authorize('publish', $post);
            $publicationService->publish($post);

            return redirect()
                ->route('admin.posts.edit', ['id' => $post->id])
                ->with('status', 'Artikel berhasil disimpan dan dipublikasikan.');
        }

        if ($intent === 'unpublish') {
            Gate::authorize('publish', $post);
            $publicationService->unpublish($post);

            return redirect()
                ->route('admin.posts.edit', ['id' => $post->id])
                ->with('status', 'Artikel berhasil disimpan dan dikembalikan ke draft.');
        }

        return redirect()
            ->route('admin.posts.edit', ['id' => $post->id])
            ->with('status', 'Artikel berhasil diperbarui.');
    }

    /**
     * Publish an active post.
     */
    public function publish(int $id, ContentPublicationService $publicationService): RedirectResponse
    {
        Gate::authorize('viewAny', Post::class);

        $post = Post::findOrFail($id);

        Gate::authorize('publish', $post);

        $publicationService->publish($post);

        return back()->with('status', 'Artikel berhasil dipublikasikan.');
    }

    /**
     * Unpublish an active post back to draft.
     */
    public function unpublish(int $id, ContentPublicationService $publicationService): RedirectResponse
    {
        Gate::authorize('viewAny', Post::class);

        $post = Post::findOrFail($id);

        Gate::authorize('publish', $post);

        $publicationService->unpublish($post);

        return back()->with('status', 'Artikel berhasil dikembalikan ke draft.');
    }

    /**
     * Soft delete an active post.
     */
    public function destroy(int $id): RedirectResponse
    {
        Gate::authorize('viewAny', Post::class);

        $post = Post::findOrFail($id);

        Gate::authorize('delete', $post);

        $post->delete();

        return redirect()
            ->route('admin.posts.index')
            ->with('status', 'Artikel berhasil dipindahkan ke trash.');
    }

    /**
     * Restore a soft-deleted post from trash.
     */
    public function restore(int $id): RedirectResponse
    {
        Gate::authorize('viewAny', Post::class);

        $post = Post::onlyTrashed()->findOrFail($id);

        Gate::authorize('restore', $post);

        $post->restore();

        return redirect()
            ->route('admin.posts.index', ['trash' => 1])
            ->with('status', 'Artikel berhasil dipulihkan dari trash.');
    }

    /**
     * Load active categories, tags, and permitted media options for post forms.
     *
     * @return array{
     *     categories: Collection<int, Category>,
     *     tags: Collection<int, Tag>,
     *     mediaItems: Collection<int, Media>
     * }
     */
    private function formOptions(User $user, ?Post $post = null): array
    {
        $mediaItems = Media::query()
            ->visibleTo($user)
            ->orderByDesc('id')
            ->get();

        if ($post?->coverMedia !== null && ! $post->coverMedia->trashed() && ! $mediaItems->contains('id', $post->coverMedia->id)) {
            $mediaItems->prepend($post->coverMedia);
        }

        return [
            'categories' => Category::query()->orderBy('name')->get(),
            'tags' => Tag::query()->orderBy('name')->get(),
            'mediaItems' => $mediaItems,
        ];
    }

    /**
     * Convert concurrent slug unique constraint violations into a 422 validation error.
     */
    private function rethrowUnlessSlugUniqueViolation(QueryException $exception): never
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = $exception->errorInfo[1] ?? null;

        if ($sqlState === '23000' && $driverCode === 1062 && str_contains($exception->getMessage(), 'posts_slug_unique')) {
            throw ValidationException::withMessages([
                'slug' => [__('validation.unique', ['attribute' => 'slug'])],
            ]);
        }

        throw $exception;
    }
}
