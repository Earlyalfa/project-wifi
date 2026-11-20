<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Keuangan;
use App\Models\Pembayaran;
use Illuminate\Http\Request;

class KeuanganController extends Controller
{
    public function index(Request $request)
    {
        Pembayaran::query()
            ->where('status', 'lunas')
            ->whereDoesntHave('keuangan')
            ->chunkById(100, function ($pembayarans) use ($request): void {
                foreach ($pembayarans as $pembayaran) {
                    $pembayaran->catatKeuanganMasuk($request->user()->id);
                }
            });

        $filters = $request->validate([
            'jenis' => ['nullable', 'in:masuk,keluar'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $query = Keuangan::with('pencatat')
            ->when($filters['jenis'] ?? null, fn ($query, $jenis) => $query->where('jenis', $jenis))
            ->when($filters['dari'] ?? null, fn ($query, $tanggal) => $query->whereDate('tanggal', '>=', $tanggal))
            ->when($filters['sampai'] ?? null, fn ($query, $tanggal) => $query->whereDate('tanggal', '<=', $tanggal));

        $transaksi = $query->orderByDesc('tanggal')->orderByDesc('id')->paginate(15)->withQueryString();

        $totalMasuk = Keuangan::where('jenis', 'masuk')->sum('jumlah');
        $totalKeluar = Keuangan::where('jenis', 'keluar')->sum('jumlah');

        return view('admin.keuangan.index', compact('transaksi', 'totalMasuk', 'totalKeluar'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateTransaction($request);
        $request->user()->keuangan()->create($validated);

        return redirect()->route('admin.keuangan.index')
            ->with('status', 'Transaksi keuangan berhasil dicatat.');
    }

    public function edit(Keuangan $keuangan)
    {
        return view('admin.keuangan.edit', compact('keuangan'));
    }

    public function update(Request $request, Keuangan $keuangan)
    {
        $keuangan->update($this->validateTransaction($request));

        return redirect()->route('admin.keuangan.index')
            ->with('status', 'Transaksi keuangan berhasil diperbarui.');
    }

    public function destroy(Keuangan $keuangan)
    {
        $keuangan->delete();

        return redirect()->route('admin.keuangan.index')
            ->with('status', 'Transaksi keuangan berhasil dihapus.');
    }

    private function validateTransaction(Request $request): array
    {
        return $request->validate([
            'jenis' => ['required', 'in:masuk,keluar'],
            'kategori' => ['required', 'string', 'max:100'],
            'keterangan' => ['required', 'string', 'max:500'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'tanggal' => ['required', 'date'],
        ]);
    }
}
