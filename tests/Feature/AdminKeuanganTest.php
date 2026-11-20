<?php

namespace Tests\Feature;

use App\Models\Keuangan;
use App\Models\Pembayaran;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminKeuanganTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('keuangans');
        Schema::dropIfExists('pembayarans');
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

        Schema::create('keuangans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('pembayaran_id')->nullable()->unique();
            $table->enum('jenis', ['masuk', 'keluar']);
            $table->string('kategori', 100);
            $table->string('keterangan', 500);
            $table->unsignedBigInteger('jumlah');
            $table->date('tanggal');
            $table->timestamps();
            $table->index(['jenis', 'tanggal']);
        });

        Schema::create('pembayarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pelanggan_id');
            $table->string('periode');
            $table->unsignedInteger('jumlah');
            $table->unsignedInteger('total_bayar')->nullable();
            $table->string('status')->default('belum_bayar');
            $table->string('metode_pembayaran')->nullable();
            $table->date('tanggal_bayar')->nullable();
            $table->timestamp('dibayar_at')->nullable();
            $table->string('diterima_oleh')->nullable();
            $table->unsignedBigInteger('diterima_oleh_id')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('keuangans');
        Schema::dropIfExists('pembayarans');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_admin_can_create_update_and_delete_manual_cash_entries(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $this->actingAs($admin);

        $this->post(route('admin.keuangan.store'), [
            'jenis' => 'keluar',
            'kategori' => 'Operasional',
            'keterangan' => 'Pembelian kabel',
            'jumlah' => 250000,
            'tanggal' => '2026-11-02',
        ])->assertRedirect(route('admin.keuangan.index'));

        $entry = Keuangan::firstOrFail();
        $this->assertSame($admin->id, $entry->user_id);
        $this->assertSame(250000, $entry->jumlah);

        $this->put(route('admin.keuangan.update', $entry), [
            'jenis' => 'masuk',
            'kategori' => 'Lain-lain',
            'keterangan' => 'Pengembalian biaya',
            'jumlah' => 100000,
            'tanggal' => '2026-11-01',
        ])->assertRedirect(route('admin.keuangan.index'));

        $this->assertDatabaseHas('keuangans', [
            'id' => $entry->id,
            'jenis' => 'masuk',
            'jumlah' => 100000,
        ]);

        $this->delete(route('admin.keuangan.destroy', $entry))
            ->assertRedirect(route('admin.keuangan.index'));

        $this->assertDatabaseMissing('keuangans', ['id' => $entry->id]);
    }

    public function test_only_admin_can_access_manual_cash_management(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'status' => 'aktif']);

        $this->actingAs($pegawai)
            ->get(route('admin.keuangan.index'))
            ->assertForbidden();
    }

    public function test_finance_page_shows_manual_cash_totals(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        Keuangan::create([
            'user_id' => $admin->id,
            'jenis' => 'masuk',
            'kategori' => 'Lain-lain',
            'keterangan' => 'Pemasukan',
            'jumlah' => 500000,
            'tanggal' => '2026-11-01',
        ]);
        Keuangan::create([
            'user_id' => $admin->id,
            'jenis' => 'keluar',
            'kategori' => 'Gaji',
            'keterangan' => 'Gaji pegawai',
            'jumlah' => 200000,
            'tanggal' => '2026-11-02',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.keuangan.index'))
            ->assertOk()
            ->assertSee('Total Kas Masuk')
            ->assertSee('Rp 500.000')
            ->assertSee('Rp 200.000')
            ->assertSee('Rp 300.000');
    }

    public function test_paid_payment_is_automatically_recorded_on_admin_finance_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $this->actingAs($admin);

        $payment = Pembayaran::create([
            'pelanggan_id' => 42,
            'periode' => 'November 2026',
            'jumlah' => 175000,
            'status' => 'menunggu_verifikasi',
            'metode_pembayaran' => 'QRIS',
            'tanggal_bayar' => '2026-11-14',
        ]);

        $payment->update(['status' => 'lunas']);

        $this->assertDatabaseHas('keuangans', [
            'pembayaran_id' => $payment->id,
            'user_id' => $admin->id,
            'jenis' => 'masuk',
            'kategori' => 'Pembayaran Tagihan',
            'jumlah' => 175000,
        ]);
        $entry = Keuangan::where('pembayaran_id', $payment->id)->firstOrFail();
        $this->assertSame('2026-11-14', $entry->tanggal->toDateString());

        $this->get(route('admin.keuangan.index'))
            ->assertOk()
            ->assertSee('Total Kas Masuk')
            ->assertSee('Rp 175.000')
            ->assertSee('Pembayaran Tagihan')
            ->assertSee('Tagihan November 2026 pelanggan #42 (QRIS)');
    }

    public function test_admin_finance_page_records_existing_paid_payments_without_duplicates(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $paymentId = DB::table('pembayarans')->insertGetId([
            'pelanggan_id' => 42,
            'periode' => 'Oktober 2026',
            'jumlah' => 125000,
            'status' => 'lunas',
            'metode_pembayaran' => 'Tunai',
            'tanggal_bayar' => '2026-10-31',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.keuangan.index'))
            ->assertOk()
            ->assertSee('Rp 125.000')
            ->assertSee('Tagihan Oktober 2026 pelanggan #42 (Tunai)');

        $this->get(route('admin.keuangan.index'))->assertOk();

        $this->assertDatabaseHas('keuangans', [
            'pembayaran_id' => $paymentId,
            'user_id' => $admin->id,
            'jenis' => 'masuk',
            'jumlah' => 125000,
        ]);
        $this->assertSame(1, Keuangan::where('pembayaran_id', $paymentId)->count());
    }
}
