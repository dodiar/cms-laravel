<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TestingEnvironmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_testing_environment_uses_dedicated_mysql_database(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('mysql', config('database.default'));

        $activeDatabase = DB::connection()->getDatabaseName();

        $this->assertNotSame('cms_laravel', $activeDatabase);
        $this->assertSame(config('database.connections.mysql.database'), $activeDatabase);
        $this->assertSame(1, DB::selectOne('SELECT 1 AS ok')->ok);
    }

    public function test_migrations_and_database_writes_work_in_testing_database(): void
    {
        $user = User::factory()->create([
            'email' => 'testing-check@example.com',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'testing-check@example.com',
        ]);
    }
}
