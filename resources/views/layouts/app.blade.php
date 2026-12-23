<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F766E">
    <link rel="icon" type="image/png" href="/favicon.png?v=2">
    <link rel="apple-touch-icon" href="/images/monsi-logo.png">
    <link rel="manifest" href="/manifest.json">
    <title>@yield('title', 'MonSI — Monitoring Skripsi Lab')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        #monsi-sidebar { width: 15rem; transition: width .18s ease; }
        #monsi-sidebar .logo-mark { display: none; }
        #monsi-sidebar.is-collapsed { width: 4.5rem; }
        #monsi-sidebar.is-collapsed .logo-lockup,
        #monsi-sidebar.is-collapsed .nav-label,
        #monsi-sidebar.is-collapsed .nav-badge { display: none; }
        #monsi-sidebar.is-collapsed .logo-mark { display: block; }
        #monsi-sidebar.is-collapsed .nav-item { justify-content: center; padding-left: 0; padding-right: 0; }
        dialog::backdrop { background: rgba(15, 23, 42, .45); }
        @media print { aside, header, nav, .no-print { display: none !important; } main { padding: 0 !important; } .sheet { box-shadow: none !important; border-color: #CBD5E1 !important; } }
    </style>
</head>
<body class="min-h-screen">
    @auth
        @php
            $user = auth()->user();
            $initials = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))->join('');
            $dosenPendingCount = 0;
            if ($user->isDosen() && $user->supervisor) {
                $supStudentIds = $user->supervisor->students()->pluck('students.id');
                $dosenPendingCount = $user->supervisor->students()->where('approval_status', 'pending')->count()
                    + \App\Models\StudentLeave::whereIn('student_id', $supStudentIds)->where('status', 'pending')->count();
            }
            $homeRoute = $user->isAdmin()
                ? route('admin.dashboard')
                : ($user->isDosen() ? route('dosen.dashboard') : route('mahasiswa.dashboard'));
        @endphp
        <div class="min-h-screen flex flex-col lg:flex-row">
            <aside id="monsi-sidebar" class="hidden lg:flex lg:flex-col bg-white border-r border-[#DCE3EA] shrink-0">
                <button type="button" id="sidebar-toggle" title="Klik logo untuk buka / tutup sidebar" class="px-4 py-4 flex items-center justify-center min-h-[68px] w-full hover:bg-[#F5F7F9] transition-colors cursor-pointer">
                    <img src="/images/monsi-lockup.png" alt="MonSI — Monitoring Skripsi" style="width:146px;height:auto;" class="logo-lockup mx-auto">
                    <img src="/images/monsi-logo.png" alt="MonSI" style="width:36px;height:36px;" class="logo-mark mx-auto">
                </button>

                <nav class="p-2.5 flex-1 space-y-1 text-sm">
                    @if($user->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" title="Ringkasan Lab" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                            <span class="nav-label truncate">Ringkasan Lab</span>
                        </a>
                        <a href="{{ route('admin.students') }}" title="Mahasiswa & Wi-Fi" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium {{ request()->routeIs('admin.students') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            <span class="nav-label truncate">Mahasiswa &amp; Wi-Fi</span>
                        </a>
                        <a href="{{ route('admin.supervisors') }}" title="Dosen Pembimbing" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium {{ request()->routeIs('admin.supervisors*') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                            <span class="nav-label truncate">Dosen Pembimbing</span>
                        </a>
                        <a href="{{ route('admin.rules') }}" title="Aturan Jam Lab" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium {{ request()->routeIs('admin.rules') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            <span class="nav-label truncate">Aturan Jam Lab</span>
                        </a>
                        <a href="{{ route('admin.domains') }}" title="Kategori Domain" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium {{ request()->routeIs('admin.domains') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                            <span class="nav-label truncate">Kategori Domain</span>
                        </a>
                        <a href="{{ route('reports.index') }}" title="Laporan & Cetak" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium {{ request()->routeIs('reports.*') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>
                            <span class="nav-label truncate">Laporan &amp; Cetak</span>
                        </a>
                    @elseif($user->isDosen())
                        <a href="{{ route('dosen.dashboard') }}" title="Pantauan Bimbingan" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium {{ request()->routeIs('dosen.dashboard', 'dosen.students.*') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                            <span class="nav-label truncate">Pantauan Bimbingan</span>
                        </a>
                        <a href="{{ route('dosen.approvals') }}" title="Persetujuan & Izin" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium {{ request()->routeIs('dosen.approvals') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                            <span class="nav-label flex-1 truncate">Persetujuan &amp; Izin</span>
                            @if($dosenPendingCount > 0)
                                <span class="nav-badge pill pill-amber font-mono-data">{{ $dosenPendingCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('reports.index') }}" title="Laporan & Cetak" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium {{ request()->routeIs('reports.*') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/></svg>
                            <span class="nav-label truncate">Laporan &amp; Cetak</span>
                        </a>
                    @else
                        <a href="{{ route('mahasiswa.dashboard') }}" title="Beranda" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium {{ request()->routeIs('mahasiswa.dashboard') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
                            <span class="nav-label truncate">Beranda</span>
                        </a>
                        <a href="{{ route('mahasiswa.progress') }}" title="Progres Skripsi" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium {{ request()->routeIs('mahasiswa.progress') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                            <span class="nav-label truncate">Progres Skripsi</span>
                        </a>
                        <a href="{{ route('mahasiswa.attendance') }}" title="Kalender & Izin" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium {{ request()->routeIs('mahasiswa.attendance') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                            <span class="nav-label truncate">Kalender &amp; Izin</span>
                        </a>
                        <a href="{{ route('profile.show') }}" title="Profil & Pencapaian" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium {{ request()->routeIs('profile.*') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
                            <span class="nav-label truncate">Profil &amp; Pencapaian</span>
                        </a>
                    @endif
                </nav>

                <div class="p-3 border-t border-[#DCE3EA] text-xs">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Keluar" class="nav-item btn-secondary w-full text-xs py-1.5 flex items-center justify-center gap-2">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            <span class="nav-label">Keluar</span>
                        </button>
                    </form>
                </div>
            </aside>

            <div class="flex-1 min-w-0 flex flex-col">
                <header class="bg-white border-b border-[#DCE3EA] px-4 lg:px-6 py-2.5 flex items-center justify-between sticky top-0 z-20">
                    <div class="flex items-center gap-3">
                        <a href="{{ $homeRoute }}" title="Kembali ke dashboard awal" class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-[#DCE3EA] text-[#526575] hover:bg-[#E6F4F1] hover:text-[#0F766E] transition-colors">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
                        </a>
                        <img src="/images/monsi-lockup.png" alt="MonSI" style="height:30px;width:auto;" class="block lg:hidden">
                        <span class="hidden lg:inline text-xs text-[#526575]">{{ now()->translatedFormat('l, d F Y') }} &bull; WIB</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <a href="{{ route('profile.show') }}" class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg border transition-colors {{ request()->routeIs('profile.*') ? 'bg-[#E6F4F1] border-[#99D5C9] text-[#0F766E]' : 'bg-[#F5F7F9] border-[#DCE3EA] hover:bg-[#E6F4F1]/60 text-[#13222E]' }}">
                            <span class="w-7 h-7 rounded-full bg-[#0F766E] text-white text-[11px] font-bold flex items-center justify-center shrink-0">{{ $initials }}</span>
                            <span class="text-left leading-tight hidden sm:block">
                                <span class="block text-xs font-semibold max-w-[140px] truncate">{{ $user->name }}</span>
                                <span class="block text-[10px] text-[#526575] capitalize">{{ $user->isMahasiswa() ? 'Profil & Badge' : 'Profil · '.$user->role }}</span>
                            </span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="lg:hidden">
                            @csrf
                            <button type="submit" class="text-xs font-medium text-[#BE123C] px-2 py-1">Keluar</button>
                        </form>
                    </div>
                </header>

                <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 pb-24 lg:pb-8">
                    <div class="max-w-6xl mx-auto">
                        @if(session('status'))
                            <div class="mb-5 px-4 py-3 rounded-lg bg-[#E6F4F1] border border-[#99D5C9] text-sm text-[#0F766E] font-medium no-print">
                                {{ session('status') }}
                            </div>
                        @endif

                        @if($errors->any())
                            <div class="mb-5 px-4 py-3 rounded-lg bg-[#FFE4E6] border border-[#FDA4AF] text-sm text-[#BE123C] no-print">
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

            <nav class="lg:hidden fixed bottom-0 inset-x-0 bg-white border-t border-[#DCE3EA] flex justify-around py-2 text-xs z-20">
                @if($user->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="px-2 py-1 font-medium {{ request()->routeIs('admin.dashboard') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Lab</a>
                    <a href="{{ route('admin.students') }}" class="px-2 py-1 font-medium {{ request()->routeIs('admin.students') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Mhs</a>
                    <a href="{{ route('admin.supervisors') }}" class="px-2 py-1 font-medium {{ request()->routeIs('admin.supervisors*') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Dosen</a>
                    <a href="{{ route('admin.rules') }}" class="px-2 py-1 font-medium {{ request()->routeIs('admin.rules') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Aturan</a>
                    <a href="{{ route('reports.index') }}" class="px-2 py-1 font-medium {{ request()->routeIs('reports.*') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Laporan</a>
                @elseif($user->isDosen())
                    <a href="{{ route('dosen.dashboard') }}" class="px-2 py-1 font-medium {{ request()->routeIs('dosen.dashboard', 'dosen.students.*') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Bimbingan</a>
                    <a href="{{ route('dosen.approvals') }}" class="px-2 py-1 font-medium {{ request()->routeIs('dosen.approvals') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Izin{{ $dosenPendingCount > 0 ? " ({$dosenPendingCount})" : '' }}</a>
                    <a href="{{ route('reports.index') }}" class="px-2 py-1 font-medium {{ request()->routeIs('reports.*') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Laporan</a>
                @else
                    <a href="{{ route('mahasiswa.dashboard') }}" class="px-2 py-1 font-medium {{ request()->routeIs('mahasiswa.dashboard') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Beranda</a>
                    <a href="{{ route('mahasiswa.progress') }}" class="px-2 py-1 font-medium {{ request()->routeIs('mahasiswa.progress') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Progres</a>
                    <a href="{{ route('mahasiswa.attendance') }}" class="px-2 py-1 font-medium {{ request()->routeIs('mahasiswa.attendance') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Kalender</a>
                    <a href="{{ route('profile.show') }}" class="px-2 py-1 font-medium {{ request()->routeIs('profile.*') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Badge</a>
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
</body>
</html>
