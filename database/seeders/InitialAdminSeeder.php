<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class InitialAdminSeeder extends Seeder
{
    public function run(): void
    {
        $name = config('services.initial_admin.name');
        $email = config('services.initial_admin.email');
        $password = config('services.initial_admin.password');

        if (! is_string($name) || trim($name) === ''
            || ! is_string($email) || trim($email) === ''
            || ! is_string($password) || $password === '') {
            throw new RuntimeException(
                'Set INITIAL_ADMIN_NAME, INITIAL_ADMIN_EMAIL, and INITIAL_ADMIN_PASSWORD before seeding the initial admin.'
            );
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => 'admin',
                'status' => 'aktif',
                'email_verified_at' => now(),
            ]
        );
    }
}
