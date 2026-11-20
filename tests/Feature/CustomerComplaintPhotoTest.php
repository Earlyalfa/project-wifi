<?php

namespace Tests\Feature;

use App\Models\Pengaduan;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerComplaintPhotoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_customer_complaint_detail_renders_photo_from_storage_path(): void
    {
        $user = $this->createCustomer();
        $complaint = $this->createComplaint($user, 'pengaduan/bukti.jpg');

        $this->actingAs($user)
            ->get(route('pelanggan.pengaduan.show', $complaint))
            ->assertOk()
            ->assertSee('Foto Pendukung')
            ->assertSee('storage/pengaduan/bukti.jpg');
    }

    public function test_customer_complaint_detail_normalizes_legacy_storage_url(): void
    {
        $user = $this->createCustomer();
        $complaint = $this->createComplaint(
            $user,
            'http://localhost/wifi/public/storage/pengaduan/bukti-lama.jpg'
        );

        $this->actingAs($user)
            ->get(route('pelanggan.pengaduan.show', $complaint))
            ->assertOk()
            ->assertSee('storage/pengaduan/bukti-lama.jpg');
    }

    private function createCustomer(): User
    {
        $user = new User;
        $user->forceFill([
            'name' => 'Pelanggan Uji',
            'email' => 'pelanggan@example.com',
            'role' => 'pelanggan',
            'status' => 'aktif',
        ]);
        $user->save();

        return $user;
    }

    private function createComplaint(User $user, string $photo): Pengaduan
    {
        return Pengaduan::create([
            'user_id' => $user->id,
            'jenis_gangguan' => 'Internet',
            'judul_keluhan' => 'Koneksi lambat',
            'deskripsi' => 'Koneksi sering terputus.',
            'foto' => $photo,
            'status' => 'Menunggu',
        ]);
    }
}
