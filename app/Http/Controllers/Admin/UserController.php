<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display a paginated list of users with search, role, and active status filters.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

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

        $rawRole = $request->query('role');
        $role = is_string($rawRole) && in_array($rawRole, UserRole::values(), true)
            ? $rawRole
            : '';
        if ($role !== '') {
            $query->where('role', $role);
        }

        $rawIsActive = $request->query('is_active');
        $isActiveFilter = '';
        if (is_string($rawIsActive) && in_array($rawIsActive, ['1', '0'], true)) {
            $isActiveFilter = $rawIsActive;
            $query->where('is_active', $rawIsActive === '1');
        }

        $users = $query
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'role' => $role,
            'isActiveFilter' => $isActiveFilter,
            'roles' => UserRole::cases(),
        ]);
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.create', [
            'managedUser' => new User([
                'role' => UserRole::Author,
                'is_active' => true,
            ]),
            'roles' => UserRole::cases(),
        ]);
    }

    /**
     * Store a newly created user account.
     */
    public function store(StoreUserRequest $request, UserManagementService $userManagementService): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $user = $userManagementService->create($request->validated());

        return redirect()
            ->route('admin.users.edit', ['id' => $user->id])
            ->with('status', 'Pengguna berhasil dibuat.');
    }

    /**
     * Show the form for editing an existing user.
     */
    public function edit(int $id): View
    {
        Gate::authorize('viewAny', User::class);

        $managedUser = User::findOrFail($id);

        Gate::authorize('view', $managedUser);
        Gate::authorize('update', $managedUser);

        return view('admin.users.edit', [
            'managedUser' => $managedUser,
            'roles' => UserRole::cases(),
        ]);
    }

    /**
     * Update an existing user account.
     */
    public function update(UpdateUserRequest $request, int $id, UserManagementService $userManagementService): RedirectResponse
    {
        $managedUser = User::findOrFail($id);

        Gate::authorize('update', $managedUser);

        $userManagementService->update($managedUser, $request->validated());

        return redirect()
            ->route('admin.users.edit', ['id' => $managedUser->id])
            ->with('status', 'Pengguna berhasil diperbarui.');
    }
}
