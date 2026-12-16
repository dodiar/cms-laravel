<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContentPublicationService
{
    /**
     * Publish an active post or page after locking and ensuring non-empty body content.
     *
     * @template TContent of Post|Page
     *
     * @param  TContent  $content
     * @return TContent
     */
    public function publish(Post|Page $content): Post|Page
    {
        return DB::transaction(function () use ($content): Post|Page {
            /** @var TContent $locked */
            $locked = $content::withTrashed()
                ->lockForUpdate()
                ->findOrFail($content->getKey());

            if ($locked->trashed()) {
                throw ValidationException::withMessages([
                    'status' => ['Konten yang berada di trash tidak dapat dipublikasikan.'],
                ]);
            }

            if ($locked->status === ContentStatus::Published && $locked->published_at !== null) {
                return $locked;
            }

            if (! is_string($locked->body) || trim($locked->body) === '') {
                throw ValidationException::withMessages([
                    'body' => ['Isi konten wajib diisi sebelum dipublikasikan.'],
                ]);
            }

            $locked->forceFill([
                'status' => ContentStatus::Published,
                'published_at' => now(),
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Revert an active post or page back to draft status inside a locked transaction.
     *
     * @template TContent of Post|Page
     *
     * @param  TContent  $content
     * @return TContent
     */
    public function unpublish(Post|Page $content): Post|Page
    {
        return DB::transaction(function () use ($content): Post|Page {
            /** @var TContent $locked */
            $locked = $content::withTrashed()
                ->lockForUpdate()
                ->findOrFail($content->getKey());

            $locked->forceFill([
                'status' => ContentStatus::Draft,
                'published_at' => null,
            ])->save();

            return $locked->refresh();
        });
    }
}
