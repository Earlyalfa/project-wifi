<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengaduan;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminCrudApiTest extends TestCase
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
            $table->decimal('harga', 12, 2)->default(0);
            $table->text('deskripsi')->nullable();
            $table->string('status')->default('aktif');
            $table->timestamps();
        });

        Schema::create('pelanggans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->unique();
            $table->unsignedBigInteger('paket_id')->nullable();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->string('email')->nullable();
            $table->string('paket')->nullable();
            $table->unsignedTinyInteger('tagihan_jatuh_tempo')->nullable();
            $table->string('alamat')->nullable();
            $table->string('no_hp')->nullable();
            $table->string('foto_rumah')->nullable();
            $table->string('foto_profil')->nullable();
            $table->string('status')->default('aktif');
            $table->timestamps();
        });

        Schema::create('pembayarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pelanggan_id');
            $table->string('periode');
            $table->unsignedInteger('jumlah');
            $table->integer('kode_unik')->nullable();
            $table->integer('total_bayar')->nullable();
            $table->string('status')->default('belum_bayar');
            $table->date('jatuh_tempo')->nullable();
            $table->string('metode_pembayaran')->nullable();
            $table->string('bukti_bayar')->nullable();
            $table->text('catatan')->nullable();
            $table->date('tanggal_bayar')->nullable();
            $table->timestamp('dibayar_at')->nullable();
            $table->string('diterima_oleh')->nullable();
            $table->unsignedBigInteger('diterima_oleh_id')->nullable();
            $table->timestamps();
        });

        Schema::create('gangguans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pelanggan_id');
        });

        Schema::create('kunjungans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pelanggan_id');
        });

        Schema::create('pengaduans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('jenis_gangguan');
            $table->string('judul_keluhan');
            $table->text('deskripsi');
            $table->string('foto')->nullable();
            $table->string('status')->default('Menunggu');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('pengaduans');
        Schema::dropIfExists('kunjungans');
        Schema::dropIfExists('gangguans');
        Schema::dropIfExists('pembayarans');
        Schema::dropIfExists('pelanggans');
        Schema::dropIfExists('pakets');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_admin_can_create_update_and_delete_customer_records_and_link_a_login(): void
    {
        $this->actingAsAdmin();
        $account = User::create([
            'name' => 'Mobile Customer',
            'email' => 'mobile-customer@example.com',
            'password' => 'Password123!',
            'role' => 'pelanggan',
            'status' => 'aktif',
        ]);

        $created = $this->postJson('/api/v1/admin/customers', [
            'nama' => 'Mobile Customer',
            'user_id' => $account->id,
            'status' => 'aktif',
        ])
            ->assertCreated()
            ->assertJsonPath('data.nama', 'Mobile Customer')
            ->assertJsonPath('data.user.id', $account->id);

        $customerId = $created->json('data.id');

        $this->getJson('/api/v1/admin/customers/'.$customerId)
            ->assertOk()
            ->assertJsonPath('data.customer.id', $customerId);

        $this->patchJson('/api/v1/admin/customers/'.$customerId, [
            'nama' => 'Nama Diperbarui',
        ])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Nama Diperbarui');

        $this->assertDatabaseHas('users', [
            'id' => $account->id,
            'name' => 'Nama Diperbarui',
        ]);

        $unlinked = Pelanggan::create([
            'kode' => 'CS-TEST-DELETE',
            'nama' => 'Data Tanpa Akun',
            'status' => 'aktif',
        ]);

        $this->deleteJson('/api/v1/admin/customers/'.$unlinked->id)
            ->assertOk()
            ->assertJsonPath('message', 'Data pelanggan berhasil dihapus.');
    }

    public function test_mobile_customer_form_aliases_are_accepted_when_saving(): void
    {
        $this->actingAsAdmin();
        $package = \App\Models\Paket::create([
            'nama' => '20 Mbps',
            'harga' => 150000,
            'status' => 'aktif',
        ]);

        $this->postJson('/api/v1/admin/customers', [
            'name' => 'Novan',
            'email' => 'novan@example.com',
            'phone' => '08123456789',
            'address' => 'Singojuruh',
            'package' => '20 Mbps',
            'status' => 'Menunggu',
        ])
            ->assertCreated()
            ->assertJsonPath('data.nama', 'Novan')
            ->assertJsonPath('data.no_hp', '08123456789')
            ->assertJsonPath('data.alamat', 'Singojuruh')
            ->assertJsonPath('data.paket_id', $package->id)
            ->assertJsonPath('data.status', 'nonaktif');
    }

    public function test_admin_can_create_update_and_delete_unpaid_invoices(): void
    {
        $this->actingAsAdmin();
        $customer = Pelanggan::create([
            'kode' => 'CS-0001',
            'nama' => 'Pelanggan Uji',
            'status' => 'aktif',
        ]);

        $created = $this->postJson('/api/v1/admin/payments', [
            'pelanggan_id' => $customer->id,
            'periode' => 'November 2026',
            'jumlah' => 150000,
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'belum_bayar')
            ->assertJsonPath('data.jumlah', 150000);

        $paymentId = $created->json('data.id');

        $this->patchJson('/api/v1/admin/payments/'.$paymentId, [
            'jumlah' => 175000,
            'jatuh_tempo' => '2026-11-30',
        ])
            ->assertOk()
            ->assertJsonPath('data.jumlah', 175000)
            ->assertJsonPath('data.jatuh_tempo', '2026-11-30');

        $this->getJson('/api/v1/admin/payments/'.$paymentId)
            ->assertOk()
            ->assertJsonPath('data.jumlah', 175000);

        $this->deleteJson('/api/v1/admin/payments/'.$paymentId)
            ->assertOk();
        $this->assertDatabaseMissing('pembayarans', ['id' => $paymentId]);
    }

    public function test_admin_can_change_user_roles_and_customer_role_creates_linked_customer(): void
    {
        $this->actingAsAdmin();
        $user = User::create([
            'name' => 'Akun Baru',
            'email' => 'akun-baru@example.com',
            'password' => 'Password123!',
            'role' => 'pegawai',
            'status' => 'aktif',
            'no_hp' => '08123456789',
            'alamat' => 'Alamat Baru',
        ]);

        $this->putJson('/api/v1/admin/users/'.$user->id.'/role', [
            'role' => 'pelanggan',
        ])
            ->assertOk()
            ->assertJsonPath('role', 'pelanggan')
            ->assertJsonPath('user.role', 'pelanggan')
            ->assertJsonPath('data.user.role', 'pelanggan');

        $customer = Pelanggan::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Akun Baru', $customer->nama);
        $this->assertSame('08123456789', $customer->no_hp);

        $this->patchJson('/api/v1/admin/users/'.$user->id, [
            'name' => 'Nama Diperbarui',
            'role' => 'admin',
        ])
            ->assertOk()
            ->assertJsonPath('user.name', 'Nama Diperbarui')
            ->assertJsonPath('user.role', 'admin');

        $this->assertDatabaseHas('pelanggans', [
            'id' => $customer->id,
            'nama' => 'Nama Diperbarui',
        ]);

        $this->patchJson('/api/v1/admin/users/'.$user->id.'/status', [
            'status' => 'nonaktif',
        ])
            ->assertOk()
            ->assertJsonPath('user.status', 'nonaktif');
    }

    public function test_admin_mobile_aliases_return_customer_bill_and_complaint_lists(): void
    {
        $this->actingAsAdmin();
        $account = User::create([
            'name' => 'Pelanggan Uji',
            'email' => 'pelanggan-uji@example.com',
            'password' => 'Password123!',
            'role' => 'pelanggan',
            'status' => 'aktif',
        ]);
        $customer = Pelanggan::create([
            'user_id' => $account->id,
            'kode' => 'CS-ALIAS-1',
            'nama' => 'Pelanggan Uji',
            'status' => 'aktif',
        ]);
        $payment = Pembayaran::create([
            'pelanggan_id' => $customer->id,
            'periode' => 'November 2026',
            'jumlah' => 150000,
            'status' => 'belum_bayar',
        ]);
        $complaint = Pengaduan::create([
            'user_id' => $account->id,
            'jenis_gangguan' => 'Internet',
            'judul_keluhan' => 'Koneksi lambat',
            'deskripsi' => 'Internet lambat sejak pagi.',
            'status' => 'Menunggu',
        ]);

        foreach (['/api/v1/users', '/api/v1/admin/users'] as $uri) {
            $this->getJson($uri)
                ->assertOk()
                ->assertJsonPath('data.0.id', $account->id)
                ->assertJsonPath('users.0.role', 'pelanggan')
                ->assertJsonStructure(['items', 'pagination']);
        }

        foreach (['/api/v1/customers', '/api/v1/admin/customers'] as $uri) {
            $this->getJson($uri)
                ->assertOk()
                ->assertJsonPath('data.0.id', $customer->id)
                ->assertJsonPath('data.0.nama', 'Pelanggan Uji')
                ->assertJsonPath('customers.0.id', $customer->id);
        }

        foreach (['/api/v1/payments', '/api/v1/bills', '/api/v1/invoices', '/api/v1/admin/payments', '/api/v1/admin/bills'] as $uri) {
            $this->getJson($uri)
                ->assertOk()
                ->assertJsonPath('data.0.id', $payment->id)
                ->assertJsonPath('data.0.amount', 150000);
        }

        foreach (['/api/v1/complaints', '/api/v1/issues', '/api/v1/admin/complaints', '/api/v1/admin/issues'] as $uri) {
            $this->getJson($uri)
                ->assertOk()
                ->assertJsonPath('data.0.id', $complaint->id)
                ->assertJsonPath('data.0.judul_keluhan', 'Koneksi lambat')
                ->assertJsonPath('complaints.0.id', $complaint->id);
        }
    }

    public function test_non_admin_cannot_create_customer_records_or_invoices(): void
    {
        $employee = new User;
        $employee->forceFill([
            'id' => 20,
            'name' => 'Employee',
            'email' => 'employee@example.com',
            'role' => 'pegawai',
            'status' => 'aktif',
        ]);
        Sanctum::actingAs($employee);

        $this->postJson('/api/v1/admin/customers', [
            'nama' => 'Tidak Diizinkan',
            'status' => 'aktif',
        ])->assertForbidden();

        $this->postJson('/api/v1/admin/payments', [
            'pelanggan_id' => 1,
            'periode' => 'November 2026',
            'jumlah' => 150000,
        ])->assertForbidden();

        $this->getJson('/api/v1/users')->assertForbidden();
        $this->getJson('/api/v1/complaints')->assertOk();

        $customer = new User;
        $customer->forceFill([
            'id' => 21,
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'role' => 'pelanggan',
            'status' => 'aktif',
        ]);
        Sanctum::actingAs($customer);

        $this->getJson('/api/v1/complaints')->assertForbidden();
    }

    private function actingAsAdmin(): void
    {
        $admin = new User;
        $admin->forceFill([
            'id' => 1,
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'role' => 'admin',
            'status' => 'aktif',
        ]);

        Sanctum::actingAs($admin);
    }
}
