@extends('layouts.admin')

@section('title', 'Edit Transaksi Keuangan')
@section('page-title', 'Edit Transaksi Keuangan')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
        <form action="{{ route('admin.keuangan.update', $keuangan) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="jenis" class="block text-sm font-semibold text-slate-700 mb-1">Jenis transaksi</label>
                    <select id="jenis" name="jenis" required class="w-full rounded-lg border border-slate-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-violet-400">
                        <option value="masuk" {{ old('jenis', $keuangan->jenis) === 'masuk' ? 'selected' : '' }}>Uang Masuk</option>
                        <option value="keluar" {{ old('jenis', $keuangan->jenis) === 'keluar' ? 'selected' : '' }}>Uang Keluar</option>
                    </select>
                    @error('jenis') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="kategori" class="block text-sm font-semibold text-slate-700 mb-1">Kategori</label>
                    <input id="kategori" type="text" name="kategori" value="{{ old('kategori', $keuangan->kategori) }}" maxlength="100" required
                           class="w-full rounded-lg border border-slate-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-violet-400">
                    @error('kategori') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="jumlah" class="block text-sm font-semibold text-slate-700 mb-1">Jumlah (Rp)</label>
                    <input id="jumlah" type="number" name="jumlah" value="{{ old('jumlah', $keuangan->jumlah) }}" min="1" max="999999999999" step="1" required
                           class="w-full rounded-lg border border-slate-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-violet-400">
                    @error('jumlah') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tanggal" class="block text-sm font-semibold text-slate-700 mb-1">Tanggal</label>
                    <input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal', $keuangan->tanggal->toDateString()) }}" required
                           class="w-full rounded-lg border border-slate-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-violet-400">
                    @error('tanggal') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label for="keterangan" class="block text-sm font-semibold text-slate-700 mb-1">Keterangan</label>
                    <textarea id="keterangan" name="keterangan" rows="3" maxlength="500" required
                              class="w-full rounded-lg border border-slate-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-violet-400">{{ old('keterangan', $keuangan->keterangan) }}</textarea>
                    @error('keterangan') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex gap-3 mt-6">
                <a href="{{ route('admin.keuangan.index') }}" class="flex-1 text-center border border-slate-200 text-slate-600 font-semibold py-2.5 rounded-lg text-sm hover:bg-slate-50">Batal</a>
                <button type="submit" class="flex-1 bg-violet-600 hover:bg-violet-700 text-white font-semibold py-2.5 rounded-lg text-sm transition-colors">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection
