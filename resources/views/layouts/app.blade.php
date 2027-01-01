<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1E2A3B">
    <link rel="icon" type="image/png" href="/favicon.png?v=5">
    <link rel="apple-touch-icon" href="/images/prodi-if-mark.png?v=5">
    <link rel="manifest" href="/manifest.json">
    <title>@yield('title', 'MonSI | Monitoring Skripsi Lab')</title>
    <script>
        (function () {
            try {
                if (localStorage.getItem('monsi_theme') === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        #monsi-sidebar { width: 248px; transition: width .2s ease; }
        #monsi-sidebar .logo-mark { display: none; }
        #monsi-sidebar.is-collapsed { width: 76px; }
        #monsi-sidebar.is-collapsed .logo-lockup,
        #monsi-sidebar.is-collapsed .nav-label,
        #monsi-sidebar.is-collapsed .nav-badge,
        #monsi-sidebar.is-collapsed .side-section-label,
        #monsi-sidebar.is-collapsed .side-user-meta { display: none !important; }
        #monsi-sidebar.is-collapsed .logo-mark { display: flex; }
        #monsi-sidebar.is-collapsed #sidebar-toggle { justify-content: center; padding-left: 0; padding-right: 0; }
        #monsi-sidebar.is-collapsed .nav-item { justify-content: center; padding-left: 0; padding-right: 0; }
        #monsi-sidebar.is-collapsed .side-user-link { justify-content: center; padding-left: 0; padding-right: 0; }
        @media print {
            @page { size: A4 landscape; margin: 10mm; }
            body { background: #FFFFFF !important; color: #111827 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            aside, header, nav, .no-print { display: none !important; }
            main { padding: 0 !important; }
            .max-w-\[1360px\] { max-width: 100% !important; }
            .sheet, .sheet-focal, .sheet-inset { box-shadow: none !important; border-color: #CBD5E1 !important; border-radius: 8px !important; }
            .overflow-x-auto { overflow: visible !important; }
            table { width: 100% !important; table-layout: auto !important; font-size: 10px !important; }
            th, td { padding: 6px 8px !important; white-space: normal !important; }
        }
    </style>
</head>
@php
    $pollAttrs = '';
    if (auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isDosen())) {
        $initPending = auth()->user()->isAdmin()
            ? \App\Models\Student::where('approval_status', 'pending')->count()
            : (auth()->user()->supervisor
                ? auth()->user()->supervisor->students()->where('approval_status', 'pending')->count()
                  + \App\Models\StudentLeave::whereIn('student_id', auth()->user()->supervisor->students()->pluck('students.id'))->where('status', 'pending')->count()
                : 0);
        $pollAttrs = 'data-poll-url="'.e(route('notifications.poll')).'" data-poll-initial="'.$initPending.'"';
    }
@endphp
<body class="min-h-screen" {!! $pollAttrs !!}>
    @auth
        @php
            $user = auth()->user();
            $initials = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))->join('');
            $adminPendingCount = 0;
            $dosenPendingCount = 0;
            if ($user->isAdmin()) {
                $adminPendingCount = \App\Models\Student::where('approval_status', 'pending')->count();
            } elseif ($user->isDosen() && $user->supervisor) {
                $supStudentIds = $user->supervisor->students()->pluck('students.id');
                $dosenPendingCount = $user->supervisor->students()->where('approval_status', 'pending')->count()
                    + \App\Models\StudentLeave::whereIn('student_id', $supStudentIds)->where('status', 'pending')->count();
            }
            $navActive = 'petak-nav-active';
            $navIdle = 'petak-nav-idle';
        @endphp
        <div class="min-h-screen flex flex-col lg:flex-row">
            <aside id="monsi-sidebar" class="hidden lg:flex lg:flex-col sticky top-0 h-screen bg-[var(--navy-d)] text-[#E9E2D5] px-4 py-5 shrink-0">
                <button type="button" id="sidebar-toggle" aria-label="Buka atau tutup sidebar" title="Klik logo untuk buka atau tutup sidebar" class="flex items-center justify-center pb-5 mb-2 w-full rounded-xl hover:bg-white/5 transition-colors">
                    <span class="logo-lockup w-12 h-12 rounded-[14px] bg-[#FFFDF9] p-1.5 flex items-center justify-center shadow-sm">
                        <img src="/images/prodi-if-mark.png?v=5" alt="Teknik Informatika UTM" width="38" height="38" class="w-full h-full object-contain">
                    </span>
                    <span class="logo-mark w-10 h-10 rounded-[12px] bg-[#FFFDF9] p-1.5 items-center justify-center shadow-sm">
                        <img src="/images/prodi-if-mark.png?v=5" alt="Teknik Informatika UTM" width="30" height="30" class="w-full h-full object-contain">
                    </span>
                </button>

                <div class="side-section-label text-[11px] font-semibold tracking-[0.12em] uppercase text-[#7F8AA0] px-3 pb-2">Kelola</div>

                <nav aria-label="Menu utama" class="flex-1 space-y-1 text-sm">
                    @if($user->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" title="Ringkasan Lab" class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-[12px] font-medium {{ request()->routeIs('admin.dashboard') ? $navActive : $navIdle }}">
                            <svg class="w-[18px] h-[18px] shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                            <span class="nav-label truncate">Ringkasan Lab</span>
                        </a>
                        <a href="{{ route('admin.students') }}" title="Mahasiswa & Wi-Fi" class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-[12px] font-medium {{ request()->routeIs('admin.students*') ? $navActive : $navIdle }}">
                            <svg class="w-[18px] h-[18px] shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            <span class="nav-label flex-1 truncate">Mahasiswa &amp; Wi-Fi</span>
                            @if($adminPendingCount > 0)
                                <span class="nav-badge font-mono-data text-[11px] px-2 py-0.5 rounded-full bg-[#D2663F]/25 text-[#F3B79F]">{{ $adminPendingCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('admin.supervisors') }}" title="Dosen Pembimbing" class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-[12px] font-medium {{ request()->routeIs('admin.supervisors*') ? $navActive : $navIdle }}">
                            <svg class="w-[18px] h-[18px] shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                            <span class="nav-label truncate">Dosen Pembimbing</span>
                        </a>
                        <a href="{{ route('admin.rules') }}" title="Aturan Jam Lab" class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-[12px] font-medium {{ request()->routeIs('admin.rules') ? $navActive : $navIdle }}">
                            <svg class="w-[18px] h-[18px] shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            <span class="nav-label truncate">Aturan Jam Lab</span>
                        </a>
                        <a href="{{ route('admin.domains') }}" title="Kategori Domain" class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-[12px] font-medium {{ request()->routeIs('admin.domains') ? $navActive : $navIdle }}">
                            <svg class="w-[18px] h-[18px] shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                            <span class="nav-label truncate">Kategori Domain</span>
                        </a>
                        <a href="{{ route('reports.index') }}" title="Laporan & Cetak" class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-[12px] font-medium {{ request()->routeIs('reports.*') ? $navActive : $navIdle }}">
                            <svg class="w-[18px] h-[18px] shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>
                            <span class="nav-label truncate">Laporan &amp; Cetak</span>
                        </a>
                    @elseif($user->isDosen())
                        <a href="{{ route('dosen.dashboard') }}" title="Pantauan Bimbingan" class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-[12px] font-medium {{ request()->routeIs('dosen.dashboard', 'dosen.students.*') ? $navActive : $navIdle }}">
                            <svg class="w-[18px] h-[18px] shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                            <span class="nav-label truncate">Pantauan Bimbingan</span>
                        </a>
                        <a href="{{ route('dosen.approvals') }}" title="Persetujuan & Izin" class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-[12px] font-medium {{ request()->routeIs('dosen.approvals') ? $navActive : $navIdle }}">
                            <svg class="w-[18px] h-[18px] shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                            <span class="nav-label flex-1 truncate">Persetujuan &amp; Izin</span>
                            @if($dosenPendingCount > 0)
                                <span class="nav-badge font-mono-data text-[11px] px-2 py-0.5 rounded-full bg-[#D2663F]/25 text-[#F3B79F]">{{ $dosenPendingCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('reports.index') }}" title="Laporan & Cetak" class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-[12px] font-medium {{ request()->routeIs('reports.*') ? $navActive : $navIdle }}">
                            <svg class="w-[18px] h-[18px] shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>
                            <span class="nav-label truncate">Laporan &amp; Cetak</span>
                        </a>
                    @else
                        <a href="{{ route('mahasiswa.dashboard') }}" title="Beranda" class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-[12px] font-medium {{ request()->routeIs('mahasiswa.dashboard') ? $navActive : $navIdle }}">
                            <svg class="w-[18px] h-[18px] shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
                            <span class="nav-label truncate">Beranda</span>
                        </a>
                        <a href="{{ route('mahasiswa.progress') }}" title="Progres Skripsi" class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-[12px] font-medium {{ request()->routeIs('mahasiswa.progress') ? $navActive : $navIdle }}">
                            <svg class="w-[18px] h-[18px] shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                            <span class="nav-label truncate">Progres Skripsi</span>
                        </a>
                        <a href="{{ route('mahasiswa.attendance') }}" title="Kalender & Izin" class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-[12px] font-medium {{ request()->routeIs('mahasiswa.attendance') ? $navActive : $navIdle }}">
                            <svg class="w-[18px] h-[18px] shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                            <span class="nav-label truncate">Kalender &amp; Izin</span>
                        </a>
                        <a href="{{ route('profile.show') }}" title="Profil & Pencapaian" class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-[12px] font-medium {{ request()->routeIs('profile.*') ? $navActive : $navIdle }}">
                            <svg class="w-[18px] h-[18px] shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
                            <span class="nav-label truncate">Profil &amp; Pencapaian</span>
                        </a>
                    @endif
                </nav>

                <a href="{{ route('profile.show') }}" class="side-user-link mt-auto flex items-center gap-2.5 px-2 pt-4 border-t border-white/10 rounded-xl hover:bg-white/5 transition-colors">
                    <span class="w-9 h-9 rounded-full bg-[#EFB03C] text-[#1E2A3B] text-xs font-extrabold flex items-center justify-center shrink-0">{{ $initials }}</span>
                    <span class="side-user-meta min-w-0 leading-tight">
                        <span class="block text-[13px] font-semibold text-white truncate">{{ $user->name }}</span>
                        <span class="block text-[11.5px] text-[#8D97A8] capitalize">{{ $user->role }}</span>
                    </span>
                </a>
            </aside>

            <div class="flex-1 min-w-0 flex flex-col">
                <header class="monsi-topbar px-4 sm:px-6 lg:px-8 pt-5 pb-2 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="lg:hidden w-10 h-10 rounded-[12px] bg-[var(--card)] border border-[var(--line)] p-1.5 flex items-center justify-center shrink-0 shadow-sm">
                            <img src="/images/prodi-if-mark.png?v=5" alt="Teknik Informatika UTM" width="28" height="28" class="w-full h-full object-contain">
                        </span>
                        <span class="text-[12.5px] font-medium text-[var(--muted)] truncate">{{ now()->translatedFormat('l, d F Y') }} &bull; WIB</span>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" id="theme-toggle-btn" aria-label="Ganti tema terang atau gelap" title="Ganti mode terang / gelap" class="petak-tool-btn">
                            <svg data-theme-moon class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                            <svg data-theme-sun class="w-4 h-4 hidden" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                        </button>
                        <button type="button" id="sound-toggle-btn" aria-label="Matikan efek suara" aria-pressed="true" title="Suara & notif aktif (klik untuk senyapkan)" class="petak-tool-btn">
                            <svg data-sound-on class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>
                            <svg data-sound-off class="w-4 h-4 hidden" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/></svg>
                        </button>
                        <a href="{{ route('profile.show') }}" aria-label="Buka profil akun" class="w-10 h-10 rounded-full bg-[#EFB03C] text-[#1E2A3B] text-xs font-extrabold flex items-center justify-center shadow-sm hover:brightness-105 transition-all shrink-0" title="{{ $user->name }} ({{ ucfirst($user->role) }})">
                            {{ $initials }}
                        </a>
                    </div>
                </header>

                <main class="monsi-main flex-1 min-w-0 px-4 sm:px-6 lg:px-8 pt-3 pb-24 lg:pb-8">
                    <div class="max-w-[1360px] mx-auto">
                        @if(session('status'))
                            <div role="status" class="mb-5 px-4 py-3 rounded-[16px] bg-[var(--sage-soft)] border border-[#A9B58E]/50 text-sm text-[var(--sage-ink)] font-semibold no-print">
                                {{ session('status') }}
                            </div>
                        @endif

                        @if($errors->any())
                            <div role="alert" class="mb-5 px-4 py-3 rounded-[16px] bg-[var(--terra-soft)] border border-[#D2663F]/50 text-sm text-[#9A3D1F] no-print">
                                <ul class="list-disc pl-4 space-y-0.5">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @yield('content')
                    </div>
                </main>
            </div>

            <nav aria-label="Menu bawah" class="lg:hidden fixed bottom-0 inset-x-0 bg-[var(--card)] border-t border-[var(--line)] flex justify-around py-2 px-2 text-xs z-20">
                @if($user->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="px-3 py-2 rounded-full font-semibold {{ request()->routeIs('admin.dashboard') ? 'bg-[var(--navy-d)] text-[#F3EFE8]' : 'text-[var(--muted)]' }}">Lab</a>
                    <a href="{{ route('admin.students') }}" class="px-3 py-2 rounded-full font-semibold inline-flex items-center gap-1 {{ request()->routeIs('admin.students*') ? 'bg-[var(--navy-d)] text-[#F3EFE8]' : 'text-[var(--muted)]' }}">
                        <span>Mhs</span>
                        @if($adminPendingCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-[#D2663F] text-white text-[10px] font-mono-data leading-none">{{ $adminPendingCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.supervisors') }}" class="px-3 py-2 rounded-full font-semibold {{ request()->routeIs('admin.supervisors*') ? 'bg-[var(--navy-d)] text-[#F3EFE8]' : 'text-[var(--muted)]' }}">Dosen</a>
                    <a href="{{ route('admin.rules') }}" class="px-3 py-2 rounded-full font-semibold {{ request()->routeIs('admin.rules') ? 'bg-[var(--navy-d)] text-[#F3EFE8]' : 'text-[var(--muted)]' }}">Aturan</a>
                    <a href="{{ route('reports.index') }}" class="px-3 py-2 rounded-full font-semibold {{ request()->routeIs('reports.*') ? 'bg-[var(--navy-d)] text-[#F3EFE8]' : 'text-[var(--muted)]' }}">Laporan</a>
                @elseif($user->isDosen())
                    <a href="{{ route('dosen.dashboard') }}" class="px-3.5 py-2 rounded-full font-semibold {{ request()->routeIs('dosen.dashboard', 'dosen.students.*') ? 'bg-[var(--navy-d)] text-[#F3EFE8]' : 'text-[var(--muted)]' }}">Bimbingan</a>
                    <a href="{{ route('dosen.approvals') }}" class="px-3.5 py-2 rounded-full font-semibold inline-flex items-center gap-1.5 {{ request()->routeIs('dosen.approvals') ? 'bg-[var(--navy-d)] text-[#F3EFE8]' : 'text-[var(--muted)]' }}">
                        <span>Izin</span>
                        @if($dosenPendingCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-[#D2663F] text-white text-[10px] font-mono-data leading-none">{{ $dosenPendingCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('reports.index') }}" class="px-3.5 py-2 rounded-full font-semibold {{ request()->routeIs('reports.*') ? 'bg-[var(--navy-d)] text-[#F3EFE8]' : 'text-[var(--muted)]' }}">Laporan</a>
                @else
                    <a href="{{ route('mahasiswa.dashboard') }}" class="px-3 py-2 rounded-full font-semibold {{ request()->routeIs('mahasiswa.dashboard') ? 'bg-[var(--navy-d)] text-[#F3EFE8]' : 'text-[var(--muted)]' }}">Beranda</a>
                    <a href="{{ route('mahasiswa.progress') }}" class="px-3 py-2 rounded-full font-semibold {{ request()->routeIs('mahasiswa.progress') ? 'bg-[var(--navy-d)] text-[#F3EFE8]' : 'text-[var(--muted)]' }}">Progres</a>
                    <a href="{{ route('mahasiswa.attendance') }}" class="px-3 py-2 rounded-full font-semibold {{ request()->routeIs('mahasiswa.attendance') ? 'bg-[var(--navy-d)] text-[#F3EFE8]' : 'text-[var(--muted)]' }}">Kalender</a>
                    <a href="{{ route('profile.show') }}" class="px-3 py-2 rounded-full font-semibold {{ request()->routeIs('profile.*') ? 'bg-[var(--navy-d)] text-[#F3EFE8]' : 'text-[var(--muted)]' }}">Badge</a>
                @endif
            </nav>
        </div>

        <script>
            (function () {
                const sb = document.getElementById('monsi-sidebar');
                const btn = document.getElementById('sidebar-toggle');
                if (sb && btn) {
                    if (localStorage.getItem('monsi_sidebar') === 'collapsed') sb.classList.add('is-collapsed');
                    btn.addEventListener('click', function () {
                        sb.classList.toggle('is-collapsed');
                        localStorage.setItem('monsi_sidebar', sb.classList.contains('is-collapsed') ? 'collapsed' : 'open');
                    });
                }

                const themeBtn = document.getElementById('theme-toggle-btn');
                if (themeBtn) {
                    const syncThemeIcons = function () {
                        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                        const moon = themeBtn.querySelector('[data-theme-moon]');
                        const sun = themeBtn.querySelector('[data-theme-sun]');
                        if (moon) moon.classList.toggle('hidden', isDark);
                        if (sun) sun.classList.toggle('hidden', !isDark);
                    };
                    syncThemeIcons();
                    themeBtn.addEventListener('click', function () {
                        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                        if (isDark) {
                            document.documentElement.removeAttribute('data-theme');
                            localStorage.setItem('monsi_theme', 'light');
                        } else {
                            document.documentElement.setAttribute('data-theme', 'dark');
                            localStorage.setItem('monsi_theme', 'dark');
                        }
                        syncThemeIcons();
                    });
                }
            })();
        </script>
    @else
        <main class="min-h-screen flex items-center justify-center p-4">
            @yield('content')
        </main>
    @endauth

    <script>
        (function () {
            const eyeOpen = '<svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
            const eyeOff = '<svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';
            document.querySelectorAll('input[type="password"]:not([data-no-toggle])').forEach(function (input) {
                if (input.dataset.pwEnhanced) return;
                input.dataset.pwEnhanced = '1';
                const wrap = document.createElement('div');
                wrap.className = 'relative';
                input.parentNode.insertBefore(wrap, input);
                wrap.appendChild(input);
                input.classList.add('pr-10');
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'absolute inset-y-0 right-0 px-2.5 flex items-center text-[var(--muted)] hover:text-[var(--ink)] focus:outline-none';
                btn.setAttribute('aria-label', 'Tampilkan password');
                btn.innerHTML = eyeOpen;
                btn.addEventListener('click', function () {
                    const show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    btn.innerHTML = show ? eyeOff : eyeOpen;
                    btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                });
                wrap.appendChild(btn);
            });
        })();
    </script>
</body>
</html>
