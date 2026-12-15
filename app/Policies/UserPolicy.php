<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\HandlesUserAuthorization;

class UserPolicy
{
    use HandlesUserAuthorization {
        before as protected authorizeBase;
    }

    /**
     * User deletion is disabled in the MVP, even for admins.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($ability === 'delete') {
            return false;
        }

        return $this->authorizeBase($user, $ability);
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, User $model): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, User $model): bool
    {
        return false;
    }

    public function delete(User $user, User $model): bool
    {
        return false;
    }
}
