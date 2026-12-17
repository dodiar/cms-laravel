<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Page\StorePageRequest;
use App\Http\Requests\Page\UpdatePageRequest;
use App\Models\Page;
use App\Models\User;
use App\Services\ContentPublicationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PageController extends Controller
{
    /**
     * Display a paginated list of active or trashed pages visible to the user.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Page::class);

        /** @var User $user */
        $user = $request->user();
        $isTrash = $request->boolean('trash');

        $query = $isTrash
            ? Page::onlyTrashed()
            : Page::query();

        $query->visibleTo($user)
            ->with(['author']);

        $rawSearch = $request->query('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function (Builder $builder) use ($escaped): void {
                $builder->where('title', 'like', "%{$escaped}%")
                    ->orWhere('slug', 'like', "%{$escaped}%");
            });
        }

        $rawStatus = $request->query('status');
        $status = is_string($rawStatus) && in_array($rawStatus, ContentStatus::values(), true)
            ? $rawStatus
            : '';
        if ($status !== '') {
            $query->where('status', $status);
        }

        $pages = $query
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.pages.index', [
            'pages' => $pages,
            'isTrash' => $isTrash,
            'search' => $search,
            'status' => $status,
            'activeCount' => Page::query()->visibleTo($user)->count(),
            'trashCount' => Page::onlyTrashed()->visibleTo($user)->count(),
        ]);
    }

    /**
     * Show the form for creating a new draft page.
     */
    public function create(): View
    {
        Gate::authorize('create', Page::class);

        return view('admin.pages.create', [
            'page' => new Page(['status' => ContentStatus::Draft]),
        ]);
    }

    /**
     * Store a newly created draft page.
     */
    public function store(StorePageRequest $request): RedirectResponse
    {
        Gate::authorize('create', Page::class);

        $validated = $request->validated();
        $attributes = Arr::only($validated, [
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

        return redirect()
            ->route('admin.pages.edit', ['id' => $page->id])
            ->with('status', 'Halaman draft berhasil dibuat.');
    }

    /**
     * Show the form for editing an existing active page.
     */
    public function edit(int $id): View
    {
        Gate::authorize('viewAny', Page::class);

        $page = Page::findOrFail($id);

        Gate::authorize('view', $page);
        Gate::authorize('update', $page);

        return view('admin.pages.edit', [
            'page' => $page,
        ]);
    }

    /**
     * Update an existing active page, optionally publishing or unpublishing in the same submission.
     */
    public function update(UpdatePageRequest $request, int $id, ContentPublicationService $publicationService): RedirectResponse
    {
        $page = Page::findOrFail($id);

        Gate::authorize('update', $page);

        $validated = $request->validated();
        $intent = $validated['intent'] ?? 'save';
        if (in_array($intent, ['publish', 'unpublish'], true)) {
            Gate::authorize('publish', $page);
        }

        $attributes = Arr::only($validated, [
            'title',
            'slug',
            'body',
        ]);

        try {
            DB::transaction(function () use ($id, $attributes, $intent, $publicationService): void {
                $lockedPage = Page::lockForUpdate()->findOrFail($id);

                $targetStatus = match ($intent) {
                    'publish' => ContentStatus::Published,
                    'unpublish' => ContentStatus::Draft,
                    default => $lockedPage->status,
                };

                $body = $attributes['body'] ?? null;
                if ($targetStatus === ContentStatus::Published && (! is_string($body) || trim($body) === '')) {
                    throw ValidationException::withMessages([
                        'body' => ['Isi halaman wajib diisi untuk halaman yang sudah dipublikasikan.'],
                    ]);
                }

                $lockedPage->update($attributes);

                if ($intent === 'publish') {
                    $publicationService->publish($lockedPage);
                } elseif ($intent === 'unpublish') {
                    $publicationService->unpublish($lockedPage);
                }
            });
        } catch (QueryException $exception) {
            $this->rethrowUnlessSlugUniqueViolation($exception);
        }

        if ($intent === 'publish') {
            return redirect()
                ->route('admin.pages.edit', ['id' => $page->id])
                ->with('status', 'Halaman berhasil disimpan dan dipublikasikan.');
        }

        if ($intent === 'unpublish') {
            return redirect()
                ->route('admin.pages.edit', ['id' => $page->id])
                ->with('status', 'Halaman berhasil disimpan dan dikembalikan ke draft.');
        }

        return redirect()
            ->route('admin.pages.edit', ['id' => $page->id])
            ->with('status', 'Halaman berhasil diperbarui.');
    }

    /**
     * Publish an active page.
     */
    public function publish(int $id, ContentPublicationService $publicationService): RedirectResponse
    {
        Gate::authorize('viewAny', Page::class);

        $page = Page::findOrFail($id);

        Gate::authorize('publish', $page);

        $publicationService->publish($page);

        return back()->with('status', 'Halaman berhasil dipublikasikan.');
    }

    /**
     * Unpublish an active page back to draft.
     */
    public function unpublish(int $id, ContentPublicationService $publicationService): RedirectResponse
    {
        Gate::authorize('viewAny', Page::class);

        $page = Page::findOrFail($id);

        Gate::authorize('publish', $page);

        $publicationService->unpublish($page);

        return back()->with('status', 'Halaman berhasil dikembalikan ke draft.');
    }

    /**
     * Soft delete an active page.
     */
    public function destroy(int $id): RedirectResponse
    {
        Gate::authorize('viewAny', Page::class);

        $page = Page::findOrFail($id);

        Gate::authorize('delete', $page);

        $page->delete();

        return redirect()
            ->route('admin.pages.index')
            ->with('status', 'Halaman berhasil dipindahkan ke trash.');
    }

    /**
     * Restore a soft-deleted page from trash.
     */
    public function restore(int $id): RedirectResponse
    {
        Gate::authorize('viewAny', Page::class);

        $page = Page::onlyTrashed()->findOrFail($id);

        Gate::authorize('restore', $page);

        $page->restore();

        return redirect()
            ->route('admin.pages.index', ['trash' => 1])
            ->with('status', 'Halaman berhasil dipulihkan dari trash.');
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
