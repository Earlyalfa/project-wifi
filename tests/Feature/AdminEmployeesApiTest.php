<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminEmployeesApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('users');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->string('role')->default('pelanggan');
            $table->string('status')->default('aktif');
            $table->string('no_hp')->nullable();
            $table->string('alamat')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_admin_can_get_employee_list_in_mobile_compatible_shapes(): void
    {
        $admin = $this->createUser('Admin', 'admin@example.com', 'admin');
        $employee = $this->createUser('Pegawai WiFi', 'pegawai@example.com', 'pegawai');
        $this->createUser('Pelanggan WiFi', 'pelanggan@example.com', 'pelanggan');
        Sanctum::actingAs($admin);

        foreach (['/api/v1/admin/employees', '/api/v1/employees'] as $uri) {
            $this->getJson($uri)
                ->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.0.id', $employee->id)
                ->assertJsonPath('data.0.user_id', $employee->id)
                ->assertJsonPath('data.0.name', 'Pegawai WiFi')
                ->assertJsonPath('data.0.nama', 'Pegawai WiFi')
                ->assertJsonPath('data.0.role', 'pegawai')
                ->assertJsonPath('employees.0.id', $employee->id)
                ->assertJsonPath('pegawai.0.id', $employee->id)
                ->assertJsonPath('items.0.id', $employee->id)
                ->assertJsonPath('meta.total', 1);
        }
    }

    public function test_non_admin_cannot_get_employee_list(): void
    {
        $employee = $this->createUser('Pegawai WiFi', 'pegawai@example.com', 'pegawai');
        Sanctum::actingAs($employee);

        $this->getJson('/api/v1/admin/employees')->assertForbidden();
        $this->getJson('/api/v1/employees')->assertForbidden();
    }

    private function createUser(string $name, string $email, string $role): User
    {
        $user = new User;
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'status' => 'aktif',
        ]);
        $user->save();

        return $user;
    }
}
