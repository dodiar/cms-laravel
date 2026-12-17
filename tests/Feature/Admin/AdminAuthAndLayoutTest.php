<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminAuthAndLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('admin-test@example.com|127.0.0.1');
        RateLimiter::clear('throttle-test@example.com|127.0.0.1');
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $response = $this->get('/admin');

        $response->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_user_is_redirected_from_login_to_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Author,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user, 'web')->get(route('admin.login'));

        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_login_page_renders_csrf_form(): void
    {
        $response = $this->get(route('admin.login'));

        $response->assertOk();
        $response->assertSee('Masuk ke Panel Admin');
        $response->assertSee('name="_token"', false);
    }

    public function test_active_user_can_login_with_valid_credentials_and_session_regenerates(): void
    {
        $user = User::factory()->create([
            'email' => 'admin-test@example.com',
            'password' => 'secret-password',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->get(route('admin.login'));
        $previousSessionId = session()->getId();

        $response = $this->post(route('admin.login.store'), [
            'email' => '  ADMIN-TEST@example.com ',
            'password' => 'secret-password',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNotSame($previousSessionId, session()->getId());
    }

    public function test_invalid_credentials_fail_validation_without_authenticating(): void
    {
        User::factory()->create([
            'email' => 'admin-test@example.com',
            'password' => 'correct-password',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $response = $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'admin-test@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'inactive-admin@example.com',
            'password' => 'secret-password',
            'role' => UserRole::Admin,
            'is_active' => false,
        ]);

        $response = $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'inactive-admin@example.com',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        User::factory()->create([
            'email' => 'throttle-test@example.com',
            'password' => 'correct-password',
            'role' => UserRole::Editor,
            'is_active' => true,
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $response = $this->post(route('admin.login.store'), [
                'email' => 'throttle-test@example.com',
                'password' => 'wrong-password',
            ]);

            $response->assertSessionHasErrors('email');
        }

        $throttledResponse = $this->post(route('admin.login.store'), [
            'email' => 'throttle-test@example.com',
            'password' => 'wrong-password',
        ]);

        $throttledResponse->assertStatus(429);
        $this->assertGuest('web');
    }

    public function test_authenticated_user_can_logout_and_session_is_invalidated(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Editor,
            'is_active' => true,
        ]);

        $this->actingAs($user, 'web');
        $oldToken = session()->token();

        $response = $this->post(route('admin.logout'));

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest('web');
        $this->assertNotSame($oldToken, session()->token());

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_deactivated_authenticated_user_receives_403_and_is_logged_out(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Author,
            'is_active' => true,
        ]);

        $this->actingAs($user, 'web');
        $user->update(['is_active' => false]);

        $response = $this->get(route('admin.dashboard'));

        $response->assertForbidden();
        $this->assertGuest('web');
    }

    public function test_existing_web_session_is_invalidated_when_another_admin_resets_password(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
        $targetUser = User::factory()->create([
            'email' => 'admin-test@example.com',
            'password' => 'old-password',
            'role' => UserRole::Editor,
            'is_active' => true,
        ]);

        $this->post(route('admin.login.store'), [
            'email' => 'admin-test@example.com',
            'password' => 'old-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($targetUser, 'web');

        Sanctum::actingAs($admin);
        $this->putJson(route('api.v1.admin.users.update', ['id' => $targetUser->id]), [
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertOk();

        // Simulate a subsequent HTTP request where SessionGuard reloads the user from DB.
        Auth::guard('web')->forgetUser();

        $response = $this->get(route('admin.dashboard'));

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest('web');
    }

    public function test_concurrent_login_cannot_create_session_with_old_password_during_reset(): void
    {
        $targetUser = User::factory()->create([
            'email' => 'admin-test@example.com',
            'password' => 'old-password',
            'role' => UserRole::Editor,
            'is_active' => true,
        ]);

        Hash::shouldReceive('check')
            ->once()
            ->andReturnUsing(function (string $value, string $hashedValue) use ($targetUser): bool {
                $verified = password_verify($value, $hashedValue);
                DB::table('users')
                    ->where('id', $targetUser->id)
                    ->update(['password' => password_hash('new-concurrent-password', PASSWORD_BCRYPT)]);

                return $verified;
            });

        $response = $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'admin-test@example.com',
            'password' => 'old-password',
        ]);

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_admin_sees_all_navigation_items(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'web')->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSeeText('Dashboard');
        $response->assertSeeText('Artikel');
        $response->assertSeeText('Halaman');
        $response->assertSeeText('Media');
        $response->assertSeeText('Kategori');
        $response->assertSeeText('Tag');
        $response->assertSeeText('Pengguna');
    }

    public function test_editor_sees_taxonomy_navigation_but_not_users(): void
    {
        $editor = User::factory()->create([
            'role' => UserRole::Editor,
            'is_active' => true,
        ]);

        $response = $this->actingAs($editor, 'web')->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSeeText('Dashboard');
        $response->assertSeeText('Artikel');
        $response->assertSeeText('Halaman');
        $response->assertSeeText('Media');
        $response->assertSeeText('Kategori');
        $response->assertSeeText('Tag');
        $response->assertDontSeeText('Pengguna');
    }

    public function test_author_sees_content_and_media_navigation_only(): void
    {
        $author = User::factory()->create([
            'role' => UserRole::Author,
            'is_active' => true,
        ]);

        $response = $this->actingAs($author, 'web')->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSeeText('Dashboard');
        $response->assertSeeText('Artikel');
        $response->assertSeeText('Halaman');
        $response->assertSeeText('Media');
        $response->assertDontSeeText('Kategori');
        $response->assertDontSeeText('Tag');
        $response->assertDontSeeText('Pengguna');
    }
}
