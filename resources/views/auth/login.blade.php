@extends('layouts.guest')

@section('title', 'Log In')
@section('compact-login', 'true')

@section('content')
    <div class="mb-6 text-center">
        <img src="{{ asset('images/logo-wifipay.png') }}" alt="Logo WiFiPay" class="mx-auto mb-2 h-16 w-16 rounded-full object-cover">
        <h1 class="text-xl font-extrabold text-[#252238]">Login ke <span class="text-[#61489e]">WiFiPay</span></h1>
        <p class="mt-1 text-xs text-slate-500">Masuk untuk mengakses akun Anda</p>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-600">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">
            {{ session('status') }}
        </div>
    @endif

    <form action="{{ url('/login') }}" method="POST" class="flex flex-col gap-3">
        @csrf

        <label class="flex items-center gap-3 rounded-xl border border-[#e5e1ed] bg-white px-3.5 py-2.5 text-[#554576] transition focus-within:border-[#8c75c2] focus-within:ring-2 focus-within:ring-[#8c75c2]/20">
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <circle cx="12" cy="8" r="4"></circle><path d="M5 21a7 7 0 0 1 14 0"></path>
            </svg>
            <input type="email" name="email" value="{{ old('email') }}" placeholder="Email atau Username" autocomplete="username"
                   class="w-full border-0 bg-transparent p-0 text-sm text-[#252238] outline-none placeholder:text-slate-400 focus:ring-0"
                   required autofocus>
        </label>

        <label class="flex items-center gap-3 rounded-xl border border-[#e5e1ed] bg-white px-3.5 py-2.5 text-[#554576] transition focus-within:border-[#8c75c2] focus-within:ring-2 focus-within:ring-[#8c75c2]/20">
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 1 1 8 0v3"></path>
            </svg>
            <input id="login-password" type="password" name="password" placeholder="Password" autocomplete="current-password"
                   class="w-full border-0 bg-transparent p-0 text-sm text-[#252238] outline-none placeholder:text-slate-400 focus:ring-0"
                   required>
            <button type="button" class="shrink-0 text-[#7259ab] transition hover:text-[#4e367e]" aria-label="Tampilkan password" aria-pressed="false" onclick="toggleLoginPassword(this)">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle>
                </svg>
            </button>
        </label>

        <div class="flex items-center justify-between text-[11px]">
            <label class="flex items-center gap-1.5 text-slate-600">
                <input type="checkbox" name="remember" value="1" class="h-3 w-3 rounded border-slate-300 text-[#61489e] focus:ring-[#8c75c2]">
                Ingat saya
            </label>
            <a href="{{ route('password.request') }}" class="font-medium text-[#61489e] hover:text-[#422d70] hover:underline">Lupa password?</a>
        </div>

        <button type="submit"
                class="mt-1 w-full rounded-full bg-gradient-to-r from-[#7057ae] to-[#4e367e] py-2.5 text-sm font-bold text-white shadow-md shadow-[#4e367e]/20 transition hover:brightness-110">
            Masuk
        </button>
    </form>

    <script>
        function toggleLoginPassword(button) {
            const password = document.getElementById('login-password');
            const isVisible = password.type === 'text';
            password.type = isVisible ? 'password' : 'text';
            button.setAttribute('aria-pressed', String(!isVisible));
            button.setAttribute('aria-label', isVisible ? 'Tampilkan password' : 'Sembunyikan password');
        }
    </script>
@endsection
