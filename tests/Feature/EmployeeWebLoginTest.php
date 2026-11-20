<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EmployeeWebLoginTest extends TestCase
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
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_employee_login_form_posts_expected_field_to_employee_login_route(): void
    {
        $this->get(route('pegawai.login'))
            ->assertOk()
            ->assertSee('action="'.route('pegawai.login.store').'"', false)
            ->assertSee('name="username"', false);
    }

    public function test_employee_can_login_through_employee_login_form_contract(): void
    {
        $employee = User::factory()->create([
            'role' => 'pegawai',
            'status' => 'aktif',
            'password' => 'Password123!',
        ]);

        $this->post(route('pegawai.login.store'), [
            'username' => $employee->email,
            'password' => 'Password123!',
        ])
            ->assertRedirect(route('pegawai.dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($employee);
    }
}
