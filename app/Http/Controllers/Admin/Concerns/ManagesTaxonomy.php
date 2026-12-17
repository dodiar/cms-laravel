<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\Category;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

trait ManagesTaxonomy
{
    /**
     * Build shared index view data for a taxonomy model.
     *
     * @param  class-string<Category|Tag>  $modelClass
     * @return array<string, mixed>
     */
    protected function taxonomyIndexData(Request $request, string $modelClass, string $itemsKey): array
    {
        $isTrash = $request->boolean('trash');

        $query = $isTrash
            ? $modelClass::onlyTrashed()
            : $modelClass::query();

        $rawSearch = $request->query('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function (Builder $builder) use ($escaped): void {
                $builder->where('name', 'like', "%{$escaped}%")
                    ->orWhere('slug', 'like', "%{$escaped}%");
            });
        }

        $items = $query
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return [
            $itemsKey => $items,
            'isTrash' => $isTrash,
            'search' => $search,
            'activeCount' => $modelClass::query()->count(),
            'trashCount' => $modelClass::onlyTrashed()->count(),
        ];
    }

    /**
     * Convert concurrent slug unique constraint violations into a 422 validation error.
     */
    protected function rethrowUnlessTaxonomySlugUniqueViolation(QueryException $exception, string $constraintName): never
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = $exception->errorInfo[1] ?? null;

        if ($sqlState === '23000' && $driverCode === 1062 && str_contains($exception->getMessage(), $constraintName)) {
            throw ValidationException::withMessages([
                'slug' => [__('validation.unique', ['attribute' => 'slug'])],
            ]);
        }

        throw $exception;
    }
}
