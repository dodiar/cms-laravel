<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    /**
     * Serve an active media file from its configured storage disk.
     */
    public function show(int $id): StreamedResponse
    {
        $media = Media::findOrFail($id);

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
}
