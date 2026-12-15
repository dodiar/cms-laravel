<?php

namespace App\Http\Requests\Post\Concerns;

use App\Enums\ContentStatus;
use App\Models\Post;
use Closure;
use Illuminate\Validation\Rule;

trait HasPostRules
{
    /**
     * Shared validation rules for creating and updating posts.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function postRules(?Post $existingPost = null): array
    {
        $slugUnique = Rule::unique('posts', 'slug');

        if ($existingPost !== null) {
            $slugUnique = $slugUnique->ignore($existingPost->id);
        }

        $bodyRules = $existingPost?->status === ContentStatus::Published
            ? [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && trim($value) === '') {
                        $fail('Isi artikel wajib diisi untuk artikel yang sudah dipublikasikan.');
                    }
                },
            ]
            : ['nullable', 'string'];

        $coverMediaExists = Rule::exists('media', 'id')->whereNull('deleted_at');
        $user = $this->user();

        if ($user !== null && $user->isAuthor()) {
            $existingCoverMediaId = $existingPost?->cover_media_id;

            $coverMediaExists->where(function ($query) use ($user, $existingCoverMediaId): void {
                $query->where('uploaded_by', $user->id);

                if ($existingCoverMediaId !== null) {
                    $query->orWhere('id', $existingCoverMediaId);
                }
            });
        }

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                $slugUnique,
            ],
            'excerpt' => ['nullable', 'string'],
            'body' => $bodyRules,
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
            ],
            'cover_media_id' => [
                'nullable',
                'integer',
                $coverMediaExists,
            ],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('tags', 'id')->whereNull('deleted_at'),
            ],
        ];
    }
}
