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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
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
        $mimeType = $this->detectAllowedMime($file);
        $extension = StoreMediaRequest::MIME_TO_EXTENSION[$mimeType];
        $disk = (string) config('filesystems.media_disk', 'local');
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
                'original_name' => $this->sanitizeOriginalName($file->getClientOriginalName(), $extension),
                'mime_type' => $mimeType,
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

    /**
     * Detect the file MIME type via server-side finfo inspection.
     */
    private function detectAllowedMime(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();
        $finfo = $realPath !== false ? finfo_open(FILEINFO_MIME_TYPE) : false;
        $detectedMime = ($finfo !== false && $realPath !== false) ? finfo_file($finfo, $realPath) : false;

        if ($finfo !== false) {
            finfo_close($finfo);
        }

        if (! is_string($detectedMime) || ! isset(StoreMediaRequest::MIME_TO_EXTENSION[$detectedMime])) {
            throw ValidationException::withMessages([
                'file' => ['Format konten berkas harus berupa JPEG, PNG, atau WebP.'],
            ]);
        }

        return $detectedMime;
    }

    /**
     * Sanitize client-provided filename and clamp to VARCHAR(255).
     */
    private function sanitizeOriginalName(string $rawName, string $fallbackExtension): string
    {
        $normalized = str_replace('\\', '/', $rawName);
        $baseName = basename($normalized);
        $cleaned = trim((string) preg_replace('/[\x00-\x1F\x7F]/u', '', $baseName));

        if ($cleaned === '' || $cleaned === '.' || $cleaned === '..') {
            return 'upload.'.$fallbackExtension;
        }

        if (mb_strlen($cleaned, 'UTF-8') <= 255) {
            return $cleaned;
        }

        $extension = pathinfo($cleaned, PATHINFO_EXTENSION);
        $stem = pathinfo($cleaned, PATHINFO_FILENAME);

        if ($extension !== '' && mb_strlen($extension, 'UTF-8') <= 10) {
            $maxStemLength = 255 - mb_strlen($extension, 'UTF-8') - 1;

            return mb_substr($stem, 0, $maxStemLength, 'UTF-8').'.'.$extension;
        }

        return mb_substr($cleaned, 0, 255, 'UTF-8');
    }
}
