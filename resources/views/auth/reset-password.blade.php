@extends('layouts.guest')

@section('title', 'Reset Password')

@section('content')
    <div class="mb-6 text-center">
        <img src="{{ asset('images/logo-wifipay.png') }}" alt="Logo WiFiPay" class="mx-auto mb-2 h-16 w-16 rounded-full object-cover">
        <h1 class="text-xl font-extrabold text-[#252238]">Reset <span class="text-[#61489e]">Password</span></h1>
        <p class="mt-1 text-xs text-slate-500">Masukkan password baru untuk akun Anda</p>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-600">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('password.update') }}" method="POST" class="flex flex-col gap-3">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <input type="email" name="email" value="{{ old('email', $email) }}" placeholder="Alamat email"
               autocomplete="email" required autofocus
               class="w-full rounded-xl border border-[#e5e1ed] bg-white px-3.5 py-2.5 text-sm text-[#252238] outline-none placeholder:text-slate-400 focus:border-[#8c75c2] focus:ring-2 focus:ring-[#8c75c2]/20">

        <input type="password" name="password" placeholder="Password baru" autocomplete="new-password" required
               class="w-full rounded-xl border border-[#e5e1ed] bg-white px-3.5 py-2.5 text-sm text-[#252238] outline-none placeholder:text-slate-400 focus:border-[#8c75c2] focus:ring-2 focus:ring-[#8c75c2]/20">

        <input type="password" name="password_confirmation" placeholder="Konfirmasi password baru"
               autocomplete="new-password" required
               class="w-full rounded-xl border border-[#e5e1ed] bg-white px-3.5 py-2.5 text-sm text-[#252238] outline-none placeholder:text-slate-400 focus:border-[#8c75c2] focus:ring-2 focus:ring-[#8c75c2]/20">

        <button type="submit"
                class="mt-1 w-full rounded-full bg-gradient-to-r from-[#7057ae] to-[#4e367e] py-2.5 text-sm font-bold text-white shadow-md shadow-[#4e367e]/20 transition hover:brightness-110">
            Simpan Password Baru
        </button>
    </form>
@endsection
