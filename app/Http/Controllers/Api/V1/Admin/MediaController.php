<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Media\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Services\MediaUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    /**
     * List active or trashed media metadata visible to the authenticated user.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Media::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $query = $request->boolean('trash')
            ? Media::onlyTrashed()
            : Media::query();

        $media = $query
            ->visibleTo($request->user())
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return MediaResource::collection($media);
    }

    /**
     * Upload and store a new media file and its metadata.
     */
    public function store(StoreMediaRequest $request, MediaUploadService $mediaUploadService): JsonResponse
    {
        Gate::authorize('create', Media::class);

        $media = $mediaUploadService->store($request->file('file'), $request->user());

        return MediaResource::make($media)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Stream an active media file for authenticated admin/editor/owner preview.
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
    public function destroy(int $id): Response
    {
        Gate::authorize('viewAny', Media::class);

        $media = Media::findOrFail($id);

        Gate::authorize('delete', $media);

        $media->delete();

        return response()->noContent();
    }

    /**
     * Restore a soft-deleted media record from trash.
     */
    public function restore(int $id): MediaResource
    {
        Gate::authorize('viewAny', Media::class);

        $media = Media::onlyTrashed()->findOrFail($id);

        Gate::authorize('restore', $media);

        $media->restore();

        return MediaResource::make($media->fresh());
    }
}
