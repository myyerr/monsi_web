@extends('layouts.app')
@section('title', 'Login Wi-Fi Lab Skripsi — MonSI')

@section('content')
<div class="w-full max-w-md">
    <div class="sheet p-6">
        <div class="flex items-center justify-between mb-4">
            <img src="/images/monsi-lockup.png" alt="MonSI — Monitoring Skripsi" style="height:42px;width:auto;" class="block">
            <span class="pill pill-teal">Wi-Fi Lab</span>
        </div>

        @if($mikrotikError)
            <div class="mb-4 px-3 py-2.5 rounded-lg bg-[#FFE4E6] text-xs text-[#BE123C]">
                Hotspot: {{ $mikrotikError }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 px-3 py-2.5 rounded-lg bg-[#FFE4E6] text-xs text-[#BE123C]">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('portal.auth') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="link_login_only" value="{{ $linkLoginOnly }}">
            <input type="hidden" name="link_orig" value="{{ $linkOrig }}">
            <input type="hidden" name="mac" value="{{ $mac }}">

            <div>
                <label class="block text-xs font-medium text-[#13222E] mb-1">NIM</label>
                <input name="nim" type="text" value="{{ old('nim') }}" required autofocus class="field font-mono-data" placeholder="Contoh: 20220001">
            </div>

            <div>
                <label class="block text-xs font-medium text-[#13222E] mb-1">Password Wi-Fi</label>
                <input name="password" type="password" required class="field" placeholder="Masukkan password akun">
            </div>

            <div>
                <label class="block text-xs font-medium text-[#13222E] mb-1">Target pengerjaan hari ini (opsional)</label>
                <input name="daily_goal" type="text" value="{{ old('daily_goal') }}" class="field" placeholder="Misal: Revisi Bab 3 dan uji coba API">
            </div>

            <button type="submit" class="btn-primary w-full">Sambungkan ke Wi-Fi Lab</button>
        </form>

        <div class="mt-4 pt-4 border-t border-[#DCE3EA] text-xs text-[#526575] space-y-1.5">
            <div class="flex justify-between">
                <span>IP Perangkat</span>
                <span class="font-mono-data text-[#13222E]">{{ $ip ?: '-' }}</span>
            </div>
            @if($mac)
                <div class="flex justify-between">
                    <span>MAC Address</span>
                    <span class="font-mono-data text-[#13222E]">{{ $mac }}</span>
                </div>
            @endif
            <p class="pt-2 text-[11px] leading-relaxed">
                Koneksi Wi-Fi mencatat durasi kehadiran otomatis dan kategori domain yang diakses untuk laporan pembimbing. Maksimal 2 perangkat per NIM (laptop dan HP).
            </p>
        </div>

        <div class="mt-4 flex items-center justify-between text-xs">
            <a href="{{ route('register') }}" class="font-medium text-[#0F766E] hover:underline">Belum terdaftar? Daftar</a>
            <a href="{{ route('login') }}" class="text-[#526575] hover:text-[#13222E]">Login Dosen / Admin</a>
        </div>
    </div>
</div>
@endsection
