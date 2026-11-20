<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminLaporanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('gangguans');
        Schema::dropIfExists('pembayarans');
        Schema::dropIfExists('pelanggans');
        Schema::dropIfExists('users');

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
            $table->string('nama');
            $table->string('paket')->nullable();
            $table->timestamps();
        });

        Schema::create('pembayarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pelanggan_id');
            $table->string('periode');
            $table->unsignedInteger('jumlah');
            $table->string('status');
            $table->string('metode_pembayaran')->nullable();
            $table->date('tanggal_bayar')->nullable();
            $table->timestamp('dibayar_at')->nullable();
            $table->text('catatan')->nullable();
            $table->string('diterima_oleh')->nullable();
            $table->unsignedBigInteger('diterima_oleh_id')->nullable();
            $table->timestamps();
        });

        Schema::create('gangguans', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('gangguans');
        Schema::dropIfExists('pembayarans');
        Schema::dropIfExists('pelanggans');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_report_shows_payment_receiver_name_instead_of_payment_note(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $employee = User::factory()->create(['name' => 'Nama Pegawai Uji', 'role' => 'pegawai', 'status' => 'aktif']);

        $customerId = DB::table('pelanggans')->insertGetId([
            'nama' => 'Pelanggan Uji',
            'paket' => '20 Mbps',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('pembayarans')->insert([
            'pelanggan_id' => $customerId,
            'periode' => 'November 2026',
            'jumlah' => 100000,
            'status' => 'lunas',
            'catatan' => 'Diterima tunai',
            'diterima_oleh' => 'Nama Pegawai Uji',
            'diterima_oleh_id' => $employee->id,
            'created_at' => '2026-11-06 10:00:00',
            'updated_at' => '2026-11-06 10:00:00',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.laporan', [
                'dari' => '2026-11-01',
                'sampai' => '2026-11-30',
            ]))
            ->assertOk()
            ->assertSee('Nama Pegawai Uji')
            ->assertDontSee('Diterima tunai');
    }

    public function test_lunas_report_includes_payments_made_by_both_employees_in_selected_period(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $firstEmployee = User::factory()->create(['name' => 'Pegawai Pertama', 'role' => 'pegawai', 'status' => 'aktif']);
        $secondEmployee = User::factory()->create(['name' => 'Pegawai Kedua', 'role' => 'pegawai', 'status' => 'aktif']);

        $customerId = DB::table('pelanggans')->insertGetId([
            'nama' => 'Pelanggan Uji',
            'paket' => '20 Mbps',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([$firstEmployee, $secondEmployee] as $index => $employee) {
            DB::table('pembayarans')->insert([
                'pelanggan_id' => $customerId,
                'periode' => 'November 2026',
                'jumlah' => 100000,
                'status' => 'lunas',
                'diterima_oleh' => $employee->name,
                'diterima_oleh_id' => $employee->id,
                'tanggal_bayar' => '2026-11-06',
                'dibayar_at' => '2026-11-06 10:00:00',
                'created_at' => $index === 0 ? '2026-11-06 10:00:00' : '2026-10-25 10:00:00',
                'updated_at' => '2026-11-06 10:00:00',
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.laporan', [
                'dari' => '2026-11-01',
                'sampai' => '2026-11-30',
                'jenis_laporan' => 'lunas',
            ]))
            ->assertOk()
            ->assertSee('Pegawai Pertama')
            ->assertSee('Pegawai Kedua');
    }
}
