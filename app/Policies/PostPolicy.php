<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Post;
use App\Models\User;
use App\Policies\Concerns\HandlesUserAuthorization;

class PostPolicy
{
    use HandlesUserAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Editor, UserRole::Author);
    }

    public function view(User $user, Post $post): bool
    {
        return $user->isEditor() || $post->author_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Editor, UserRole::Author);
    }

    public function update(User $user, Post $post): bool
    {
        return $user->isEditor() || $post->author_id === $user->id;
    }

    public function publish(User $user, Post $post): bool
    {
        return $user->isEditor() || $post->author_id === $user->id;
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->isEditor() || $post->author_id === $user->id;
    }

    public function restore(User $user, Post $post): bool
    {
        return $user->isEditor() || $post->author_id === $user->id;
    }

    public function forceDelete(User $user, Post $post): bool
    {
        return $user->isEditor() || $post->author_id === $user->id;
    }
}
