<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminLoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Dummy bcrypt hash used when no user matches, keeping login timing comparable.
     */
    private const DUMMY_PASSWORD_HASH = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    /**
     * Display the admin login form.
     */
    public function showLoginForm(): View
    {
        return view('admin.auth.login');
    }

    /**
     * Authenticate an active user via Laravel web session.
     */
    public function login(AdminLoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $email = Str::lower($credentials['email']);

        $user = User::where('email', $email)->first();
        $passwordHash = $user?->password ?? self::DUMMY_PASSWORD_HASH;
        $passwordValid = Hash::check($credentials['password'], $passwordHash);

        if (! $user || ! $passwordValid) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Email atau password tidak valid.']);
        }

        $authResult = DB::transaction(function () use ($user, $passwordHash): array {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->first();

            if (! $lockedUser || ! hash_equals($passwordHash, $lockedUser->password)) {
                return ['status' => 'invalid_credentials', 'user' => null];
            }

            if (! $lockedUser->isActive()) {
                return ['status' => 'inactive', 'user' => null];
            }

            return ['status' => 'ok', 'user' => $lockedUser];
        }, 3);

        if ($authResult['status'] === 'inactive') {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Akun pengguna tidak aktif.']);
        }

        if ($authResult['status'] !== 'ok' || ! $authResult['user']) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Email atau password tidak valid.']);
        }

        /** @var User $authenticatedUser */
        $authenticatedUser = $authResult['user'];

        Auth::guard('web')->login($authenticatedUser, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('password_hash_web', $authenticatedUser->getAuthPassword());

        return redirect()->intended(route('admin.dashboard'));
    }

    /**
     * Log out the current admin session and rotate CSRF token.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
