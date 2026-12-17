<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesTaxonomy;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tag\StoreTagRequest;
use App\Http\Requests\Tag\UpdateTagRequest;
use App\Models\Tag;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TagController extends Controller
{
    use ManagesTaxonomy;

    /**
     * Display a paginated list of active or trashed tags.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Tag::class);

        return view(
            'admin.tags.index',
            $this->taxonomyIndexData($request, Tag::class, 'tags')
        );
    }

    /**
     * Show the form for creating a new tag.
     */
    public function create(): View
    {
        Gate::authorize('create', Tag::class);

        return view('admin.tags.create', [
            'tag' => new Tag,
        ]);
    }

    /**
     * Store a newly created tag.
     */
    public function store(StoreTagRequest $request): RedirectResponse
    {
        Gate::authorize('create', Tag::class);

        try {
            $tag = Tag::create($request->validated());
        } catch (QueryException $exception) {
            $this->rethrowUnlessTaxonomySlugUniqueViolation($exception, 'tags_slug_unique');
        }

        return redirect()
            ->route('admin.tags.edit', ['id' => $tag->id])
            ->with('status', 'Tag berhasil dibuat.');
    }

    /**
     * Show the form for editing an existing active tag.
     */
    public function edit(int $id): View
    {
        Gate::authorize('viewAny', Tag::class);

        $tag = Tag::findOrFail($id);

        Gate::authorize('view', $tag);
        Gate::authorize('update', $tag);

        return view('admin.tags.edit', [
            'tag' => $tag,
        ]);
    }

    /**
     * Update an existing active tag.
     */
    public function update(UpdateTagRequest $request, int $id): RedirectResponse
    {
        $tag = Tag::findOrFail($id);

        Gate::authorize('update', $tag);

        try {
            $tag->update($request->validated());
        } catch (QueryException $exception) {
            $this->rethrowUnlessTaxonomySlugUniqueViolation($exception, 'tags_slug_unique');
        }

        return redirect()
            ->route('admin.tags.edit', ['id' => $tag->id])
            ->with('status', 'Tag berhasil diperbarui.');
    }

    /**
     * Soft delete an active tag.
     */
    public function destroy(int $id): RedirectResponse
    {
        Gate::authorize('viewAny', Tag::class);

        $tag = Tag::findOrFail($id);

        Gate::authorize('delete', $tag);

        $tag->delete();

        return redirect()
            ->route('admin.tags.index')
            ->with('status', 'Tag berhasil dipindahkan ke trash.');
    }

    /**
     * Restore a soft-deleted tag from trash.
     */
    public function restore(int $id): RedirectResponse
    {
        Gate::authorize('viewAny', Tag::class);

        $tag = Tag::onlyTrashed()->findOrFail($id);

        Gate::authorize('restore', $tag);

        $tag->restore();

        return redirect()
            ->route('admin.tags.index', ['trash' => 1])
            ->with('status', 'Tag berhasil dipulihkan dari trash.');
    }
}
