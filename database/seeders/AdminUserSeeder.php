<?php

namespace Database\Seeders;

use App\Enums\SystemRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $username = config('auth.admin_seed.username');
        $password = config('auth.admin_seed.password');

        if (! is_string($username) || ! filter_var($username, FILTER_VALIDATE_EMAIL) || ! is_string($password) || $password === '') {
            throw new RuntimeException('Set ADMIN_USERNAME to an email address and ADMIN_PASSWORD to a non-empty password before seeding.');
        }

        $username = strtolower($username);
        $existingUser = User::where('email', $username)->first();

        if ($existingUser) {
            if ($existingUser->role !== SystemRole::Admin) {
                throw new RuntimeException('The configured admin email belongs to an existing non-admin user.');
            }

            return;
        }

        $admin = new User;
        $admin->name = 'Admin';
        $admin->email = $username;
        $admin->password = $password;
        $admin->role = SystemRole::Admin;
        $admin->email_verified_at = now();
        $admin->save();
    }
}
