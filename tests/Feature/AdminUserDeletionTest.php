<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminUserDeletionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['notifications', 'pembayarans', 'kunjungans', 'pengaduans', 'pelanggans', 'users'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('role')->default('pelanggan');
            $table->string('status')->default('aktif');
            $table->timestamps();
        });

        Schema::create('pelanggans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('nama');
        });

        Schema::create('pengaduans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
        });

        Schema::create('kunjungans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pegawai_id');
        });

        Schema::create('pembayarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('diterima_oleh_id')->nullable();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
        });
    }

    protected function tearDown(): void
    {
        foreach (['notifications', 'pembayarans', 'kunjungans', 'pengaduans', 'pelanggans', 'users'] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_delete_button_is_shown_for_other_users_on_admin_users_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $user = User::factory()->create(['role' => 'pegawai', 'status' => 'aktif']);

        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('aria-label="Hapus pengguna '.$user->name.'"', false)
            ->assertSee('title="Hapus"', false);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $user))
            ->assertRedirect(route('admin.users'));

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_cannot_delete_the_account_currently_in_use(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_can_filter_users_by_role_and_show_all_users(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Penguji',
            'email' => 'admin-penguji@example.com',
            'role' => 'admin',
            'status' => 'aktif',
        ]);
        User::factory()->create([
            'name' => 'Pegawai Penguji',
            'email' => 'pegawai-penguji@example.com',
            'role' => 'pegawai',
            'status' => 'aktif',
        ]);
        User::factory()->create([
            'name' => 'Pelanggan Penguji',
            'email' => 'pelanggan-penguji@example.com',
            'role' => 'pelanggan',
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.users', ['role' => 'pegawai']))
            ->assertOk()
            ->assertSee('value="pegawai" selected', false);
        preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $response->getContent(), $matches);
        $this->assertStringContainsString('Pegawai Penguji', $matches[1] ?? '');
        $this->assertStringNotContainsString('Pelanggan Penguji', $matches[1] ?? '');
        $this->assertStringNotContainsString('Admin Penguji', $matches[1] ?? '');

        $response = $this->get(route('admin.users', ['role' => 'pelanggan']))->assertOk();
        preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $response->getContent(), $matches);
        $this->assertStringContainsString('Pelanggan Penguji', $matches[1] ?? '');
        $this->assertStringNotContainsString('Pegawai Penguji', $matches[1] ?? '');
        $this->assertStringNotContainsString('Admin Penguji', $matches[1] ?? '');

        $response = $this->get(route('admin.users', ['role' => 'admin']))->assertOk();
        preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $response->getContent(), $matches);
        $this->assertStringContainsString('Admin Penguji', $matches[1] ?? '');
        $this->assertStringNotContainsString('Pegawai Penguji', $matches[1] ?? '');
        $this->assertStringNotContainsString('Pelanggan Penguji', $matches[1] ?? '');

        $response = $this->get(route('admin.users', ['role' => 'all']))->assertOk();
        preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $response->getContent(), $matches);
        $this->assertStringContainsString('Admin Penguji', $matches[1] ?? '');
        $this->assertStringContainsString('Pegawai Penguji', $matches[1] ?? '');
        $this->assertStringContainsString('Pelanggan Penguji', $matches[1] ?? '');
    }
}
