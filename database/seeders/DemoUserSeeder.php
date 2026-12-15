<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    /**
     * Seed demo users only in local and testing environments.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $demoUsers = [
            [
                'name' => 'Demo Admin',
                'email' => 'admin@example.com',
                'role' => UserRole::Admin,
            ],
            [
                'name' => 'Demo Editor',
                'email' => 'editor@example.com',
                'role' => UserRole::Editor,
            ],
            [
                'name' => 'Demo Author',
                'email' => 'author@example.com',
                'role' => UserRole::Author,
            ],
        ];

        $demoPassword = env('DEMO_USER_PASSWORD', 'password');

        foreach ($demoUsers as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => $demoPassword,
                    'role' => $userData['role'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
