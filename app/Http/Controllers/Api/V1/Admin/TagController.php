<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tag\StoreTagRequest;
use App\Http\Requests\Tag\UpdateTagRequest;
use App\Http\Resources\TagResource;
use App\Models\Tag;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TagController extends Controller
{
    /**
     * List active or trashed tags for admin/editor management.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Tag::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $query = $request->boolean('trash')
            ? Tag::onlyTrashed()
            : Tag::query();

        $tags = $query
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        return TagResource::collection($tags);
    }

    /**
     * Create a new tag.
     */
    public function store(StoreTagRequest $request): JsonResponse
    {
        Gate::authorize('create', Tag::class);

        try {
            $tag = Tag::create($request->validated());
        } catch (QueryException $exception) {
            $this->rethrowUnlessSlugUniqueViolation($exception);
        }

        return TagResource::make($tag)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show an active tag.
     */
    public function show(int $id): TagResource
    {
        Gate::authorize('viewAny', Tag::class);

        $tag = Tag::findOrFail($id);

        Gate::authorize('view', $tag);

        return TagResource::make($tag);
    }

    /**
     * Update an active tag.
     */
    public function update(UpdateTagRequest $request, int $id): TagResource
    {
        $tag = Tag::findOrFail($id);

        Gate::authorize('update', $tag);

        try {
            $tag->update($request->validated());
        } catch (QueryException $exception) {
            $this->rethrowUnlessSlugUniqueViolation($exception);
        }

        return TagResource::make($tag->fresh());
    }

    /**
     * Soft delete an active tag.
     */
    public function destroy(int $id): Response
    {
        Gate::authorize('viewAny', Tag::class);

        $tag = Tag::findOrFail($id);

        Gate::authorize('delete', $tag);

        $tag->delete();

        return response()->noContent();
    }

    /**
     * Restore a soft-deleted tag from trash.
     */
    public function restore(int $id): TagResource
    {
        Gate::authorize('viewAny', Tag::class);

        $tag = Tag::onlyTrashed()->findOrFail($id);

        Gate::authorize('restore', $tag);

        $tag->restore();

        return TagResource::make($tag->fresh());
    }

    /**
     * Convert concurrent slug unique constraint violations into a 422 validation error.
     */
    private function rethrowUnlessSlugUniqueViolation(QueryException $exception): never
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = $exception->errorInfo[1] ?? null;

        if ($sqlState === '23000' && $driverCode === 1062 && str_contains($exception->getMessage(), 'tags_slug_unique')) {
            throw ValidationException::withMessages([
                'slug' => [__('validation.unique', ['attribute' => 'slug'])],
            ]);
        }

        throw $exception;
    }
}
