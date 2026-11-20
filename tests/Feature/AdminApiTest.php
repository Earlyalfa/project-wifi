<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('users');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('pelanggan');
            $table->string('status')->default('aktif');
            $table->string('no_hp')->nullable();
            $table->string('alamat')->nullable();
            $table->string('foto_profil')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_admin_can_view_their_api_profile(): void
    {
        $user = new User;
        $user->forceFill([
            'id' => 10,
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'role' => 'admin',
            'status' => 'aktif',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/profile')
            ->assertOk()
            ->assertJsonPath('data.user.name', 'Administrator')
            ->assertJsonPath('data.user.role', 'admin');
    }

    public function test_employee_cannot_access_admin_api(): void
    {
        $user = new User;
        $user->forceFill([
            'id' => 11,
            'name' => 'Petugas WiFi',
            'email' => 'petugas@example.com',
            'role' => 'pegawai',
            'status' => 'aktif',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/profile')->assertForbidden();
    }

    public function test_admin_can_change_password_through_profile_api(): void
    {
        $user = User::create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password' => 'OldPassword123!',
            'role' => 'admin',
            'status' => 'aktif',
        ]);
        Sanctum::actingAs($user);

        $this->patchJson('/api/v1/admin/profile/password', [
            'current_password' => 'OldPassword123!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
    }

    public function test_admin_password_update_rejects_wrong_current_password_or_confirmation(): void
    {
        $user = User::create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password' => 'OldPassword123!',
            'role' => 'admin',
            'status' => 'aktif',
        ]);
        Sanctum::actingAs($user);

        $this->patchJson('/api/v1/admin/profile/password', [
            'current_password' => 'WrongPassword123!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.current_password.0', 'Kata sandi saat ini tidak sesuai.');

        $this->patchJson('/api/v1/admin/profile/password', [
            'current_password' => 'OldPassword123!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NotTheSame123!',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }
}
