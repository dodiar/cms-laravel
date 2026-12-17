<?php

namespace App\Services;

use App\Http\Requests\Media\StoreMediaRequest;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class MediaUploadService
{
    /**
     * Validate MIME via finfo, store the uploaded file on disk, and persist its metadata.
     */
    public function store(UploadedFile $file, User $user): Media
    {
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
            return Media::create([
                'uploaded_by' => $user->id,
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
