<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Page\StorePageRequest;
use App\Http\Requests\Page\UpdatePageRequest;
use App\Http\Resources\PageResource;
use App\Models\Page;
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

class PageController extends Controller
{
    /**
     * List active or trashed pages visible to the authenticated user.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Page::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $query = $request->boolean('trash')
            ? Page::onlyTrashed()
            : Page::query();

        $query->visibleTo($request->user())
            ->with('author');

        $rawSearch = $request->query('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function (Builder $builder) use ($escaped): void {
                $builder->where('title', 'like', "%{$escaped}%")
                    ->orWhere('slug', 'like', "%{$escaped}%");
            });
        }

        $status = $request->query('status');
        if (is_string($status) && in_array($status, ContentStatus::values(), true)) {
            $query->where('status', $status);
        }

        $pages = $query
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return PageResource::collection($pages);
    }

    /**
     * Create a new draft page owned by the authenticated user.
     */
    public function store(StorePageRequest $request): JsonResponse
    {
        Gate::authorize('create', Page::class);

        $attributes = Arr::only($request->validated(), [
            'title',
            'slug',
            'body',
        ]);

        try {
            $page = Page::create([
                ...$attributes,
                'author_id' => $request->user()->id,
                'status' => ContentStatus::Draft,
                'published_at' => null,
            ]);
        } catch (QueryException $exception) {
            $this->rethrowUnlessSlugUniqueViolation($exception);
        }

        $page->load('author');

        return PageResource::make($page)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show an active page.
     */
    public function show(int $id): PageResource
    {
        Gate::authorize('viewAny', Page::class);

        $page = Page::with('author')->findOrFail($id);

        Gate::authorize('view', $page);

        return PageResource::make($page);
    }

    /**
     * Update an active page without allowing client override of author, status, or timestamps.
     */
    public function update(UpdatePageRequest $request, int $id): PageResource
    {
        $page = Page::findOrFail($id);

        Gate::authorize('update', $page);

        $attributes = Arr::only($request->validated(), [
            'title',
            'slug',
            'body',
        ]);

        try {
            DB::transaction(function () use ($id, $attributes): void {
                $lockedPage = Page::lockForUpdate()->findOrFail($id);

                $body = $attributes['body'] ?? null;
                if ($lockedPage->status === ContentStatus::Published && (! is_string($body) || trim($body) === '')) {
                    throw ValidationException::withMessages([
                        'body' => ['Isi halaman wajib diisi untuk halaman yang sudah dipublikasikan.'],
                    ]);
                }

                $lockedPage->update($attributes);
            });
        } catch (QueryException $exception) {
            $this->rethrowUnlessSlugUniqueViolation($exception);
        }

        return PageResource::make($page->fresh('author'));
    }

    /**
     * Soft delete an active page.
     */
    public function destroy(int $id): Response
    {
        Gate::authorize('viewAny', Page::class);

        $page = Page::findOrFail($id);

        Gate::authorize('delete', $page);

        $page->delete();

        return response()->noContent();
    }

    /**
     * Restore a soft-deleted page from trash.
     */
    public function restore(int $id): PageResource
    {
        Gate::authorize('viewAny', Page::class);

        $page = Page::onlyTrashed()->findOrFail($id);

        Gate::authorize('restore', $page);

        $page->restore();

        return PageResource::make($page->fresh('author'));
    }

    /**
     * Publish an active page.
     */
    public function publish(int $id, ContentPublicationService $publicationService): PageResource
    {
        Gate::authorize('viewAny', Page::class);

        $page = Page::findOrFail($id);

        Gate::authorize('publish', $page);

        $publicationService->publish($page);

        return PageResource::make($page->fresh('author'));
    }

    /**
     * Unpublish an active page back to draft.
     */
    public function unpublish(int $id, ContentPublicationService $publicationService): PageResource
    {
        Gate::authorize('viewAny', Page::class);

        $page = Page::findOrFail($id);

        Gate::authorize('publish', $page);

        $publicationService->unpublish($page);

        return PageResource::make($page->fresh('author'));
    }

    /**
     * Convert concurrent slug unique constraint violations into a 422 validation error.
     */
    private function rethrowUnlessSlugUniqueViolation(QueryException $exception): never
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = $exception->errorInfo[1] ?? null;

        if ($sqlState === '23000' && $driverCode === 1062 && str_contains($exception->getMessage(), 'pages_slug_unique')) {
            throw ValidationException::withMessages([
                'slug' => [__('validation.unique', ['attribute' => 'slug'])],
            ]);
        }

        throw $exception;
    }
}
