<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;
use LogicException;

class Pembayaran extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (self $pembayaran): void {
            if (
                $pembayaran->isDirty('status')
                && $pembayaran->status === 'lunas'
                && ! $pembayaran->diterima_oleh_id
            ) {
                $pencatat = Auth::user();
                if (! $pencatat) {
                    throw new LogicException('Pengguna pencatat pembayaran lunas tidak ditemukan.');
                }

                $pembayaran->diterima_oleh_id = $pencatat->id;
                $pembayaran->diterima_oleh = $pencatat->name;
            }
        });

        static::updating(function (self $pembayaran): void {
            if (
                $pembayaran->isDirty('status')
                && $pembayaran->status === 'lunas'
                && ! ($pembayaran->diterima_oleh_id ?? Auth::id())
            ) {
                throw new LogicException('Pengguna pencatat pembayaran lunas tidak ditemukan.');
            }
        });

        static::updated(function (self $pembayaran): void {
            if (! $pembayaran->wasChanged('status') || $pembayaran->status !== 'lunas') {
                return;
            }

            $pembayaran->catatKeuanganMasuk();
        });

        static::created(function (self $pembayaran): void {
            if ($pembayaran->status === 'lunas') {
                $pembayaran->catatKeuanganMasuk();
            }
        });
    }

    protected $fillable = [
        'pelanggan_id', 'periode', 'jumlah', 'kode_unik', 'total_bayar', 'status',
        'jatuh_tempo', 'metode_pembayaran', 'bukti_bayar', 'catatan', 'tanggal_bayar', 'dibayar_at',
        'diterima_oleh', 'diterima_oleh_id',
    ];

    protected $casts = [
        'jatuh_tempo' => 'date',
        'tanggal_bayar' => 'date',
        'dibayar_at' => 'datetime',
    ];

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public function penerima()
    {
        return $this->belongsTo(User::class, 'diterima_oleh_id');
    }

    public function keuangan(): HasOne
    {
        return $this->hasOne(Keuangan::class);
    }

    public function catatKeuanganMasuk(?int $pencatatId = null): void
    {
        $metode = $this->metode_pembayaran ?: 'Tidak diketahui';
        $tanggal = $this->tanggal_bayar ?? $this->dibayar_at ?? today();
        $userId = $this->diterima_oleh_id ?? Auth::id() ?? $pencatatId;

        if (! $userId) {
            throw new LogicException('Pengguna pencatat pembayaran lunas tidak ditemukan.');
        }

        Keuangan::firstOrCreate(
            ['pembayaran_id' => $this->getKey()],
            [
                'user_id' => $userId,
                'jenis' => 'masuk',
                'kategori' => 'Pembayaran Tagihan',
                'keterangan' => "Tagihan {$this->periode} pelanggan #{$this->pelanggan_id} ({$metode})",
                'jumlah' => $this->total_bayar ?? $this->jumlah,
                'tanggal' => $tanggal,
            ]
        );
    }
}
