<?php

namespace App\Http\Requests\Media;

use App\Models\Media;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class StoreMediaRequest extends FormRequest
{
    /**
     * Allowed MIME types and corresponding PHP IMAGETYPE_* constants.
     *
     * @var array<string, int>
     */
    private const ALLOWED_IMAGE_TYPES = [
        'image/jpeg' => IMAGETYPE_JPEG,
        'image/png' => IMAGETYPE_PNG,
        'image/webp' => IMAGETYPE_WEBP,
    ];

    /**
     * Deterministic storage extension map keyed by server-detected MIME type.
     *
     * @var array<string, string>
     */
    public const MIME_TO_EXTENSION = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Media::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'image',
                'mimetypes:image/jpeg,image/png,image/webp',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $value instanceof UploadedFile || ! $value->isValid()) {
                        return;
                    }

                    $realPath = $value->getRealPath();

                    if ($realPath === false) {
                        $fail('Berkas gambar tidak valid.');

                        return;
                    }

                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $detectedMime = $finfo !== false ? finfo_file($finfo, $realPath) : false;

                    if ($finfo !== false) {
                        finfo_close($finfo);
                    }

                    if (! is_string($detectedMime) || ! isset(self::ALLOWED_IMAGE_TYPES[$detectedMime])) {
                        $fail('Format konten berkas harus berupa JPEG, PNG, atau WebP.');

                        return;
                    }

                    $imageInfo = @getimagesize($realPath);

                    if ($imageInfo === false
                        || ($imageInfo[0] ?? 0) < 1
                        || ($imageInfo[1] ?? 0) < 1
                        || ($imageInfo[2] ?? null) !== self::ALLOWED_IMAGE_TYPES[$detectedMime]
                    ) {
                        $fail('Berkas gambar rusak atau tidak valid.');
                    }
                },
            ],
        ];
    }
}
