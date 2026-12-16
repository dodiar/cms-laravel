<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    /**
     * List active or trashed categories for admin/editor management.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Category::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $query = $request->boolean('trash')
            ? Category::onlyTrashed()
            : Category::query();

        $categories = $query
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        return CategoryResource::collection($categories);
    }

    /**
     * Create a new category.
     */
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        Gate::authorize('create', Category::class);

        try {
            $category = Category::create($request->validated());
        } catch (QueryException $exception) {
            $this->rethrowUnlessSlugUniqueViolation($exception);
        }

        return CategoryResource::make($category)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show an active category.
     */
    public function show(int $id): CategoryResource
    {
        Gate::authorize('viewAny', Category::class);

        $category = Category::findOrFail($id);

        Gate::authorize('view', $category);

        return CategoryResource::make($category);
    }

    /**
     * Update an active category.
     */
    public function update(UpdateCategoryRequest $request, int $id): CategoryResource
    {
        $category = Category::findOrFail($id);

        Gate::authorize('update', $category);

        try {
            $category->update($request->validated());
        } catch (QueryException $exception) {
            $this->rethrowUnlessSlugUniqueViolation($exception);
        }

        return CategoryResource::make($category->fresh());
    }

    /**
     * Soft delete an active category.
     */
    public function destroy(int $id): Response
    {
        Gate::authorize('viewAny', Category::class);

        $category = Category::findOrFail($id);

        Gate::authorize('delete', $category);

        $category->delete();

        return response()->noContent();
    }

    /**
     * Restore a soft-deleted category from trash.
     */
    public function restore(int $id): CategoryResource
    {
        Gate::authorize('viewAny', Category::class);

        $category = Category::onlyTrashed()->findOrFail($id);

        Gate::authorize('restore', $category);

        $category->restore();

        return CategoryResource::make($category->fresh());
    }

    /**
     * Convert concurrent slug unique constraint violations into a 422 validation error.
     */
    private function rethrowUnlessSlugUniqueViolation(QueryException $exception): never
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = $exception->errorInfo[1] ?? null;

        if ($sqlState === '23000' && $driverCode === 1062 && str_contains($exception->getMessage(), 'categories_slug_unique')) {
            throw ValidationException::withMessages([
                'slug' => [__('validation.unique', ['attribute' => 'slug'])],
            ]);
        }

        throw $exception;
    }
}
