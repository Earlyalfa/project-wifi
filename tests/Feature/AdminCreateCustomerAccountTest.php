<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminCreateCustomerAccountTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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

        Schema::create('pakets', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('status');
            $table->timestamps();
        });

        Schema::create('pelanggans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->foreignId('paket_id')->nullable();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->string('email')->nullable();
            $table->string('paket')->nullable();
            $table->unsignedTinyInteger('tagihan_jatuh_tempo')->nullable();
            $table->string('alamat')->nullable();
            $table->string('no_hp')->nullable();
            $table->string('foto_rumah')->nullable();
            $table->string('status');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('type');
            $table->string('icon');
            $table->string('color');
            $table->text('message');
            $table->string('url')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });

        Schema::create('pembayarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pelanggan_id');
            $table->string('periode');
            $table->unsignedInteger('jumlah');
            $table->string('status');
            $table->date('jatuh_tempo')->nullable();
            $table->timestamps();
        });

        Schema::create('gangguans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pelanggan_id');
            $table->string('no_tiket')->nullable();
            $table->string('keluhan')->nullable();
            $table->string('status')->nullable();
            $table->timestamp('tanggal_lapor')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('gangguans');
        Schema::dropIfExists('pembayarans');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('pelanggans');
        Schema::dropIfExists('pakets');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_admin_can_link_a_new_login_to_an_existing_customer_record_for_mobile_api_access(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'aktif',
        ]);
        $customer = Pelanggan::create([
            'kode' => 'CS-0003',
            'nama' => 'Pelanggan Lama',
            'status' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('ID '.$customer->id.' - CS-0003 - Pelanggan Lama')
            ->assertSee('existing_pelanggan_id');

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Pelanggan Lama',
                'email' => 'pelanggan@example.com',
                'password' => 'Password123!',
                'role' => 'pelanggan',
                'status' => 'aktif',
                'paket' => '',
                'existing_pelanggan_id' => $customer->id,
            ])
            ->assertRedirect(route('admin.users'));

        $account = User::where('email', 'pelanggan@example.com')->firstOrFail();
        $this->assertSame('pelanggan', $account->role);
        $this->assertDatabaseHas('pelanggans', [
            'id' => $customer->id,
            'user_id' => $account->id,
            'email' => 'pelanggan@example.com',
        ]);
        $this->assertSame(1, Pelanggan::where('user_id', $account->id)->count());

        Sanctum::actingAs($account);
        $this->getJson('/api/v1/customer/dashboard')
            ->assertOk()
            ->assertJsonPath('data.customer.id', $customer->id);
    }

    public function test_admin_can_link_an_existing_customer_login_to_an_unlinked_record(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'aktif',
        ]);
        $account = User::factory()->create([
            'name' => 'Pelanggan Lama',
            'email' => 'pelanggan@example.com',
            'role' => 'pelanggan',
            'status' => 'aktif',
        ]);
        $customer = Pelanggan::create([
            'kode' => 'CS-0003',
            'nama' => 'Pelanggan Lama',
            'status' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.edit', $account))
            ->assertOk()
            ->assertSee('Tautkan akun ke data pelanggan lama')
            ->assertSee('ID '.$customer->id.' - CS-0003 - Pelanggan Lama');

        $this->actingAs($admin)
            ->post(route('admin.users.link-customer', $account), [
                'pelanggan_id' => $customer->id,
            ])
            ->assertRedirect(route('admin.users.show', $account));

        $this->assertDatabaseHas('pelanggans', [
            'id' => $customer->id,
            'user_id' => $account->id,
            'email' => 'pelanggan@example.com',
        ]);

        Sanctum::actingAs($account);
        $this->getJson('/api/v1/customer/dashboard')
            ->assertOk()
            ->assertJsonPath('data.customer.id', $customer->id);
    }
}
