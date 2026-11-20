<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ApiLoginResponseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('pelanggan');
            $table->string('status')->default('aktif');
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_login_returns_token_and_user_role_at_top_level_and_in_data(): void
    {
        User::create([
            'name' => 'Pelanggan Uji',
            'email' => 'pelanggan@example.com',
            'password' => Hash::make('password-uji'),
            'role' => 'pelanggan',
            'status' => 'aktif',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'pelanggan@example.com',
            'password' => 'password-uji',
            'device_name' => 'test-mobile',
        ])
            ->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.role', 'pelanggan')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.role', 'pelanggan')
            ->assertJsonStructure(['token', 'user' => ['id', 'role'], 'data' => ['token', 'user' => ['role']]]);
    }

    public function test_mobile_login_alias_returns_access_token_and_user_role(): void
    {
        User::create([
            'name' => 'Pelanggan Uji',
            'email' => 'pelanggan@example.com',
            'password' => Hash::make('password-uji'),
            'role' => 'pelanggan',
            'status' => 'aktif',
        ]);

        $this->postJson('/api/v1/login', [
            'email' => 'pelanggan@example.com',
            'password' => 'password-uji',
            'device_name' => 'test-mobile',
        ])
            ->assertOk()
            ->assertJsonPath('user.role', 'pelanggan')
            ->assertJsonPath('data.user.role', 'pelanggan')
            ->assertJsonStructure(['token', 'access_token', 'user' => ['id', 'role']]);
    }
}
