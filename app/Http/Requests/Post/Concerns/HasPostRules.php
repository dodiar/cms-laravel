<?php

namespace App\Http\Requests\Post\Concerns;

use Illuminate\Validation\Rule;

trait HasPostRules
{
    /**
     * Shared validation rules for creating and updating posts.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function postRules(?int $ignorePostId = null): array
    {
        $slugUnique = Rule::unique('posts', 'slug');

        if ($ignorePostId !== null) {
            $slugUnique = $slugUnique->ignore($ignorePostId);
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
            'body' => ['nullable', 'string'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
            ],
            'cover_media_id' => [
                'nullable',
                'integer',
                Rule::exists('media', 'id')->whereNull('deleted_at'),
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
