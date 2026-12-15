<?php

namespace App\Policies\Concerns;

use App\Models\User;

trait HandlesUserAuthorization
{
    /**
     * Deny inactive users globally and grant full access to active admins.
     */
    public function before(User $user, string $ability): ?bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }
}
