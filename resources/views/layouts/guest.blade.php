<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>WiFiPay - @yield('title', 'Selamat Datang')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="{{ View::hasSection('compact-login') ? 'bg-[#f3f4f8] min-h-screen flex items-center justify-center p-5' : 'bg-slate-100 min-h-screen flex items-center justify-center p-4 md:p-6' }}">

    @if (View::hasSection('compact-login'))
        <main class="flex w-full max-w-5xl flex-col overflow-hidden rounded-[30px] bg-white shadow-2xl shadow-slate-900/10 md:min-h-[430px] md:flex-row">
            <section class="relative flex min-h-[250px] flex-col overflow-hidden bg-gradient-to-br from-[#211b3c] via-[#3b2b68] to-[#573e91] px-7 py-6 text-white sm:px-10 md:min-h-0 md:w-[52%] md:px-11 md:py-8">
                <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full border border-white/10"></div>
                <div class="absolute -right-12 top-16 h-48 w-48 rounded-full bg-[#a99be8]/10 blur-2xl"></div>

                <div class="relative z-10 flex items-center gap-2.5">
                    <span class="flex h-10 w-14 items-center justify-center">
                        <img src="{{ asset('images/router-wifi-logo.png') }}" alt="Logo WiFiPay" class="h-full w-full object-contain">
                    </span>
                    <span class="text-xl font-extrabold tracking-tight">WiFi<span class="text-[#c9bdf1]">Pay</span></span>
                </div>

                <div class="relative z-10 mt-5 sm:mt-7">
                    <h2 class="text-3xl font-extrabold leading-tight sm:text-4xl">Selamat Datang!</h2>
                    <p class="mt-1.5 max-w-xs text-sm leading-5 text-[#e2ddf0] sm:text-base">
                        Sistem Management<br class="hidden sm:block"> Pembayaran WiFi
                    </p>
                    <div class="mt-5 flex items-center gap-3 text-xs leading-5 text-[#f1eef8] sm:mt-7">
                        <span class="h-9 w-1 rounded-full bg-[#b8a8ed]"></span>
                        <span>Kelola WiFi, Lebih Mudah<br>dan Terpercaya!</span>
                    </div>
                </div>

                <div class="pointer-events-none relative z-10 mt-auto flex flex-1 items-end justify-center pt-4">
                    <span class="absolute bottom-5 h-24 w-56 rounded-[50%] bg-[#ded6ef]/80 blur-2xl"></span>
                    <img src="{{ asset('images/router-wifi-logo.png') }}" alt="" aria-hidden="true" class="relative max-h-40 w-full max-w-64 object-contain drop-shadow-xl">
                </div>
                <div class="absolute -bottom-12 -left-12 h-32 w-32 rounded-full bg-[#a99be8]/15 blur-xl"></div>
            </section>

            <section class="flex flex-col justify-center bg-[#fbfbfd] px-6 py-7 sm:px-10 md:w-[48%] md:px-9">
                @yield('content')
            </section>
        </main>
    @else
    <div class="w-full max-w-4xl min-h-[550px] bg-white rounded-[32px] shadow-2xl overflow-hidden flex flex-col md:flex-row">

        {{-- PANEL KIRI --}}
        <div
            class="w-full md:w-1/2 relative overflow-hidden
                   bg-gradient-to-br from-[#1a1a2e] via-[#2b2550] to-[#4a3ca3]
                   p-10 flex flex-col text-white
                   shadow-[12px_0_35px_rgba(0,0,0,0.15)]">

            {{-- Nama Aplikasi --}}
            <h1 class="text-3xl font-extrabold tracking-tight">
                WiFi<span class="text-violet-300">Pay</span>
            </h1>

            {{-- Judul --}}
            <div class="mt-10">
                <h2 class="text-4xl font-extrabold leading-tight">
                    Selamat <span class="text-violet-300">Datang!</span>
                </h2>

                <p class="mt-4 text-base text-violet-200/90 leading-7">
                    Sistem Management Pembayaran WiFi
                </p>
            </div>

            {{-- Indikator --}}
            <div class="flex items-center gap-2 mt-7">
                <div class="w-10 h-1 rounded-full bg-violet-300"></div>
                <div class="w-2 h-2 rounded-full bg-violet-300"></div>
                <div class="w-2 h-2 rounded-full bg-violet-300 opacity-60"></div>
            </div>

            {{-- Logo --}}
            <div class="flex-1 flex items-center justify-center relative">

                {{-- Glow --}}
                <div class="absolute w-64 h-64 rounded-full bg-violet-500/20 blur-3xl"></div>

                {{-- Lingkaran --}}
                <div class="absolute w-72 h-72 rounded-full border border-violet-300/15"></div>

                <img
                    src="{{ asset('images/logo-wifipay.png') }}"
                    alt="WiFiPay"
                    class="relative z-10 w-52 h-52 object-contain drop-shadow-2xl transition duration-300 hover:scale-105">

            </div>

            {{-- Efek transisi ke panel kanan --}}
            <div class="absolute top-0 right-0 h-full w-12 bg-gradient-to-r from-transparent to-white/10 pointer-events-none"></div>

        </div>

        {{-- PANEL KANAN --}}
        <div class="w-full md:w-1/2 bg-[#FCFCFE] p-8 flex flex-col justify-center relative">

            {{-- Bayangan halus --}}
            <div class="absolute left-0 top-0 h-full w-px bg-violet-100/40"></div>

            @yield('content')

        </div>

    </div>
    @endif

</body>
</html>