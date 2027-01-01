@extends('layouts.app')
@section('title', 'Login Wi-Fi Lab Skripsi | MonSI')

@section('content')
<div class="w-full max-w-md">
    <div class="sheet overflow-hidden">
        <div class="bg-[var(--navy-d)] px-6 py-5 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-lg bg-[var(--card)] p-1.5 flex items-center justify-center shrink-0 shadow-sm">
                    <img src="/images/prodi-if-mark.png?v=5" alt="Teknik Informatika UTM" width="30" height="30" class="w-full h-full object-contain">
                </span>
                <div>
                    <h1 class="text-sm font-bold text-white leading-tight">Login Wi-Fi Lab Skripsi</h1>
                    <p class="text-[11px] text-[#D1D5DB]">Teknik Informatika UTM &bull; FreeRADIUS</p>
                </div>
            </div>
            <span class="text-[11px] font-mono-data font-semibold px-2.5 py-1 rounded-full bg-[#EFB03C] text-[#1E2A3B]">Aktif</span>
        </div>

        <div class="p-6">
            @if(session('status'))
                <div role="status" class="mb-4 px-3 py-2.5 rounded-lg bg-[var(--saffron-soft)] border border-[var(--line)] text-xs font-medium text-[var(--ink)]">
                    {{ session('status') }}
                </div>
            @endif

            @if($mikrotikError)
                <div role="alert" class="mb-4 px-3 py-2.5 rounded-lg bg-[var(--terra-soft)] text-xs text-[#D2663F]">
                    Hotspot: {{ $mikrotikError }}
                </div>
            @endif

            @if($errors->any())
                <div role="alert" class="mb-4 px-3 py-2.5 rounded-lg bg-[var(--terra-soft)] text-xs text-[#D2663F]">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('portal.auth') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="link_login_only" value="{{ $linkLoginOnly }}">
                <input type="hidden" name="link_orig" value="{{ $linkOrig }}">
                <input type="hidden" name="mac" value="{{ $mac }}">

                <div>
                    <label for="portal-nim" class="block text-xs font-semibold text-[var(--ink)] mb-1">NIM</label>
                    <input id="portal-nim" name="nim" type="text" value="{{ old('nim', $prefillNim ?? '') }}" required {{ empty(old('nim', $prefillNim ?? '')) ? 'autofocus' : '' }} class="field font-mono-data" placeholder="Contoh: 20220001">
                </div>

                <div>
                    <label for="portal-pw" class="block text-xs font-semibold text-[var(--ink)] mb-1">Password Wi-Fi</label>
                    <input id="portal-pw" name="password" type="password" required {{ !empty(old('nim', $prefillNim ?? '')) ? 'autofocus' : '' }} class="field" placeholder="Masukkan password akun">
                </div>

                <div>
                    <label for="portal-goal" class="block text-xs font-semibold text-[var(--ink)] mb-1">Target pengerjaan hari ini (opsional)</label>
                    <input id="portal-goal" name="daily_goal" type="text" value="{{ old('daily_goal') }}" class="field" placeholder="Misal: Revisi Bab 3 dan uji coba API">
                </div>

                <button type="submit" class="btn-primary w-full">Sambungkan ke Wi-Fi Lab</button>
            </form>

            <div class="mt-5 pt-4 border-t border-[var(--line)] text-xs text-[var(--muted)] space-y-1.5">
                <div class="flex justify-between">
                    <span>IP Perangkat</span>
                    <span class="font-mono-data text-[var(--ink)]">{{ $ip ?: '-' }}</span>
                </div>
                @if($mac)
                    <div class="flex justify-between">
                        <span>MAC Address</span>
                        <span class="font-mono-data text-[var(--ink)]">{{ $mac }}</span>
                    </div>
                @endif
                <p class="pt-2 text-[11px] leading-relaxed">
                    Koneksi Wi-Fi mencatat durasi kehadiran otomatis dan kategori domain untuk laporan pembimbing. Maksimal 2 perangkat per NIM.
                </p>
            </div>

            <div class="mt-4 flex items-center justify-between text-xs">
                <a href="{{ route('register') }}" class="font-semibold text-[var(--saffron-ink)] hover:underline">Belum terdaftar? Daftar</a>
                <a href="{{ route('login') }}" class="text-[var(--muted)] hover:text-[var(--ink)]">Masuk Staf / Dosen</a>
            </div>
        </div>
    </div>
</div>
@endsection
