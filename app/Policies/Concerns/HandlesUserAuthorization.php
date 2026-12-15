<?php

namespace App\Policies\Concerns;

use App\Models\User;

trait HandlesUserAuthorization
{
    /**
     * Deny inactive users and MVP-disabled abilities, and grant access to active admins.
     */
    public function before(User $user, string $ability): ?bool
    {
        if (! $user->isActive() || $ability === 'forceDelete') {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }
}
