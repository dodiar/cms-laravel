<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Post\StorePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Services\ContentPublicationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PostController extends Controller
{
    /**
     * List active or trashed posts visible to the authenticated user.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Post::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $query = $request->boolean('trash')
            ? Post::onlyTrashed()
            : Post::query();

        $query->visibleTo($request->user())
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

        $status = $request->query('status');
        if (is_string($status) && in_array($status, ContentStatus::values(), true)) {
            $query->where('status', $status);
        }

        $posts = $query
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return PostResource::collection($posts);
    }

    /**
     * Create a new draft post owned by the authenticated user.
     */
    public function store(StorePostRequest $request): JsonResponse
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

        $post->load(['author', 'category', 'coverMedia', 'tags']);

        return PostResource::make($post)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show an active post.
     */
    public function show(int $id): PostResource
    {
        Gate::authorize('viewAny', Post::class);

        $post = Post::with(['author', 'category', 'coverMedia', 'tags'])->findOrFail($id);

        Gate::authorize('view', $post);

        return PostResource::make($post);
    }

    /**
     * Update an active post without allowing client override of author, status, or timestamps.
     */
    public function update(UpdatePostRequest $request, int $id): PostResource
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

                if (array_key_exists('tag_ids', $validated)) {
                    $lockedPost->tags()->sync($validated['tag_ids'] ?? []);
                }
            });
        } catch (QueryException $exception) {
            $this->rethrowUnlessSlugUniqueViolation($exception);
        }

        return PostResource::make($post->fresh(['author', 'category', 'coverMedia', 'tags']));
    }

    /**
     * Soft delete an active post.
     */
    public function destroy(int $id): Response
    {
        Gate::authorize('viewAny', Post::class);

        $post = Post::findOrFail($id);

        Gate::authorize('delete', $post);

        $post->delete();

        return response()->noContent();
    }

    /**
     * Restore a soft-deleted post from trash.
     */
    public function restore(int $id): PostResource
    {
        Gate::authorize('viewAny', Post::class);

        $post = Post::onlyTrashed()->findOrFail($id);

        Gate::authorize('restore', $post);

        $post->restore();

        return PostResource::make($post->fresh(['author', 'category', 'coverMedia', 'tags']));
    }

    /**
     * Publish an active post.
     */
    public function publish(int $id, ContentPublicationService $publicationService): PostResource
    {
        Gate::authorize('viewAny', Post::class);

        $post = Post::findOrFail($id);

        Gate::authorize('publish', $post);

        $publicationService->publish($post);

        return PostResource::make($post->fresh(['author', 'category', 'coverMedia', 'tags']));
    }

    /**
     * Unpublish an active post back to draft.
     */
    public function unpublish(int $id, ContentPublicationService $publicationService): PostResource
    {
        Gate::authorize('viewAny', Post::class);

        $post = Post::findOrFail($id);

        Gate::authorize('publish', $post);

        $publicationService->unpublish($post);

        return PostResource::make($post->fresh(['author', 'category', 'coverMedia', 'tags']));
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
