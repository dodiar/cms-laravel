<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Media\StoreMediaRequest;
use App\Models\Media;
use App\Models\User;
use App\Services\MediaUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    /**
     * Display a paginated list of active or trashed media visible to the user.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Media::class);

        /** @var User $user */
        $user = $request->user();
        $isTrash = $request->boolean('trash');

        $query = $isTrash
            ? Media::onlyTrashed()
            : Media::query();

        $mediaItems = $query
            ->visibleTo($user)
            ->with('uploader')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.media.index', [
            'mediaItems' => $mediaItems,
            'isTrash' => $isTrash,
            'activeCount' => Media::query()->visibleTo($user)->count(),
            'trashCount' => Media::onlyTrashed()->visibleTo($user)->count(),
        ]);
    }

    /**
     * Upload and store a new media file.
     */
    public function store(StoreMediaRequest $request, MediaUploadService $mediaUploadService): RedirectResponse
    {
        Gate::authorize('create', Media::class);

        $mediaUploadService->store($request->file('file'), $request->user());

        return redirect()
            ->route('admin.media.index')
            ->with('status', 'Media berhasil diunggah.');
    }

    /**
     * Stream an active media file for authorized admin/editor/owner preview.
     */
    public function file(int $id): StreamedResponse
    {
        Gate::authorize('viewAny', Media::class);

        $media = Media::findOrFail($id);

        Gate::authorize('view', $media);

        if (! Storage::disk($media->disk)->exists($media->path)) {
            abort(404);
        }

        return Storage::disk($media->disk)->response(
            $media->path,
            $media->original_name,
            [
                'Content-Type' => $media->mime_type,
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    /**
     * Soft delete a media record without removing the physical file.
     */
    public function destroy(int $id): RedirectResponse
    {
        Gate::authorize('viewAny', Media::class);

        $media = Media::findOrFail($id);

        Gate::authorize('delete', $media);

        $media->delete();

        return redirect()
            ->route('admin.media.index')
            ->with('status', 'Media berhasil dipindahkan ke trash.');
    }

    /**
     * Restore a soft-deleted media record from trash.
     */
    public function restore(int $id): RedirectResponse
    {
        Gate::authorize('viewAny', Media::class);

        $media = Media::onlyTrashed()->findOrFail($id);

        Gate::authorize('restore', $media);

        $media->restore();

        return redirect()
            ->route('admin.media.index', ['trash' => 1])
            ->with('status', 'Media berhasil dipulihkan dari trash.');
    }
}
