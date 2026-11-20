<?php

namespace Tests\Feature;

use App\Models\Gangguan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengaduan;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmployeeMobileDataApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('keuangans');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->string('role')->default('pelanggan');
            $table->string('status')->default('aktif');
            $table->timestamps();
        });

        Schema::create('pelanggans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('kode');
            $table->string('nama');
            $table->string('no_hp')->nullable();
            $table->timestamps();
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

        Schema::create('gangguans', function (Blueprint $table) {
            $table->id();
            $table->string('no_tiket');
            $table->unsignedBigInteger('pelanggan_id');
            $table->unsignedBigInteger('pengaduan_id')->nullable();
            $table->text('keluhan');
            $table->timestamp('tanggal_lapor')->nullable();
            $table->string('status')->default('menunggu');
            $table->timestamps();
        });

        Schema::create('pembayarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pelanggan_id');
            $table->string('periode');
            $table->unsignedInteger('jumlah')->default(0);
            $table->unsignedInteger('total_bayar')->nullable();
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

        Schema::create('keuangans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('jenis');
            $table->string('kategori');
            $table->string('keterangan');
            $table->unsignedBigInteger('jumlah');
            $table->date('tanggal');
            $table->unsignedBigInteger('pembayaran_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('kunjungans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pelanggan_id')->nullable();
            $table->unsignedBigInteger('pegawai_id')->nullable();
            $table->string('status')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('waktu_kunjungan')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('type');
            $table->string('icon')->nullable();
            $table->string('color')->nullable();
            $table->text('message');
            $table->string('url')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('kunjungans');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('keuangans');
        Schema::dropIfExists('pembayarans');
        Schema::dropIfExists('gangguans');
        Schema::dropIfExists('pengaduans');
        Schema::dropIfExists('pelanggans');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_employee_mobile_dashboard_and_issue_alias_return_compatible_data(): void
    {
        $employee = new User;
        $employee->forceFill([
            'id' => 10,
            'name' => 'Pegawai Uji',
            'email' => 'pegawai@example.com',
            'role' => 'pegawai',
            'status' => 'aktif',
        ]);
        Sanctum::actingAs($employee);

        $customerAccount = User::create([
            'name' => 'Pelanggan Uji',
            'email' => 'customer@example.com',
            'password' => 'password',
            'role' => 'pelanggan',
            'status' => 'aktif',
        ]);
        $customer = Pelanggan::create([
            'user_id' => $customerAccount->id,
            'kode' => 'CS-001',
            'nama' => 'Pelanggan Uji',
            'no_hp' => '08123456789',
        ]);
        $complaint = Pengaduan::create([
            'user_id' => $customerAccount->id,
            'jenis_gangguan' => 'Internet',
            'judul_keluhan' => 'Internet lambat',
            'deskripsi' => 'Koneksi terputus-putus.',
            'status' => 'Menunggu',
        ]);
        $issue = Gangguan::create([
            'no_tiket' => 'TKT-0001',
            'pelanggan_id' => $customer->id,
            'pengaduan_id' => $complaint->id,
            'keluhan' => 'Internet lambat - Koneksi terputus-putus.',
            'tanggal_lapor' => now(),
            'status' => 'menunggu',
        ]);

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('summary.customers', 1)
            ->assertJsonPath('data.summary.waiting_issues_today', 1)
            ->assertJsonPath('recent_issues.0.issue_id', $issue->id);

        foreach (['/api/v1/issues', '/api/v1/employee/issues'] as $uri) {
            $this->getJson($uri)
                ->assertOk()
                ->assertJsonPath('data.0.id', $issue->id)
                ->assertJsonPath('data.0.ticket_number', 'TKT-0001')
                ->assertJsonPath('data.0.pelanggan.name', 'Pelanggan Uji')
                ->assertJsonPath('data.0.pengaduan.judul_keluhan', 'Internet lambat')
                ->assertJsonPath('gangguan.0.id', $issue->id)
                ->assertJsonStructure(['pagination']);
        }

        foreach (['/api/v1/complaints', '/api/v1/employee/complaints'] as $uri) {
            $this->getJson($uri)
                ->assertOk()
                ->assertJsonPath('data.0.id', $complaint->id)
                ->assertJsonPath('data.0.judul_keluhan', 'Internet lambat')
                ->assertJsonPath('data.0.pelanggan.nama', 'Pelanggan Uji')
                ->assertJsonPath('pengaduan.0.id', $complaint->id)
                ->assertJsonStructure(['pagination']);
        }

        $this->getJson('/api/v1/employee/dashboard')
            ->assertOk()
            ->assertJsonPath('data.recent_complaints.0.id', $complaint->id)
            ->assertJsonPath('pengaduan_terbaru.0.id', $complaint->id)
            ->assertJsonPath('summary.open_complaints', 1);

        $this->patchJson('/api/v1/employee/complaints/'.$complaint->id.'/status', [
            'status' => 'diproses',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'Diproses');

        $this->patchJson('/api/v1/issues/'.$issue->id.'/status', [
            'status' => 'diproses',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'diproses');

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaint->id,
            'status' => 'Diproses',
        ]);

        $payment = Pembayaran::create([
            'pelanggan_id' => $customer->id,
            'periode' => 'November 2026',
            'jumlah' => 150000,
            'status' => 'belum_bayar',
        ]);
        $this->assertDatabaseCount('keuangans', 0);

        $this->postJson('/api/v1/employee/payments/ID_TAGIHAN/cash-confirm', [
            'nominal_diterima' => 150000,
        ])->assertNotFound();

        $this->postJson('/api/v1/employee/payments/'.$payment->id.'/cash-confirm', [
            'nominal_diterima' => 200000,
            'catatan' => 'Dibayar tunai',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'lunas')
            ->assertJsonPath('data.metode_pembayaran', 'Tunai')
            ->assertJsonPath('tagihan.id', $payment->id);

        $this->assertDatabaseHas('pembayarans', [
            'id' => $payment->id,
            'status' => 'lunas',
            'metode_pembayaran' => 'Tunai',
            'diterima_oleh_id' => $employee->id,
        ]);
        $this->assertDatabaseHas('keuangans', [
            'pembayaran_id' => $payment->id,
            'user_id' => $employee->id,
            'jenis' => 'masuk',
            'kategori' => 'Pembayaran Tagihan',
            'jumlah' => 150000,
        ]);
        $payment->update(['catatan' => 'Catatan tambahan']);
        $this->assertSame(1, \App\Models\Keuangan::where('pembayaran_id', $payment->id)->count());

        $paidAtCreation = Pembayaran::create([
            'pelanggan_id' => $customer->id,
            'periode' => 'Januari 2027',
            'jumlah' => 175000,
            'status' => 'lunas',
        ]);
        $this->assertDatabaseHas('keuangans', [
            'pembayaran_id' => $paidAtCreation->id,
            'user_id' => $employee->id,
            'jenis' => 'masuk',
            'jumlah' => 175000,
        ]);
        $paidAtCreation->update(['catatan' => 'Pembayaran sudah diterima']);
        $this->assertSame(1, \App\Models\Keuangan::where('pembayaran_id', $paidAtCreation->id)->count());

        $this->assertDatabaseHas('kunjungans', [
            'pelanggan_id' => $customer->id,
            'pegawai_id' => $employee->id,
            'status' => 'tagihan_dibayar',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customerAccount->id,
            'type' => 'pembayaran',
        ]);

        $underpaid = Pembayaran::create([
            'pelanggan_id' => $customer->id,
            'periode' => 'Desember 2026',
            'jumlah' => 150000,
            'status' => 'belum_bayar',
        ]);

        $this->postJson('/api/v1/employee/payments/'.$underpaid->id.'/cash-confirm', [
            'nominal_diterima' => 100000,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nominal_diterima');

        $this->assertDatabaseHas('pembayarans', [
            'id' => $underpaid->id,
            'status' => 'belum_bayar',
        ]);
    }
}
