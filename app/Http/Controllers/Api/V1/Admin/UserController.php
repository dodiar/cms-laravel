<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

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
    public function store(StoreUserRequest $request, UserManagementService $userManagementService): JsonResponse
    {
        Gate::authorize('create', User::class);

        $user = $userManagementService->create($request->validated());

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
    public function update(UpdateUserRequest $request, int $id, UserManagementService $userManagementService): UserResource
    {
        $user = User::findOrFail($id);

        Gate::authorize('update', $user);

        $updatedUser = $userManagementService->update($user, $request->validated());

        return UserResource::make($updatedUser);
    }
}
