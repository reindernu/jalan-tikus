<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Identity\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        /** @phpstan-ignore larastan.noEnvCallsOutsideOfConfig */
        $email = env('ADMIN_EMAIL');
        /** @phpstan-ignore larastan.noEnvCallsOutsideOfConfig */
        $password = env('ADMIN_PASSWORD');

        if (empty($email) || empty($password)) {
            $this->command->error('ADMIN_EMAIL and ADMIN_PASSWORD must both be set in .env to seed the admin user.');

            return;
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'first_name' => 'Admin',
                'last_name' => 'User',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]
        );

        $user->assignRole('superadmin');
    }
}
