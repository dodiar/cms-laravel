<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesTaxonomy;
use App\Http\Controllers\Controller;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoryController extends Controller
{
    use ManagesTaxonomy;

    /**
     * Display a paginated list of active or trashed categories.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Category::class);

        return view(
            'admin.categories.index',
            $this->taxonomyIndexData($request, Category::class, 'categories')
        );
    }

    /**
     * Show the form for creating a new category.
     */
    public function create(): View
    {
        Gate::authorize('create', Category::class);

        return view('admin.categories.create', [
            'category' => new Category,
        ]);
    }

    /**
     * Store a newly created category.
     */
    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', Category::class);

        try {
            $category = Category::create($request->validated());
        } catch (QueryException $exception) {
            $this->rethrowUnlessTaxonomySlugUniqueViolation($exception, 'categories_slug_unique');
        }

        return redirect()
            ->route('admin.categories.edit', ['id' => $category->id])
            ->with('status', 'Kategori berhasil dibuat.');
    }

    /**
     * Show the form for editing an existing active category.
     */
    public function edit(int $id): View
    {
        Gate::authorize('viewAny', Category::class);

        $category = Category::findOrFail($id);

        Gate::authorize('view', $category);
        Gate::authorize('update', $category);

        return view('admin.categories.edit', [
            'category' => $category,
        ]);
    }

    /**
     * Update an existing active category.
     */
    public function update(UpdateCategoryRequest $request, int $id): RedirectResponse
    {
        $category = Category::findOrFail($id);

        Gate::authorize('update', $category);

        try {
            $category->update($request->validated());
        } catch (QueryException $exception) {
            $this->rethrowUnlessTaxonomySlugUniqueViolation($exception, 'categories_slug_unique');
        }

        return redirect()
            ->route('admin.categories.edit', ['id' => $category->id])
            ->with('status', 'Kategori berhasil diperbarui.');
    }

    /**
     * Soft delete an active category.
     */
    public function destroy(int $id): RedirectResponse
    {
        Gate::authorize('viewAny', Category::class);

        $category = Category::findOrFail($id);

        Gate::authorize('delete', $category);

        $category->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('status', 'Kategori berhasil dipindahkan ke trash.');
    }

    /**
     * Restore a soft-deleted category from trash.
     */
    public function restore(int $id): RedirectResponse
    {
        Gate::authorize('viewAny', Category::class);

        $category = Category::onlyTrashed()->findOrFail($id);

        Gate::authorize('restore', $category);

        $category->restore();

        return redirect()
            ->route('admin.categories.index', ['trash' => 1])
            ->with('status', 'Kategori berhasil dipulihkan dari trash.');
    }
}
