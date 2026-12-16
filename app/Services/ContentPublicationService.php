<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Validation\ValidationException;

class ContentPublicationService
{
    /**
     * Publish an active post or page after ensuring it has non-empty body content.
     *
     * @template TContent of Post|Page
     *
     * @param  TContent  $content
     * @return TContent
     */
    public function publish(Post|Page $content): Post|Page
    {
        if ($content->trashed()) {
            throw ValidationException::withMessages([
                'status' => ['Konten yang berada di trash tidak dapat dipublikasikan.'],
            ]);
        }

        if (! is_string($content->body) || trim($content->body) === '') {
            throw ValidationException::withMessages([
                'body' => ['Isi konten wajib diisi sebelum dipublikasikan.'],
            ]);
        }

        $content->forceFill([
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ])->save();

        return $content->refresh();
    }

    /**
     * Revert an active post or page back to draft status.
     *
     * @template TContent of Post|Page
     *
     * @param  TContent  $content
     * @return TContent
     */
    public function unpublish(Post|Page $content): Post|Page
    {
        $content->forceFill([
            'status' => ContentStatus::Draft,
            'published_at' => null,
        ])->save();

        return $content->refresh();
    }
}
