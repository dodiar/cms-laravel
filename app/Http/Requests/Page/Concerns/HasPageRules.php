<?php

namespace App\Http\Requests\Page\Concerns;

use App\Enums\ContentStatus;
use App\Models\Page;
use Closure;
use Illuminate\Validation\Rule;

trait HasPageRules
{
    /**
     * Shared validation rules for creating and updating pages.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function pageRules(?Page $existingPage = null, ?ContentStatus $targetStatus = null): array
    {
        $slugUnique = Rule::unique('pages', 'slug');

        if ($existingPage !== null) {
            $slugUnique = $slugUnique->ignore($existingPage->id);
        }

        $effectiveStatus = $targetStatus ?? $existingPage?->status;

        $bodyRules = $effectiveStatus === ContentStatus::Published
            ? [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && trim($value) === '') {
                        $fail('Isi halaman wajib diisi untuk halaman yang sudah dipublikasikan.');
                    }
                },
            ]
            : ['nullable', 'string'];

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                $slugUnique,
            ],
            'body' => $bodyRules,
        ];
    }
}
