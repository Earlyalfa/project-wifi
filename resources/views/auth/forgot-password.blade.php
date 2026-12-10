@extends('layouts.guest')

@section('title', 'Lupa Password')

@section('content')
    <div class="mb-6 text-center">
        <img src="{{ asset('images/logo-wifipay.png') }}" alt="Logo WiFiPay" class="mx-auto mb-2 h-16 w-16 rounded-full object-cover">
        <h1 class="text-xl font-extrabold text-[#252238]">Lupa <span class="text-[#61489e]">Password</span></h1>
        <p class="mt-1 text-xs text-slate-500">Masukkan email untuk menerima tautan reset password</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-600">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('password.email') }}" method="POST" class="flex flex-col gap-3">
        @csrf
        <label class="flex items-center gap-3 rounded-xl border border-[#e5e1ed] bg-white px-3.5 py-2.5 text-[#554576] transition focus-within:border-[#8c75c2] focus-within:ring-2 focus-within:ring-[#8c75c2]/20">
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                <path d="m3 7 9 6 9-6"></path>
            </svg>
            <input type="email" name="email" value="{{ old('email') }}" placeholder="Alamat email"
                   autocomplete="email" autofocus required
                   class="w-full border-0 bg-transparent p-0 text-sm text-[#252238] outline-none placeholder:text-slate-400 focus:ring-0">
        </label>

        <button type="submit"
                class="mt-1 w-full rounded-full bg-gradient-to-r from-[#7057ae] to-[#4e367e] py-2.5 text-sm font-bold text-white shadow-md shadow-[#4e367e]/20 transition hover:brightness-110">
            Kirim Tautan Reset
        </button>
    </form>

    <a href="{{ route('login') }}" class="mt-4 block text-center text-xs font-medium text-[#61489e] hover:text-[#422d70] hover:underline">
        Kembali ke login
    </a>
@endsection
