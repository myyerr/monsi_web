@extends('layouts.app')
@section('title', 'Profil & Pencapaian | MonSI')

@section('content')
@php
    $initials = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))->join('');
@endphp

<section class="sheet-focal p-5 sm:p-6 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-14 h-14 rounded-full bg-[#EFB03C] border border-[#EFB03C] text-[#1E2A3B] text-lg font-mono-data font-bold flex items-center justify-center shrink-0">
            {{ $initials }}
        </div>
        <div class="min-w-0">
            <h1 class="text-xl font-bold text-white truncate">{{ $user->name }}</h1>
            <p class="text-xs text-[#D1D5DB] mt-0.5 font-mono-data truncate">{{ $user->email }} &bull; <span class="capitalize font-sans">{{ $user->role }}</span></p>
            @if($student)
                <div class="mt-1.5 flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-mono-data font-semibold px-2.5 py-0.5 rounded-full bg-[#EFB03C]/16 text-[#EFB03C] border border-[#EFB03C]/40">NIM {{ $student->nim }}</span>
                    <span class="text-[11px] font-mono-data px-2.5 py-0.5 rounded-full bg-white/12 text-white">{{ $student->academicStatusLabel() }}</span>
                    <span class="text-[11px] font-mono-data px-2.5 py-0.5 rounded-full bg-white/12 text-[#F6CF7E]">{{ $student->stageLabel() }}</span>
                </div>
            @endif
        </div>
    </div>

    <form method="POST" action="{{ route('logout') }}" class="shrink-0">
        @csrf
        <button type="submit" class="px-4 py-2.5 rounded-lg border border-[#FDA4AF]/40 bg-[#D2663F]/20 hover:bg-[#D2663F]/35 text-[#FEE2E2] font-semibold text-xs inline-flex items-center gap-2 transition-colors min-h-[42px]">
            <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Keluar dari Akun
        </button>
    </form>
</section>

@if($student && $tieredBadges)
    <div class="mb-6">
        @include('partials.tiered_badges', ['tieredBadges' => $tieredBadges, 'heading' => 'Pencapaian Saya'])
    </div>

    @if($student->badges->isNotEmpty())
        <section class="sheet p-5 mb-6">
            <div class="flex items-center justify-between gap-2 mb-3">
                <h2 class="text-sm font-bold text-[var(--ink)]">Badge Milestone Skripsi</h2>
                <span class="pill pill-teal font-mono-data">{{ $totalPoints }} poin</span>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach($student->badges as $b)
                    <span class="pill {{ $b->tier === 'amber' ? 'pill-amber' : 'pill-teal' }}">{{ $b->name }} (+{{ $b->points }})</span>
                @endforeach
            </div>
        </section>
    @endif
@endif

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
    <section class="lg:col-span-6 sheet p-5 sm:p-6 text-xs space-y-3">
        <h2 class="text-sm font-bold text-[var(--ink)] pb-2.5 border-b border-[var(--line)]">Detail Akun</h2>
        <div class="flex justify-between gap-3"><span class="text-[var(--muted)]">Nama lengkap</span><span class="font-semibold text-[var(--ink)] text-right">{{ $user->name }}</span></div>
        <div class="flex justify-between gap-3"><span class="text-[var(--muted)]">Email</span><span class="font-mono-data text-[var(--ink)] text-right">{{ $user->email }}</span></div>
        <div class="flex justify-between gap-3"><span class="text-[var(--muted)]">Peran</span><span class="capitalize font-medium text-[var(--ink)]">{{ $user->role }}</span></div>
        @if($student)
            <div class="flex justify-between gap-3"><span class="text-[var(--muted)]">Program Studi</span><span class="text-[var(--ink)] font-medium">{{ $student->prodi }} ({{ $student->angkatan }})</span></div>
            <div class="flex justify-between gap-3"><span class="text-[var(--muted)]">Pembimbing</span><span class="text-[var(--ink)] text-right">{{ $student->supervisors->pluck('user.name')->join(', ') ?: '-' }}</span></div>
            @if($student->thesis_title)
                <div class="pt-3 border-t border-[var(--line)]">
                    <div class="text-[var(--muted)] mb-1">Judul Skripsi</div>
                    <div class="text-[var(--ink)] leading-relaxed font-medium">{{ $student->thesis_title }}</div>
                </div>
            @endif
        @elseif($user->supervisor)
            <div class="flex justify-between gap-3"><span class="text-[var(--muted)]">NIDN</span><span class="font-mono-data text-[var(--ink)]">{{ $user->supervisor->nidn ?: '-' }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-[var(--muted)]">Program Studi</span><span class="text-[var(--ink)] font-medium">{{ $user->supervisor->department ?: '-' }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-[var(--muted)]">No. HP</span><span class="font-mono-data text-[var(--ink)]">{{ $user->supervisor->phone ?: '-' }}</span></div>
        @endif
    </section>

    <section class="lg:col-span-6 sheet p-5 sm:p-6">
        <h2 class="text-sm font-bold text-[var(--ink)] mb-1">Ganti Password</h2>
        <p class="text-xs text-[var(--muted)] mb-4">
            {{ $student ? 'Password baru otomatis berlaku untuk login web dan Wi-Fi Lab Skripsi.' : 'Perbarui password akun secara berkala untuk menjaga keamanan.' }}
        </p>
        <form method="POST" action="{{ route('profile.password') }}" class="space-y-3.5">
            @csrf
            <div>
                <label for="cur-pw" class="block text-xs font-semibold mb-1">Password lama</label>
                <input id="cur-pw" type="password" name="current_password" required class="field">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="new-pw" class="block text-xs font-semibold mb-1">Password baru (min 6)</label>
                    <input id="new-pw" type="password" name="password" required minlength="6" class="field">
                </div>
                <div>
                    <label for="conf-pw" class="block text-xs font-semibold mb-1">Ulangi password baru</label>
                    <input id="conf-pw" type="password" name="password_confirmation" required minlength="6" class="field">
                </div>
            </div>
            <div class="pt-1 flex justify-end">
                <button type="submit" class="btn-primary text-xs">Simpan Password Baru</button>
            </div>
        </form>
    </section>
</div>
@endsection
