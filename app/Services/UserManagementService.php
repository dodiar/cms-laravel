<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    /**
     * Create a new user account with a securely hashed initial password.
     *
     * @param  array<string, mixed>  $validated
     */
    public function create(array $validated): User
    {
        try {
            return User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => $validated['role'],
                'is_active' => $validated['is_active'] ?? true,
            ]);
        } catch (QueryException $exception) {
            $this->rethrowUnlessEmailUniqueViolation($exception);
        }
    }

    /**
     * Update a user's details, role, password, or active status while protecting the last active admin.
     *
     * @param  array<string, mixed>  $validated
     */
    public function update(User $user, array $validated): User
    {
        $attributes = Arr::only($validated, [
            'name',
            'email',
            'role',
            'is_active',
        ]);

        $passwordChanged = isset($validated['password']) && $validated['password'] !== '';
        if ($passwordChanged) {
            $attributes['password'] = $validated['password'];
        }

        try {
            DB::transaction(function () use ($user, $attributes, $validated, $passwordChanged): void {
                $id = $user->id;
                $lockedUsers = User::query()
                    ->where(function (Builder $query) use ($id): void {
                        $query->where('id', $id)
                            ->orWhere(function (Builder $adminQuery): void {
                                $adminQuery->where('role', UserRole::Admin)
                                    ->where('is_active', true);
                            });
                    })
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $lockedUser = $lockedUsers->firstWhere('id', $id);
                if (! $lockedUser) {
                    abort(404);
                }

                $nextRole = isset($validated['role'])
                    ? UserRole::from($validated['role'])
                    : $lockedUser->role;

                $nextIsActive = array_key_exists('is_active', $validated)
                    ? (bool) $validated['is_active']
                    : $lockedUser->isActive();

                if ($lockedUser->isAdmin() && $lockedUser->isActive() && ($nextRole !== UserRole::Admin || ! $nextIsActive)) {
                    $otherActiveAdmins = $lockedUsers
                        ->where('role', UserRole::Admin)
                        ->where('is_active', true)
                        ->where('id', '!=', $lockedUser->id)
                        ->count();

                    if ($otherActiveAdmins === 0) {
                        $errors = [];

                        if ($nextRole !== UserRole::Admin) {
                            $errors['role'] = ['Admin aktif terakhir tidak dapat diturunkan rolenya.'];
                        }

                        if (! $nextIsActive) {
                            $errors['is_active'] = ['Admin aktif terakhir tidak dapat dinonaktifkan.'];
                        }

                        throw ValidationException::withMessages($errors);
                    }
                }

                $wasActive = $lockedUser->isActive();
                if ($passwordChanged) {
                    $lockedUser->setRememberToken(Str::random(60));
                }
                $lockedUser->update($attributes);

                if ($passwordChanged || ($wasActive && ! $nextIsActive)) {
                    $lockedUser->tokens()->delete();
                }
            }, 3);
        } catch (QueryException $exception) {
            $this->rethrowUnlessEmailUniqueViolation($exception);
        }

        return $user->fresh();
    }

    /**
     * Convert concurrent email unique constraint violations into a 422 validation error.
     */
    private function rethrowUnlessEmailUniqueViolation(QueryException $exception): never
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = $exception->errorInfo[1] ?? null;

        if ($sqlState === '23000' && $driverCode === 1062 && str_contains($exception->getMessage(), 'users_email_unique')) {
            throw ValidationException::withMessages([
                'email' => [__('validation.unique', ['attribute' => 'email'])],
            ]);
        }

        throw $exception;
    }
}
