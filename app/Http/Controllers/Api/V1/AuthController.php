<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Dummy bcrypt hash used when no user matches, keeping login timing comparable.
     */
    private const DUMMY_PASSWORD_HASH = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    /**
     * Authenticate a user and issue a Sanctum personal access token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $email = Str::lower($credentials['email']);

        $user = User::where('email', $email)->first();
        $passwordHash = $user?->password ?? self::DUMMY_PASSWORD_HASH;
        $passwordValid = Hash::check($credentials['password'], $passwordHash);

        if (! $user || ! $passwordValid) {
            return response()->json([
                'message' => 'Kredensial tidak valid.',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Akun pengguna tidak aktif.',
            ], 403);
        }

        $result = DB::transaction(function () use ($user, $credentials): array {
            $lockedUser = User::lockForUpdate()->find($user->id);

            if (! $lockedUser || ! Hash::check($credentials['password'], $lockedUser->password)) {
                return ['status' => 401, 'message' => 'Kredensial tidak valid.'];
            }

            if (! $lockedUser->isActive()) {
                return ['status' => 403, 'message' => 'Akun pengguna tidak aktif.'];
            }

            $token = $lockedUser->createToken($credentials['device_name'])->plainTextToken;

            return [
                'status' => 200,
                'token' => $token,
                'user' => $lockedUser,
            ];
        });

        if ($result['status'] !== 200) {
            return response()->json([
                'message' => $result['message'],
            ], $result['status']);
        }

        return response()->json([
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'user' => UserResource::make($result['user']),
        ]);
    }

    /**
     * Return the authenticated user's profile and role.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => UserResource::make($request->user()),
        ]);
    }

    /**
     * Revoke the current access token.
     */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->noContent();
    }
}
