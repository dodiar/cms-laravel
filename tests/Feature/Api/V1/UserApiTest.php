<?php

namespace Tests\Feature\Api\V1;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_admin_can_access_admin_user_endpoints_and_delete_is_not_available(): void
    {
        $target = User::factory()->author()->create();

        $this->getJson('/api/v1/admin/users')->assertUnauthorized();
        $this->postJson('/api/v1/admin/users', [])->assertUnauthorized();
        $this->getJson("/api/v1/admin/users/{$target->id}")->assertUnauthorized();
        $this->putJson("/api/v1/admin/users/{$target->id}", [])->assertUnauthorized();

        foreach ([
            User::factory()->editor()->create(),
            User::factory()->author()->create(),
            User::factory()->admin()->inactive()->create(),
        ] as $user) {
            Sanctum::actingAs($user);

            $this->getJson('/api/v1/admin/users')->assertForbidden();
            $this->postJson('/api/v1/admin/users', [
                'name' => 'New User',
                'email' => 'new@example.com',
                'password' => 'secret-pass',
                'role' => 'author',
            ])->assertForbidden();
            $this->getJson("/api/v1/admin/users/{$target->id}")->assertForbidden();
            $this->putJson("/api/v1/admin/users/{$target->id}", ['name' => 'Changed'])->assertForbidden();
            $this->putJson('/api/v1/admin/users/999999', [])->assertForbidden();
        }

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->deleteJson("/api/v1/admin/users/{$target->id}")->assertMethodNotAllowed();
    }

    public function test_admin_can_list_create_show_and_update_users_without_exposing_password_or_token(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Super Admin', 'email' => 'super@example.com']);
        $editor = User::factory()->editor()->create(['name' => 'Chief Editor', 'email' => 'chief@example.com']);
        $inactiveAuthor = User::factory()->author()->inactive()->create(['name' => 'Inactive Writer', 'email' => 'inactive@example.com']);

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/users?role=editor&is_active=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $editor->id)
            ->assertJsonMissingPath('data.0.password')
            ->assertJsonMissingPath('data.0.remember_token');

        $this->getJson('/api/v1/admin/users?search=Inactive')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $inactiveAuthor->id);

        $this->getJson('/api/v1/admin/users?search[]=admin')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $createResponse = $this->postJson('/api/v1/admin/users', [
            'name' => 'New Writer',
            'email' => '  Writer@Example.com ',
            'password' => 'initial-password-123',
            'role' => 'author',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.name', 'New Writer')
            ->assertJsonPath('data.email', 'writer@example.com')
            ->assertJsonPath('data.role', 'author')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.token');

        $newUserId = $createResponse->json('data.id');
        $newUser = User::findOrFail($newUserId);
        $this->assertNotSame('initial-password-123', $newUser->getRawOriginal('password'));
        $this->assertTrue(Hash::check('initial-password-123', $newUser->password));

        $this->getJson("/api/v1/admin/users/{$newUserId}")
            ->assertOk()
            ->assertJsonPath('data.email', 'writer@example.com')
            ->assertJsonMissingPath('data.password');

        $this->putJson("/api/v1/admin/users/{$newUserId}", [
            'name' => 'Promoted Editor',
            'role' => 'editor',
            'is_active' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Promoted Editor')
            ->assertJsonPath('data.role', 'editor')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonMissingPath('data.password');
    }

    public function test_user_validation_and_404_and_concurrent_email_conflict(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/users/999999')->assertNotFound();
        $this->putJson('/api/v1/admin/users/999999', [])->assertNotFound();

        $this->postJson('/api/v1/admin/users', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'role' => 'superhero',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password', 'role']);

        $insertedConflict = false;
        User::creating(function (User $user) use (&$insertedConflict): void {
            if (! $insertedConflict && $user->email === 'race@example.com') {
                $insertedConflict = true;
                DB::table('users')->insert([
                    'name' => 'Race Winner',
                    'email' => 'race@example.com',
                    'password' => Hash::make('password123'),
                    'role' => UserRole::Author->value,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        $this->postJson('/api/v1/admin/users', [
            'name' => 'Race Loser',
            'email' => 'race@example.com',
            'password' => 'password123',
            'role' => 'author',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_last_active_admin_cannot_be_deactivated_or_demoted(): void
    {
        $soleAdmin = User::factory()->admin()->create();
        Sanctum::actingAs($soleAdmin);

        $this->putJson("/api/v1/admin/users/{$soleAdmin->id}", [
            'is_active' => false,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['is_active']);

        $this->putJson("/api/v1/admin/users/{$soleAdmin->id}", [
            'role' => 'editor',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);

        $this->assertTrue($soleAdmin->fresh()->is_active);
        $this->assertSame(UserRole::Admin, $soleAdmin->fresh()->role);

        $secondAdmin = User::factory()->admin()->create();

        $this->putJson("/api/v1/admin/users/{$secondAdmin->id}", [
            'role' => 'editor',
        ])
            ->assertOk()
            ->assertJsonPath('data.role', 'editor');

        $this->putJson("/api/v1/admin/users/{$soleAdmin->id}", [
            'is_active' => false,
            'role' => 'author',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['is_active', 'role']);
    }

    public function test_deactivating_user_revokes_existing_tokens_and_blocks_private_access(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->editor()->create();

        $editorToken = $editor->createToken('editor-device')->plainTextToken;

        $this->withToken($editorToken)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.id', $editor->id);

        $this->app['auth']->forgetGuards();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/admin/users/{$editor->id}", [
                'is_active' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withToken($editorToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_resetting_password_revokes_existing_tokens_and_allows_login_with_new_password(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->editor()->create([
            'email' => 'reset-target@example.com',
            'password' => 'old-password-123',
            'remember_token' => 'old-remember-token',
        ]);

        $oldToken = $editor->createToken('old-device')->plainTextToken;

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/admin/users/{$editor->id}", [
                'password' => 'new-password-456',
            ])
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertNotSame('old-remember-token', $editor->fresh()->remember_token);

        $this->app['auth']->forgetGuards();

        $this->withToken($oldToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'reset-target@example.com',
            'password' => 'old-password-123',
            'device_name' => 'device',
        ])->assertUnauthorized();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'reset-target@example.com',
            'password' => 'new-password-456',
            'device_name' => 'device',
        ])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_concurrent_deactivation_during_login_does_not_leave_usable_token_after_reactivation(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->editor()->create([
            'email' => 'race-login@example.com',
            'password' => 'secret-pass-123',
            'is_active' => true,
        ]);

        $deactivatedDuringLogin = false;
        User::retrieved(function (User $retrieved) use ($editor, &$deactivatedDuringLogin): void {
            if (! $deactivatedDuringLogin && $retrieved->is($editor)) {
                $deactivatedDuringLogin = true;
                DB::table('users')
                    ->where('id', $editor->id)
                    ->update(['is_active' => false]);
            }
        });

        $this->postJson('/api/v1/auth/login', [
            'email' => 'race-login@example.com',
            'password' => 'secret-pass-123',
            'device_name' => 'race-device',
        ])->assertForbidden();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/admin/users/{$editor->id}", ['is_active' => true])
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_password_exceeding_72_bytes_is_rejected_on_create_and_update(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->author()->create();
        Sanctum::actingAs($admin);

        $tooLongAscii = str_repeat('a', 73);
        $tooLongMultibyte = str_repeat('é', 37); // 37 chars, 74 bytes
        $exactLimitMultibyte = str_repeat('é', 36); // 36 chars, 72 bytes

        $this->postJson('/api/v1/admin/users', [
            'name' => 'Too Long ASCII',
            'email' => 'ascii73@example.com',
            'password' => $tooLongAscii,
            'role' => 'author',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->postJson('/api/v1/admin/users', [
            'name' => 'Too Long UTF8',
            'email' => 'utf74@example.com',
            'password' => $tooLongMultibyte,
            'role' => 'author',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->postJson('/api/v1/admin/users', [
            'name' => 'Exact UTF8',
            'email' => 'utf72@example.com',
            'password' => $exactLimitMultibyte,
            'role' => 'author',
        ])->assertCreated();

        $this->putJson("/api/v1/admin/users/{$target->id}", [
            'password' => $tooLongMultibyte,
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->putJson("/api/v1/admin/users/{$target->id}", [
            'password' => $exactLimitMultibyte,
        ])->assertOk();
    }

    public function test_two_admins_updated_in_sequence_always_preserve_at_least_one_active_admin(): void
    {
        $adminOne = User::factory()->admin()->create();
        $adminTwo = User::factory()->admin()->create();

        Sanctum::actingAs($adminOne);

        $this->putJson("/api/v1/admin/users/{$adminTwo->id}", [
            'is_active' => false,
        ])->assertOk();

        $this->putJson("/api/v1/admin/users/{$adminOne->id}", [
            'is_active' => false,
        ])->assertUnprocessable()->assertJsonValidationErrors(['is_active']);

        $this->assertSame(
            1,
            User::where('role', UserRole::Admin)->where('is_active', true)->count()
        );
    }
}
