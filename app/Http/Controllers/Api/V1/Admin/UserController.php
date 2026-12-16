<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    /**
     * List users with optional search, role, and active status filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $query = User::query();

        $rawSearch = $request->query('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function (Builder $builder) use ($escaped): void {
                $builder->where('name', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%");
            });
        }

        $role = $request->query('role');
        if (is_string($role) && in_array($role, UserRole::values(), true)) {
            $query->where('role', $role);
        }

        $rawIsActive = $request->query('is_active');
        if (is_string($rawIsActive) && $rawIsActive !== '') {
            $isActive = filter_var($rawIsActive, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }
        }

        $users = $query
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return UserResource::collection($users);
    }

    /**
     * Create a new user account with a securely hashed initial password.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validated();

        try {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => $validated['role'],
                'is_active' => $validated['is_active'] ?? true,
            ]);
        } catch (QueryException $exception) {
            $this->rethrowUnlessEmailUniqueViolation($exception);
        }

        return UserResource::make($user)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show a single user's profile, role, and active status.
     */
    public function show(int $id): UserResource
    {
        Gate::authorize('viewAny', User::class);

        $user = User::findOrFail($id);

        Gate::authorize('view', $user);

        return UserResource::make($user);
    }

    /**
     * Update a user's details, role, or active status while protecting the last active admin.
     */
    public function update(UpdateUserRequest $request, int $id): UserResource
    {
        $user = User::findOrFail($id);

        Gate::authorize('update', $user);

        $validated = $request->validated();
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
            DB::transaction(function () use ($id, $attributes, $validated, $passwordChanged): void {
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

        return UserResource::make($user->fresh());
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
