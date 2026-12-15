<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('auth-test@example.com|127.0.0.1');
        RateLimiter::clear('invalid-email|127.0.0.1');
    }

    public function test_active_user_can_login_and_receive_token_and_profile(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'auth-test@example.com',
            'password' => 'secret-password',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'auth-test@example.com',
            'password' => 'secret-password',
            'device_name' => 'cli-client',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'token',
                'token_type',
                'user' => ['id', 'name', 'email', 'role', 'is_active'],
            ])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', 'auth-test@example.com')
            ->assertJsonPath('user.role', 'editor')
            ->assertJsonPath('user.is_active', true);

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $token = $response->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.role', 'editor');
    }

    public function test_login_validates_required_fields(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password', 'device_name']);
    }

    public function test_login_rejects_non_string_email_with_422_instead_of_500(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => [],
            'password' => 'secret-password',
            'device_name' => 'cli-client',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_login_with_unregistered_email_returns_401(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'missing-user@example.com',
            'password' => 'secret-password',
            'device_name' => 'cli-client',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_api_errors_render_as_json_without_accept_json_header(): void
    {
        $this->withHeaders(['Accept' => '*/*'])
            ->get('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message']);

        $this->withHeaders(['Accept' => '*/*'])
            ->post('/api/v1/auth/login', [])
            ->assertUnprocessable()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonValidationErrors(['email', 'password', 'device_name']);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'auth-test@example.com',
            'password' => 'secret-password',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'auth-test@example.com',
            'password' => 'wrong-password',
            'device_name' => 'cli-client',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create([
            'email' => 'inactive@example.com',
            'password' => 'secret-password',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'inactive@example.com',
            'password' => 'secret-password',
            'device_name' => 'cli-client',
        ])->assertForbidden();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_is_rate_limited_and_returns_429_when_exceeded(): void
    {
        User::factory()->create([
            'email' => 'rate-limit@example.com',
            'password' => 'secret-password',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'rate-limit@example.com',
                'password' => 'wrong-password',
                'device_name' => 'cli-client',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'rate-limit@example.com',
            'password' => 'wrong-password',
            'device_name' => 'cli-client',
        ])->assertTooManyRequests();
    }

    public function test_me_requires_valid_token(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();

        $this->withToken('invalid-token')
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_logout_revokes_current_token_only_and_returns_204(): void
    {
        $user = User::factory()->admin()->create();

        $firstToken = $user->createToken('device-1')->plainTextToken;
        $secondToken = $user->createToken('device-2')->plainTextToken;

        $this->assertDatabaseCount('personal_access_tokens', 2);

        $this->withToken($firstToken)
            ->postJson('/api/v1/auth/logout')
            ->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->app['auth']->forgetGuards();

        $this->withToken($firstToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->app['auth']->forgetGuards();

        $this->withToken($secondToken)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.role', 'admin');
    }

    public function test_token_issued_before_deactivation_cannot_access_private_endpoints(): void
    {
        $user = User::factory()->editor()->create();
        $token = $user->createToken('device-1')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk();

        $user->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun pengguna tidak aktif.');

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertForbidden();
    }
}
