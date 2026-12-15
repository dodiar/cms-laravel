<?php

namespace App\Models\Concerns;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait HasOwnerVisibilityScope
{
    /**
     * Restrict list queries so Authors only see records they own.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->isActive()) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasRole(UserRole::Admin, UserRole::Editor)) {
            return $query;
        }

        return $query->where(static::ownerColumn(), $user->id);
    }

    /**
     * Get the column name representing record ownership.
     */
    protected static function ownerColumn(): string
    {
        return 'author_id';
    }
}
