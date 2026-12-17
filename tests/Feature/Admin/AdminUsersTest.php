<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_inactive_user_cannot_access_admin_users(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('admin.login'));

        $inactiveAdmin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => false,
        ]);

        $this->actingAs($inactiveAdmin, 'web')
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_editor_and_author_are_forbidden_from_all_user_management_routes(): void
    {
        $target = User::factory()->create(['role' => UserRole::Author, 'is_active' => true]);

        foreach ([UserRole::Editor, UserRole::Author] as $role) {
            $actor = User::factory()->create(['role' => $role, 'is_active' => true]);

            $this->actingAs($actor, 'web')->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($actor, 'web')->get(route('admin.users.create'))->assertForbidden();
            $this->actingAs($actor, 'web')->post(route('admin.users.store'), [
                'name' => 'Baru',
                'email' => "baru-{$role->value}@example.com",
                'password' => 'secret-password',
                'password_confirmation' => 'secret-password',
                'role' => UserRole::Author->value,
            ])->assertForbidden();
            $this->actingAs($actor, 'web')->get(route('admin.users.edit', ['id' => $target->id]))->assertForbidden();
            $this->actingAs($actor, 'web')->put(route('admin.users.update', ['id' => $target->id]), [
                'name' => 'Diubah',
            ])->assertForbidden();
        }
    }

    public function test_admin_can_list_filter_create_and_edit_users_without_exposing_passwords(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

        $createResponse = $this->actingAs($admin, 'web')->post(route('admin.users.store'), [
            'name' => 'Editor Baru',
            'email' => '  EDITOR.BARU@example.com ',
            'password' => 'initial-secret-123',
            'password_confirmation' => 'initial-secret-123',
            'role' => UserRole::Editor->value,
            'is_active' => '1',
        ]);

        $createdUser = User::where('email', 'editor.baru@example.com')->firstOrFail();

        $createResponse->assertRedirect(route('admin.users.edit', ['id' => $createdUser->id]));
        $this->assertTrue(Hash::check('initial-secret-123', $createdUser->password));

        $indexResponse = $this->actingAs($admin, 'web')->get(route('admin.users.index', [
            'search' => 'editor.baru',
            'role' => UserRole::Editor->value,
            'is_active' => '1',
        ]));
        $indexResponse->assertOk();
        $indexResponse->assertSeeText('Editor Baru');
        $indexResponse->assertDontSee('initial-secret-123');
        $indexResponse->assertDontSee($createdUser->password);

        $editPage = $this->actingAs($admin, 'web')->get(route('admin.users.edit', ['id' => $createdUser->id]));
        $editPage->assertOk();
        $editPage->assertDontSee('initial-secret-123');
        $editPage->assertDontSee($createdUser->password);

        $this->actingAs($admin, 'web')->put(route('admin.users.update', ['id' => $createdUser->id]), [
            'name' => 'Editor Diperbarui',
            'email' => 'editor.baru@example.com',
            'role' => UserRole::Editor->value,
            'is_active' => '1',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('admin.users.edit', ['id' => $createdUser->id]));

        $this->assertSame('Editor Diperbarui', $createdUser->fresh()->name);
        $this->assertTrue(Hash::check('initial-secret-123', $createdUser->fresh()->password));
    }

    public function test_last_active_admin_cannot_be_deactivated_or_demoted(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

        $demoteResponse = $this->actingAs($admin, 'web')
            ->from(route('admin.users.edit', ['id' => $admin->id]))
            ->put(route('admin.users.update', ['id' => $admin->id]), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => UserRole::Editor->value,
                'is_active' => '1',
            ]);

        $demoteResponse->assertRedirect(route('admin.users.edit', ['id' => $admin->id]));
        $demoteResponse->assertSessionHasErrors('role');
        $this->assertSame(UserRole::Admin, $admin->fresh()->role);

        $deactivateResponse = $this->actingAs($admin, 'web')
            ->from(route('admin.users.edit', ['id' => $admin->id]))
            ->put(route('admin.users.update', ['id' => $admin->id]), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => UserRole::Admin->value,
                'is_active' => '0',
            ]);

        $deactivateResponse->assertRedirect(route('admin.users.edit', ['id' => $admin->id]));
        $deactivateResponse->assertSessionHasErrors('is_active');
        $this->assertTrue($admin->fresh()->isActive());
    }

    public function test_deactivating_and_resetting_password_revoke_tokens_and_invalidate_web_sessions(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $target = User::factory()->create([
            'email' => 'target-user@example.com',
            'password' => 'old-password-123',
            'role' => UserRole::Author,
            'is_active' => true,
        ]);

        $target->createToken('postman');

        $this->actingAs($admin, 'web')->put(route('admin.users.update', ['id' => $target->id]), [
            'name' => $target->name,
            'email' => $target->email,
            'role' => UserRole::Author->value,
            'is_active' => '1',
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ])->assertRedirect(route('admin.users.edit', ['id' => $target->id]));

        $this->assertSame(0, $target->tokens()->count());
        $this->assertTrue(Hash::check('new-password-456', $target->fresh()->password));

        // Deactivate target user and verify tokens are revoked.
        $target->createToken('second-token');
        $this->actingAs($admin, 'web')->put(route('admin.users.update', ['id' => $target->id]), [
            'name' => $target->name,
            'email' => $target->email,
            'role' => UserRole::Author->value,
            'is_active' => '0',
        ])->assertRedirect(route('admin.users.edit', ['id' => $target->id]));

        $this->assertFalse($target->fresh()->isActive());
        $this->assertSame(0, $target->tokens()->count());

        // Delete route does not exist in MVP.
        $this->actingAs($admin, 'web')
            ->delete("/admin/users/{$target->id}")
            ->assertStatus(405);

        Auth::guard('web')->logout();
        session()->invalidate();

        $this->post(route('admin.login.store'), [
            'email' => 'target-user@example.com',
            'password' => 'new-password-456',
        ])->assertSessionHasErrors('email');
    }

    public function test_mismatched_password_confirmation_is_rejected_on_create_and_edit(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $target = User::factory()->create([
            'password' => 'original-secret-123',
            'role' => UserRole::Editor,
            'is_active' => true,
        ]);

        $createResponse = $this->actingAs($admin, 'web')
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), [
                'name' => 'Gagal Konfirmasi',
                'email' => 'gagal-konfirmasi@example.com',
                'password' => 'secret-password-1',
                'password_confirmation' => 'secret-password-2',
                'role' => UserRole::Author->value,
                'is_active' => '1',
            ]);

        $createResponse->assertRedirect(route('admin.users.create'));
        $createResponse->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'gagal-konfirmasi@example.com']);

        $updateResponse = $this->actingAs($admin, 'web')
            ->from(route('admin.users.edit', ['id' => $target->id]))
            ->put(route('admin.users.update', ['id' => $target->id]), [
                'name' => $target->name,
                'email' => $target->email,
                'role' => UserRole::Editor->value,
                'is_active' => '1',
                'password' => 'new-secret-1',
                'password_confirmation' => 'new-secret-2',
            ]);

        $updateResponse->assertRedirect(route('admin.users.edit', ['id' => $target->id]));
        $updateResponse->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('original-secret-123', $target->fresh()->password));
    }
}
