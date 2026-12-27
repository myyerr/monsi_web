@extends('layouts.app')
@section('title', 'Profil & Pencapaian — MonSI')

@section('content')
<div class="mb-6">
    <h1 class="text-xl font-bold text-[#13222E]">Profil Akun{{ $student ? ' & Pencapaian' : '' }}</h1>
    <p class="text-xs text-[#526575] mt-0.5">{{ $user->name }} &bull; {{ $user->email }}</p>
</div>

@if($student && $tieredBadges)
    <div class="mb-6">
        @include('partials.tiered_badges', ['tieredBadges' => $tieredBadges, 'heading' => 'Pencapaian Saya'])
    </div>

    @if($student->badges->isNotEmpty())
        <section class="sheet p-5 mb-6">
            <div class="flex items-center justify-between gap-2 mb-3">
                <h2 class="text-sm font-semibold text-[#13222E]">Badge Milestone Skripsi</h2>
                <span class="pill pill-amber font-mono-data">{{ $totalPoints }} poin</span>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach($student->badges as $b)
                    <span class="pill {{ $b->tier === 'amber' ? 'pill-amber' : 'pill-teal' }}">{{ $b->name }} (+{{ $b->points }})</span>
                @endforeach
            </div>
        </section>
    @endif
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <section class="sheet p-5 text-xs space-y-2.5 h-fit">
        <h2 class="text-sm font-semibold text-[#13222E] pb-2 border-b border-[#DCE3EA]">Informasi Akun</h2>
        <div class="flex justify-between gap-3"><span class="text-[#526575]">Nama</span><span class="font-semibold text-[#13222E] text-right">{{ $user->name }}</span></div>
        <div class="flex justify-between gap-3"><span class="text-[#526575]">Email</span><span class="font-mono-data text-[#13222E] text-right">{{ $user->email }}</span></div>
        <div class="flex justify-between gap-3"><span class="text-[#526575]">Peran</span><span class="capitalize text-[#13222E]">{{ $user->role }}</span></div>
        @if($student)
            <div class="flex justify-between gap-3"><span class="text-[#526575]">NIM</span><span class="font-mono-data font-semibold text-[#13222E]">{{ $student->nim }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-[#526575]">Status Akademik</span><span class="pill {{ ($student->academic_status ?? 'aktif') === 'aktif' ? 'pill-teal' : 'pill-crimson' }}">{{ $student->academicStatusLabel() }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-[#526575]">Tahap Skripsi</span><span class="text-[#13222E]">{{ $student->stageLabel() }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-[#526575]">Pembimbing</span><span class="text-[#13222E] text-right">{{ $student->supervisors->pluck('user.name')->join(', ') ?: '-' }}</span></div>
            @if($student->thesis_title)
                <div class="pt-2 border-t border-[#DCE3EA]">
                    <div class="text-[#526575] mb-1">Judul Skripsi</div>
                    <div class="text-[#13222E] leading-relaxed">{{ $student->thesis_title }}</div>
                </div>
            @endif
        @elseif($user->supervisor)
            <div class="flex justify-between gap-3"><span class="text-[#526575]">NIDN</span><span class="font-mono-data text-[#13222E]">{{ $user->supervisor->nidn ?: '-' }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-[#526575]">Prodi</span><span class="text-[#13222E]">{{ $user->supervisor->department ?: '-' }}</span></div>
        @endif

        @if($user->isDosen() || $user->isAdmin())
            <div class="pt-3 mt-3 border-t border-[#DCE3EA]">
                <div class="font-semibold text-[#13222E] mb-1">Aplikasi Android Dosen</div>
                <p class="text-[11px] text-[#526575] mb-2">Pantau kehadiran lab, grafik bimbingan, dan persetujuan mahasiswa langsung dari HP Android.</p>
                <a href="https://github.com/myyerr/monsi_app/releases/latest/download/monsi-dosen.apk" target="_blank" rel="noopener" class="btn-secondary inline-flex items-center gap-1.5 text-xs py-1.5 px-3">
                    Unduh APK MonSI Dosen
                </a>
            </div>
        @endif

        <div class="pt-3 mt-3 border-t border-[#DCE3EA]">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full py-2 px-3 rounded-lg border border-[#FDA4AF] bg-[#FFE4E6]/50 hover:bg-[#FFE4E6] text-[#BE123C] font-semibold text-xs transition-colors">
                    Keluar dari Akun
                </button>
            </form>
        </div>
    </section>

    <section class="sheet p-5 h-fit">
        <h2 class="text-sm font-semibold text-[#13222E] mb-1">Ganti Password</h2>
        <p class="text-xs text-[#526575] mb-4">
            {{ $student ? 'Password baru otomatis berlaku untuk login web dan Wi-Fi Lab Skripsi.' : 'Perbarui password akun secara berkala untuk keamanan.' }}
        </p>
        <form method="POST" action="{{ route('profile.password') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium mb-1">Password lama</label>
                <input type="password" name="current_password" required class="field">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Password baru (minimal 6 karakter)</label>
                <input type="password" name="password" required minlength="6" class="field">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Ulangi password baru</label>
                <input type="password" name="password_confirmation" required minlength="6" class="field">
            </div>
            <button type="submit" class="btn-primary text-xs">Simpan Password Baru</button>
        </form>
    </section>
</div>
@endsection
