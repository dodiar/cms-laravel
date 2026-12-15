<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Media;
use App\Models\User;
use App\Policies\Concerns\HandlesUserAuthorization;

class MediaPolicy
{
    use HandlesUserAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Editor, UserRole::Author);
    }

    public function view(User $user, Media $media): bool
    {
        return $user->isEditor() || $media->uploaded_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Editor, UserRole::Author);
    }

    public function delete(User $user, Media $media): bool
    {
        return $user->isEditor() || $media->uploaded_by === $user->id;
    }

    public function restore(User $user, Media $media): bool
    {
        return $user->isEditor() || $media->uploaded_by === $user->id;
    }

    public function forceDelete(User $user, Media $media): bool
    {
        return $user->isEditor() || $media->uploaded_by === $user->id;
    }
}
