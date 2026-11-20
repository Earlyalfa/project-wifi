@extends('layouts.admin')

@section('title', 'Keuangan')
@section('page-title', 'Keuangan')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
        <div class="w-10 h-10 rounded-xl bg-emerald-100 flex items-center justify-center mb-3">
            <i data-lucide="trending-up" class="w-5 h-5 text-emerald-600"></i>
        </div>
        <p class="text-xs text-slate-400 font-medium">Total Kas Masuk</p>
        <p class="text-2xl font-bold text-slate-800 mt-1">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</p>
    </div>
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
        <div class="w-10 h-10 rounded-xl bg-rose-100 flex items-center justify-center mb-3">
            <i data-lucide="trending-down" class="w-5 h-5 text-rose-600"></i>
        </div>
        <p class="text-xs text-slate-400 font-medium">Total Kas Keluar</p>
        <p class="text-2xl font-bold text-slate-800 mt-1">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</p>
    </div>
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
        <div class="w-10 h-10 rounded-xl bg-violet-100 flex items-center justify-center mb-3">
            <i data-lucide="wallet" class="w-5 h-5 text-violet-600"></i>
        </div>
        <p class="text-xs text-slate-400 font-medium">Saldo Kas</p>
        <p class="text-2xl font-bold text-slate-800 mt-1">Rp {{ number_format($totalMasuk - $totalKeluar, 0, ',', '.') }}</p>
    </div>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 mb-6">
    <div class="flex items-center gap-2 mb-4">
        <div class="w-8 h-8 rounded-lg bg-violet-100 flex items-center justify-center">
            <i data-lucide="plus" class="w-4 h-4 text-violet-600"></i>
        </div>
        <div>
            <h2 class="font-semibold text-slate-800">Catat Transaksi Manual</h2>
            <p class="text-xs text-slate-500">Pembayaran yang lunas tercatat otomatis sebagai uang masuk; transaksi lain dapat dicatat manual.</p>
        </div>
    </div>

    <form action="{{ route('admin.keuangan.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-6 gap-4 items-end">
        @csrf
        <div>
            <label for="jenis" class="block text-sm font-medium text-slate-700 mb-1">Jenis</label>
            <select id="jenis" name="jenis" required class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-violet-400">
                <option value="masuk" {{ old('jenis') === 'masuk' ? 'selected' : '' }}>Uang Masuk</option>
                <option value="keluar" {{ old('jenis') === 'keluar' ? 'selected' : '' }}>Uang Keluar</option>
            </select>
            @error('jenis') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="kategori" class="block text-sm font-medium text-slate-700 mb-1">Kategori</label>
            <input id="kategori" type="text" name="kategori" value="{{ old('kategori') }}" maxlength="100" required placeholder="Contoh: Gaji, Operasional"
                   class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-violet-400">
            @error('kategori') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="jumlah" class="block text-sm font-medium text-slate-700 mb-1">Jumlah (Rp)</label>
            <input id="jumlah" type="number" name="jumlah" value="{{ old('jumlah') }}" min="1" max="999999999999" step="1" required placeholder="Contoh: 1500000"
                   class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-violet-400">
            @error('jumlah') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="tanggal" class="block text-sm font-medium text-slate-700 mb-1">Tanggal</label>
            <input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required
                   class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-violet-400">
            @error('tanggal') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
        </div>
        <div class="md:col-span-2 xl:col-span-2">
            <label for="keterangan" class="block text-sm font-medium text-slate-700 mb-1">Keterangan</label>
            <input id="keterangan" type="text" name="keterangan" value="{{ old('keterangan') }}" maxlength="500" required placeholder="Catatan transaksi"
                   class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-violet-400">
            @error('keterangan') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
        </div>
        <div class="md:col-span-2 xl:col-span-6 flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 bg-violet-600 hover:bg-violet-700 text-white font-semibold px-5 py-2.5 rounded-lg text-sm transition-colors">
                <i data-lucide="save" class="w-4 h-4"></i>
                Simpan Transaksi
            </button>
        </div>
    </form>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-4">
        <div>
            <h2 class="font-semibold text-slate-800">Riwayat Transaksi Kas</h2>
            <p class="text-xs text-slate-500 mt-1">Ringkasan kas di atas menghitung seluruh transaksi, termasuk pembayaran lunas.</p>
        </div>
        <form action="{{ route('admin.keuangan.index') }}" method="GET" class="grid grid-cols-2 md:grid-cols-4 gap-2">
            <select name="jenis" aria-label="Filter jenis transaksi" class="rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-400">
                <option value="">Semua jenis</option>
                <option value="masuk" {{ request('jenis') === 'masuk' ? 'selected' : '' }}>Uang masuk</option>
                <option value="keluar" {{ request('jenis') === 'keluar' ? 'selected' : '' }}>Uang keluar</option>
            </select>
            <input type="date" name="dari" aria-label="Dari tanggal" value="{{ request('dari') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-400">
            <input type="date" name="sampai" aria-label="Sampai tanggal" value="{{ request('sampai') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-400">
            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-violet-600 hover:bg-violet-700 text-white font-semibold px-3 py-2 rounded-lg text-sm">Filter</button>
                <a href="{{ route('admin.keuangan.index') }}" class="flex-1 text-center border border-slate-200 text-slate-600 px-3 py-2 rounded-lg text-sm hover:bg-slate-50">Reset</a>
            </div>
        </form>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            Periksa kembali data transaksi yang dimasukkan.
        </div>
    @endif

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 bg-slate-50">
                <tr>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">Jenis</th>
                    <th class="px-4 py-3">Kategori / Keterangan</th>
                    <th class="px-4 py-3">Pencatat</th>
                    <th class="px-4 py-3 text-right">Jumlah</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($transaksi as $item)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $item->tanggal->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $item->jenis === 'masuk' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                {{ $item->jenis === 'masuk' ? 'Masuk' : 'Keluar' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-700">{{ $item->kategori }}</p>
                            <p class="text-xs text-slate-500">{{ $item->keterangan }}</p>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $item->pencatat->name }}</td>
                        <td class="px-4 py-3 text-right font-semibold whitespace-nowrap {{ $item->jenis === 'masuk' ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $item->jenis === 'masuk' ? '+' : '-' }} Rp {{ number_format($item->jumlah, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('admin.keuangan.edit', $item) }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    Edit
                                </a>
                                <form action="{{ route('admin.keuangan.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus catatan transaksi ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-400">Belum ada transaksi keuangan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $transaksi->links() }}</div>
</div>
@endsection
