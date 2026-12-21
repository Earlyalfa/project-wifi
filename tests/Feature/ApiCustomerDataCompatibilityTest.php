<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiCustomerDataCompatibilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('pembayarans');
        Schema::dropIfExists('pelanggans');
        Schema::dropIfExists('pakets');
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
            $table->string('foto_profil')->nullable();
            $table->timestamps();
        });

        Schema::create('pakets', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->unsignedBigInteger('harga');
            $table->timestamps();
        });

        Schema::create('pelanggans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('paket_id')->nullable()->constrained('pakets')->nullOnDelete();
            $table->string('kode')->nullable();
            $table->string('nama')->nullable();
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
            $table->foreignId('pelanggan_id')->constrained()->cascadeOnDelete();
            $table->string('periode');
            $table->unsignedInteger('jumlah');
            $table->unsignedInteger('total_bayar')->nullable();
            $table->string('status')->default('belum_bayar');
            $table->date('jatuh_tempo')->nullable();
            $table->string('metode_pembayaran')->nullable();
            $table->date('tanggal_bayar')->nullable();
            $table->timestamp('dibayar_at')->nullable();
            $table->string('bukti_bayar')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('kunjungans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pelanggan_id');
            $table->unsignedBigInteger('pegawai_id')->nullable();
            $table->string('status')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('waktu_kunjungan')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('pembayarans');
        Schema::dropIfExists('kunjungans');
        Schema::dropIfExists('pelanggans');
        Schema::dropIfExists('pakets');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_customer_profile_is_available_in_mobile_compatible_shapes(): void
    {
        [$user, $customer] = $this->createCustomer();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/customer/profile')
            ->assertOk()
            ->assertJsonPath('customer.id', $customer->id)
            ->assertJsonPath('customer.pelanggan_id', $customer->id)
            ->assertJsonPath('customer.nama', 'Pelanggan Uji')
            ->assertJsonPath('pelanggan.id', $customer->id)
            ->assertJsonPath('data.id', $customer->id)
            ->assertJsonPath('data.user.role', 'pelanggan');
    }

    public function test_customer_bills_are_available_in_mobile_compatible_shapes(): void
    {
        [$user, $customer] = $this->createCustomer();
        $payment = Pembayaran::create([
            'pelanggan_id' => $customer->id,
            'periode' => 'November 2026',
            'jumlah' => 150000,
            'status' => 'belum_bayar',
            'jatuh_tempo' => '2026-11-10',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/customer/bills')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', $payment->id)
            ->assertJsonPath('data.0.payment_id', $payment->id)
            ->assertJsonPath('data.0.pelanggan_id', $customer->id)
            ->assertJsonPath('data.0.periode', 'November 2026')
            ->assertJsonPath('data.0.period', 'November 2026')
            ->assertJsonPath('data.0.jumlah', 150000)
            ->assertJsonPath('data.0.amount', 150000)
            ->assertJsonPath('data.0.due_date', '2026-11-10')
            ->assertJsonPath('bills.0.id', $payment->id)
            ->assertJsonPath('tagihan.0.id', $payment->id);
    }

    public function test_employee_can_open_customer_details_using_qr_code_or_database_id(): void
    {
        [, $customer] = $this->createCustomer();
        $employee = new User;
        $employee->forceFill([
            'name' => 'Pegawai Uji',
            'email' => 'employee@example.com',
            'role' => 'pegawai',
            'status' => 'aktif',
        ]);
        $employee->save();
        Sanctum::actingAs($employee);

        $this->getJson('/api/v1/employee/customers/'.$customer->kode)
            ->assertOk()
            ->assertJsonPath('customer.id', $customer->id)
            ->assertJsonPath('customer.kode', $customer->kode);

        $this->getJson('/api/v1/employee/customers/'.$customer->id)
            ->assertOk()
            ->assertJsonPath('customer.id', $customer->id);
    }

    private function createCustomer(): array
    {
        $user = new User;
        $user->forceFill([
            'name' => 'Nama Akun',
            'email' => 'customer@example.com',
            'role' => 'pelanggan',
            'status' => 'aktif',
            'no_hp' => '08123456789',
            'alamat' => 'Alamat Uji',
        ]);
        $user->save();

        $customer = Pelanggan::create([
            'user_id' => $user->id,
            'kode' => 'CS-0001',
            'nama' => 'Pelanggan Uji',
            'email' => $user->email,
            'status' => 'aktif',
        ]);

        return [$user, $customer];
    }
}
