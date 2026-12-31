<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#171F4D">
    <link rel="icon" type="image/png" href="/favicon.png?v=5">
    <link rel="apple-touch-icon" href="/images/prodi-if-mark.png?v=5">
    <link rel="manifest" href="/manifest.json">
    <title>@yield('title', 'MonSI | Monitoring Skripsi Lab')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&family=Michroma&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        #monsi-sidebar { width: 15.25rem; transition: width .18s ease; }
        #monsi-sidebar .logo-mark { display: none; }
        #monsi-sidebar.is-collapsed { width: 4.5rem; }
        #monsi-sidebar.is-collapsed .logo-lockup,
        #monsi-sidebar.is-collapsed .nav-label,
        #monsi-sidebar.is-collapsed .nav-badge { display: none !important; }
        #monsi-sidebar.is-collapsed .logo-mark { display: block; }
        #monsi-sidebar.is-collapsed #sidebar-toggle { justify-content: center; padding-left: 0; padding-right: 0; }
        #monsi-sidebar.is-collapsed .nav-item { justify-content: center; padding-left: 0; padding-right: 0; }
        @media print { aside, header, nav, .no-print { display: none !important; } main { padding: 0 !important; } .sheet, .sheet-focal, .sheet-inset { box-shadow: none !important; border-color: #CBD5E1 !important; } }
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
            $navActive = 'bg-[#38BDF8] text-[#111827] border-[1.5px] border-[#171F4D] font-bold shadow-[0_2px_0_#171F4D]';
            $navIdle = 'text-[#4B5563] border-[1.5px] border-transparent hover:bg-[#DCEBFA]/65 hover:text-[#111827]';
        @endphp
        <div class="min-h-screen flex flex-col lg:flex-row">
            <aside id="monsi-sidebar" class="hidden lg:flex lg:flex-col bg-white border-r-[1.5px] border-[#171F4D] shrink-0">
                <button type="button" id="sidebar-toggle" aria-label="Buka atau tutup sidebar" title="Klik logo untuk buka atau tutup sidebar" class="px-3.5 py-2 flex items-center justify-center h-[61px] w-full border-b-[1.5px] border-[#171F4D] hover:bg-[#DCEBFA]/50 transition-colors">
                    <div class="logo-lockup flex items-center gap-2.5 min-w-0">
                        <img src="/images/prodi-if-mark.png?v=5" alt="Teknik Informatika UTM" width="38" height="38" class="w-9 h-9 object-contain shrink-0">
                        <div class="text-left leading-tight min-w-0">
                            <span class="block text-[12px] font-extrabold tracking-tight text-[#171F4D] truncate">Teknik Informatika</span>
                            <span class="block text-[9.5px] font-mono-data font-semibold text-[#156CB0] uppercase tracking-wider truncate">MonSI &bull; UTM</span>
                        </div>
                    </div>
                    <img src="/images/prodi-if-mark.png?v=5" alt="Teknik Informatika UTM" width="36" height="36" style="width:36px;height:36px;" class="logo-mark object-contain">
                </button>

                <nav aria-label="Menu utama" class="p-3 flex-1 space-y-1.5 text-sm">
                    @if($user->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" title="Ringkasan Lab" class="nav-item flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-medium transition-all {{ request()->routeIs('admin.dashboard') ? $navActive : $navIdle }}">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                            <span class="nav-label truncate">Ringkasan Lab</span>
                        </a>
                        <a href="{{ route('admin.students') }}" title="Mahasiswa & Wi-Fi" class="nav-item flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-medium transition-all {{ request()->routeIs('admin.students*') ? $navActive : $navIdle }}">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            <span class="nav-label flex-1 truncate">Mahasiswa &amp; Wi-Fi</span>
                            @if($adminPendingCount > 0)
                                <span class="nav-badge pill pill-amber font-mono-data">{{ $adminPendingCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('admin.supervisors') }}" title="Dosen Pembimbing" class="nav-item flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-medium transition-all {{ request()->routeIs('admin.supervisors*') ? $navActive : $navIdle }}">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                            <span class="nav-label truncate">Dosen Pembimbing</span>
                        </a>
                        <a href="{{ route('admin.rules') }}" title="Aturan Jam Lab" class="nav-item flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-medium transition-all {{ request()->routeIs('admin.rules') ? $navActive : $navIdle }}">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            <span class="nav-label truncate">Aturan Jam Lab</span>
                        </a>
                        <a href="{{ route('admin.domains') }}" title="Kategori Domain" class="nav-item flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-medium transition-all {{ request()->routeIs('admin.domains') ? $navActive : $navIdle }}">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                            <span class="nav-label truncate">Kategori Domain</span>
                        </a>
                        <a href="{{ route('reports.index') }}" title="Laporan & Cetak" class="nav-item flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-medium transition-all {{ request()->routeIs('reports.*') ? $navActive : $navIdle }}">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>
                            <span class="nav-label truncate">Laporan &amp; Cetak</span>
                        </a>
                    @elseif($user->isDosen())
                        <a href="{{ route('dosen.dashboard') }}" title="Pantauan Bimbingan" class="nav-item flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-medium transition-all {{ request()->routeIs('dosen.dashboard', 'dosen.students.*') ? $navActive : $navIdle }}">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                            <span class="nav-label truncate">Pantauan Bimbingan</span>
                        </a>
                        <a href="{{ route('dosen.approvals') }}" title="Persetujuan & Izin" class="nav-item flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-medium transition-all {{ request()->routeIs('dosen.approvals') ? $navActive : $navIdle }}">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                            <span class="nav-label flex-1 truncate">Persetujuan &amp; Izin</span>
                            @if($dosenPendingCount > 0)
                                <span class="nav-badge pill pill-amber font-mono-data">{{ $dosenPendingCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('reports.index') }}" title="Laporan & Cetak" class="nav-item flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-medium transition-all {{ request()->routeIs('reports.*') ? $navActive : $navIdle }}">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>
                            <span class="nav-label truncate">Laporan &amp; Cetak</span>
                        </a>
                    @else
                        <a href="{{ route('mahasiswa.dashboard') }}" title="Beranda" class="nav-item flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-medium transition-all {{ request()->routeIs('mahasiswa.dashboard') ? $navActive : $navIdle }}">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
                            <span class="nav-label truncate">Beranda</span>
                        </a>
                        <a href="{{ route('mahasiswa.progress') }}" title="Progres Skripsi" class="nav-item flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-medium transition-all {{ request()->routeIs('mahasiswa.progress') ? $navActive : $navIdle }}">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                            <span class="nav-label truncate">Progres Skripsi</span>
                        </a>
                        <a href="{{ route('mahasiswa.attendance') }}" title="Kalender & Izin" class="nav-item flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-medium transition-all {{ request()->routeIs('mahasiswa.attendance') ? $navActive : $navIdle }}">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                            <span class="nav-label truncate">Kalender &amp; Izin</span>
                        </a>
                        <a href="{{ route('profile.show') }}" title="Profil & Pencapaian" class="nav-item flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-medium transition-all {{ request()->routeIs('profile.*') ? $navActive : $navIdle }}">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
                            <span class="nav-label truncate">Profil &amp; Pencapaian</span>
                        </a>
                    @endif
                </nav>
            </aside>

            <div class="flex-1 min-w-0 flex flex-col">
                <header class="monsi-topbar bg-white/95 border-b-[1.5px] border-[#171F4D] px-4 lg:px-7 py-2.5 flex items-center justify-between sticky top-0 z-20">
                    <div class="flex items-center gap-3">
                        <div class="flex lg:hidden items-center gap-2">
                            <img src="/images/prodi-if-mark.png?v=5" alt="Teknik Informatika UTM" width="34" height="34" class="w-8 h-8 object-contain shrink-0">
                            <div class="leading-tight">
                                <span class="block text-xs font-extrabold text-[#171F4D]">Teknik Informatika</span>
                                <span class="block text-[9px] font-mono-data font-semibold text-[#156CB0] uppercase">MonSI &bull; UTM</span>
                            </div>
                        </div>
                        <span class="hidden lg:inline font-mono-data text-xs font-semibold text-[#4B5563]">{{ now()->translatedFormat('l, d F Y') }} &bull; WIB</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" id="sound-toggle-btn" aria-label="Matikan efek suara" aria-pressed="true" title="Suara & notif aktif (klik untuk senyapkan)" class="w-10 h-10 rounded-lg border-[1.5px] border-[#171F4D] bg-[#DCEBFA] hover:bg-[#38BDF8] text-[#111827] flex items-center justify-center transition-colors shrink-0">
                            <svg data-sound-on class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>
                            <svg data-sound-off class="w-4 h-4 hidden" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/></svg>
                        </button>
                        <a href="{{ route('profile.show') }}" aria-label="Buka profil akun" class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg border-[1.5px] border-[#171F4D] transition-colors {{ request()->routeIs('profile.*') ? 'bg-[#38BDF8] text-[#111827]' : 'bg-[#EDF2F7] hover:bg-[#DCEBFA] text-[#111827]' }}">
                            <span class="w-7 h-7 rounded-md bg-[#171F4D] text-[#38BDF8] text-[11px] font-mono-data font-bold flex items-center justify-center shrink-0">{{ $initials }}</span>
                            <span class="text-left leading-tight hidden sm:block">
                                <span class="block text-xs font-bold max-w-[140px] truncate">{{ $user->name }}</span>
                                <span class="block text-[10px] font-mono-data text-[#4B5563] capitalize">{{ $user->isMahasiswa() ? 'Profil & Badge' : 'Profil · '.$user->role }}</span>
                            </span>
                        </a>
                    </div>
                </header>

                <main class="monsi-main flex-1 min-w-0 p-4 sm:p-6 lg:p-8 pb-24 lg:pb-8">
                    <div class="max-w-6xl mx-auto">
                        @if(session('status'))
                            <div role="status" class="mb-5 px-4 py-3 rounded-xl bg-[#DCEBFA] border-[1.5px] border-[#171F4D] text-sm text-[#111827] font-semibold no-print">
                                {{ session('status') }}
                            </div>
                        @endif

                        @if($errors->any())
                            <div role="alert" class="mb-5 px-4 py-3 rounded-xl bg-[#FFE4E6] border-[1.5px] border-[#BE123C] text-sm text-[#9F1239] no-print">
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

            <nav aria-label="Menu bawah" class="lg:hidden fixed bottom-0 inset-x-0 bg-white border-t-[1.5px] border-[#171F4D] flex justify-around py-2 text-xs z-20">
                @if($user->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="px-2.5 py-2 rounded-lg font-bold {{ request()->routeIs('admin.dashboard') ? 'bg-[#38BDF8] text-[#111827]' : 'text-[#4B5563]' }}">Lab</a>
                    <a href="{{ route('admin.students') }}" class="px-2.5 py-2 rounded-lg font-bold inline-flex items-center gap-1 {{ request()->routeIs('admin.students*') ? 'bg-[#38BDF8] text-[#111827]' : 'text-[#4B5563]' }}">
                        <span>Mhs</span>
                        @if($adminPendingCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-[#DC2626] text-white text-[10px] font-mono-data leading-none">{{ $adminPendingCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.supervisors') }}" class="px-2.5 py-2 rounded-lg font-bold {{ request()->routeIs('admin.supervisors*') ? 'bg-[#38BDF8] text-[#111827]' : 'text-[#4B5563]' }}">Dosen</a>
                    <a href="{{ route('admin.rules') }}" class="px-2.5 py-2 rounded-lg font-bold {{ request()->routeIs('admin.rules') ? 'bg-[#38BDF8] text-[#111827]' : 'text-[#4B5563]' }}">Aturan</a>
                    <a href="{{ route('reports.index') }}" class="px-2.5 py-2 rounded-lg font-bold {{ request()->routeIs('reports.*') ? 'bg-[#38BDF8] text-[#111827]' : 'text-[#4B5563]' }}">Laporan</a>
                @elseif($user->isDosen())
                    <a href="{{ route('dosen.dashboard') }}" class="px-3 py-2 rounded-lg font-bold {{ request()->routeIs('dosen.dashboard', 'dosen.students.*') ? 'bg-[#38BDF8] text-[#111827]' : 'text-[#4B5563]' }}">Bimbingan</a>
                    <a href="{{ route('dosen.approvals') }}" class="px-3 py-2 rounded-lg font-bold inline-flex items-center gap-1.5 {{ request()->routeIs('dosen.approvals') ? 'bg-[#38BDF8] text-[#111827]' : 'text-[#4B5563]' }}">
                        <span>Izin</span>
                        @if($dosenPendingCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-[#DC2626] text-white text-[10px] font-mono-data leading-none">{{ $dosenPendingCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('reports.index') }}" class="px-3 py-2 rounded-lg font-bold {{ request()->routeIs('reports.*') ? 'bg-[#38BDF8] text-[#111827]' : 'text-[#4B5563]' }}">Laporan</a>
                @else
                    <a href="{{ route('mahasiswa.dashboard') }}" class="px-2.5 py-2 rounded-lg font-bold {{ request()->routeIs('mahasiswa.dashboard') ? 'bg-[#38BDF8] text-[#111827]' : 'text-[#4B5563]' }}">Beranda</a>
                    <a href="{{ route('mahasiswa.progress') }}" class="px-2.5 py-2 rounded-lg font-bold {{ request()->routeIs('mahasiswa.progress') ? 'bg-[#38BDF8] text-[#111827]' : 'text-[#4B5563]' }}">Progres</a>
                    <a href="{{ route('mahasiswa.attendance') }}" class="px-2.5 py-2 rounded-lg font-bold {{ request()->routeIs('mahasiswa.attendance') ? 'bg-[#38BDF8] text-[#111827]' : 'text-[#4B5563]' }}">Kalender</a>
                    <a href="{{ route('profile.show') }}" class="px-2.5 py-2 rounded-lg font-bold {{ request()->routeIs('profile.*') ? 'bg-[#38BDF8] text-[#111827]' : 'text-[#4B5563]' }}">Badge</a>
                @endif
            </nav>
        </div>

        <script>
            (function () {
                const sb = document.getElementById('monsi-sidebar');
                const btn = document.getElementById('sidebar-toggle');
                if (!sb || !btn) return;
                if (localStorage.getItem('monsi_sidebar') === 'collapsed') sb.classList.add('is-collapsed');
                btn.addEventListener('click', function () {
                    sb.classList.toggle('is-collapsed');
                    localStorage.setItem('monsi_sidebar', sb.classList.contains('is-collapsed') ? 'collapsed' : 'open');
                });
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
                btn.className = 'absolute inset-y-0 right-0 px-2.5 flex items-center text-[#4B5563] hover:text-[#111827] focus:outline-none';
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
