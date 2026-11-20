@extends('layouts.guest')

@section('title', 'Selamat Datang')
@section('compact-login', 'true')

@section('content')
    <div class="flex flex-col gap-4 max-w-xs mx-auto w-full">

        <a href="{{ route('login') }}"
           class="w-full rounded-full bg-gradient-to-r from-violet-600 to-violet-800 py-3 text-center font-semibold text-white shadow-md shadow-violet-200 transition hover:brightness-110">
            Masuk
        </a>

    </div>
@endsection