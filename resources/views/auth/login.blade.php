@extends('layouts.app')
@section('title', 'Masuk | MonSI')

@section('content')
<div class="w-full max-w-3xl">
    <div class="sheet overflow-hidden grid grid-cols-1 md:grid-cols-12">
        <div class="md:col-span-5 bg-[#2A2B22] text-white p-6 sm:p-8 flex flex-col justify-between gap-6">
            <div>
                <a href="{{ route('landing') }}" class="inline-flex items-center gap-2.5">
                    <img src="/images/monsi-logo-light.png?v=4" alt="MonSI" width="42" height="42" class="shrink-0">
                    <span class="font-bold text-lg tracking-tight text-white">MonSI</span>
                </a>
                <div class="font-tech text-[10px] uppercase text-[#D4ED57] mt-6">PORTAL LAB SKRIPSI</div>
                <h1 class="text-xl font-bold text-white mt-2 leading-snug">
                    Masuk ke Portal Lab Skripsi
                </h1>
                <p class="text-xs text-[#D1D5DB] mt-2 leading-relaxed">
                    Satu akun untuk memantau kehadiran Wi-Fi lab, logbook harian, grafik progres skripsi, dan persetujuan bimbingan.
                </p>
            </div>

            <div class="pt-4 border-t border-white/15 text-[11px] font-mono-data text-[#DCE8AD] space-y-1">
                <div>Mahasiswa: masuk dengan NIM atau email.</div>
                <div>Dosen &amp; Admin: masuk dengan email akun.</div>
            </div>
        </div>

        <div class="md:col-span-7 p-6 sm:p-8 bg-white">
            <h2 class="text-base font-bold text-[#111827] mb-1">Kredensial Akun</h2>
            <p class="text-xs text-[#4B5563] mb-5">Isi email atau NIM beserta password Anda.</p>

            @if($errors->any())
                <div role="alert" class="mb-4 px-3.5 py-2.5 rounded-lg bg-[#FFE4E6] border border-[#FDA4AF] text-xs text-[#9F1239]">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="identifier" class="block text-xs font-semibold text-[#122026] mb-1">Email atau NIM</label>
                    <input id="identifier" name="identifier" type="text" value="{{ old('identifier') }}" required autofocus class="field" placeholder="20220001 atau dosen@lab.local">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-[#122026] mb-1">Password</label>
                    <input id="password" name="password" type="password" required class="field" placeholder="Masukkan password">
                </div>

                <label for="remember" class="flex items-center gap-2 text-xs text-[#4B5E63]">
                    <input id="remember" type="checkbox" name="remember" class="rounded border-[#CFD6D0]">
                    Tetap masuk di perangkat ini
                </label>

                <button type="submit" class="btn-primary w-full">Masuk ke Dashboard</button>
            </form>

            <div class="mt-5 pt-4 border-t border-[#C9CFC6] flex flex-wrap items-center justify-between gap-2 text-xs">
                <a href="{{ route('register') }}" class="font-semibold text-[#5A6A18] hover:underline">Daftar mahasiswa baru</a>
                <a href="{{ route('verify.show') }}" class="font-semibold text-[#5A6A18] hover:underline">Aktivasi kode email</a>
            </div>
        </div>
    </div>

    @if(! app()->isProduction())
        <div class="mt-4 sheet-inset p-4 text-xs text-[#4B5E63] flex flex-wrap gap-x-6 gap-y-1">
            <span class="font-semibold text-[#122026]">Akun demo lokal:</span>
            <span>Admin <code class="font-mono-data text-[#122026]">admin@lab.local / admin123</code></span>
            <span>Dosen <code class="font-mono-data text-[#122026]">dosen@lab.local / dosen123</code></span>
            <span>Mahasiswa <code class="font-mono-data text-[#122026]">20220001 / mahasiswa123</code></span>
        </div>
    @endif
</div>
@endsection
