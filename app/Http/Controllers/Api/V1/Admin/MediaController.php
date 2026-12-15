<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Media\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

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
    public function store(StoreMediaRequest $request): JsonResponse
    {
        Gate::authorize('create', Media::class);

        $file = $request->file('file');
        $disk = (string) config('filesystems.media_disk', 'public');
        $extension = $file->guessExtension() ?: $file->extension() ?: 'bin';
        $directory = 'media/'.now()->format('Y/m');
        $filename = Str::uuid()->toString().'.'.$extension;
        $path = $file->storeAs($directory, $filename, $disk);

        if (! is_string($path)) {
            abort(500, 'Gagal menyimpan berkas media.');
        }

        try {
            $media = Media::create([
                'uploaded_by' => $request->user()->id,
                'disk' => $disk,
                'path' => $path,
                'original_name' => basename($file->getClientOriginalName()),
                'mime_type' => $file->getMimeType() ?: (string) $file->getClientMimeType(),
                'size' => (int) $file->getSize(),
            ]);
        } catch (Throwable $exception) {
            Storage::disk($disk)->delete($path);

            throw $exception;
        }

        return MediaResource::make($media)
            ->response()
            ->setStatusCode(201);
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
