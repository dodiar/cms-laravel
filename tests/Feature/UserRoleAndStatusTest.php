<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserRoleAndStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_be_created_for_all_three_roles_with_factory(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->editor()->create();
        $author = User::factory()->author()->create();
        $inactive = User::factory()->inactive()->create();

        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue($admin->is_active);

        $this->assertSame(UserRole::Editor, $editor->role);
        $this->assertTrue($editor->is_active);

        $this->assertSame(UserRole::Author, $author->role);
        $this->assertTrue($author->is_active);

        $this->assertFalse($inactive->is_active);
    }

    public function test_user_defaults_to_author_role_and_active_status(): void
    {
        $user = User::create([
            'name' => 'Default User',
            'email' => 'default-user@example.com',
            'password' => 'secret-password',
        ]);

        $freshUser = $user->fresh();

        $this->assertSame(UserRole::Author, $freshUser->role);
        $this->assertTrue($freshUser->is_active);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'author',
            'is_active' => 1,
        ]);
    }

    public function test_password_is_hashed_and_not_stored_as_plain_text(): void
    {
        $plainPassword = 'my-secret-password';

        $user = User::create([
            'name' => 'Hashed Password User',
            'email' => 'hashed@example.com',
            'password' => $plainPassword,
        ]);

        $rawPassword = $user->getRawOriginal('password');

        $this->assertNotSame($plainPassword, $rawPassword);
        $this->assertTrue(Hash::check($plainPassword, $rawPassword));
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create([
            'email' => 'unique@example.com',
        ]);

        $this->expectException(QueryException::class);

        User::factory()->create([
            'email' => 'unique@example.com',
        ]);
    }

    public function test_demo_seeder_seeds_all_roles_in_testing_environment(): void
    {
        $this->seed(DemoUserSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@example.com',
            'role' => 'admin',
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'editor@example.com',
            'role' => 'editor',
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'author@example.com',
            'role' => 'author',
            'is_active' => 1,
        ]);
    }

    public function test_demo_seeder_does_not_run_in_production_environment(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            app(DatabaseSeeder::class)->run();
            app(DemoUserSeeder::class)->run();

            $this->assertDatabaseCount('users', 0);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
