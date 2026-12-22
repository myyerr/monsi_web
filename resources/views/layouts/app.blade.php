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
    <style>@media print { aside, header, nav, .no-print { display: none !important; } main { padding: 0 !important; } .sheet { box-shadow: none !important; border-color: #CBD5E1 !important; } }</style>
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
        @endphp
        <div class="min-h-screen flex flex-col lg:flex-row">
            <aside class="hidden lg:flex lg:flex-col lg:w-60 bg-white border-r border-[#DCE3EA] shrink-0">
                <div class="px-5 py-4">
                    <img src="/images/monsi-lockup.png" alt="MonSI — Monitoring Skripsi" style="width:150px;height:auto;" class="block mx-auto">
                </div>

                <nav class="p-3 flex-1 space-y-1 text-sm">
                    @if($user->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Ringkasan Lab</a>
                        <a href="{{ route('admin.students') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('admin.students') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Mahasiswa &amp; Wi-Fi</a>
                        <a href="{{ route('admin.supervisors') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('admin.supervisors*') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Dosen Pembimbing</a>
                        <a href="{{ route('admin.rules') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('admin.rules') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Aturan Jam Lab</a>
                        <a href="{{ route('admin.domains') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('admin.domains') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Kategori Domain</a>
                        <a href="{{ route('reports.index') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('reports.*') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Laporan &amp; Cetak</a>
                    @elseif($user->isDosen())
                        <a href="{{ route('dosen.dashboard') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('dosen.dashboard', 'dosen.students.*') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Pantauan Bimbingan</a>
                        <a href="{{ route('dosen.approvals') }}" class="flex items-center justify-between px-3 py-2 rounded-lg font-medium {{ request()->routeIs('dosen.approvals') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">
                            <span>Persetujuan &amp; Izin</span>
                            @if($dosenPendingCount > 0)
                                <span class="pill pill-amber font-mono-data">{{ $dosenPendingCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('reports.index') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('reports.*') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Laporan &amp; Cetak</a>
                    @else
                        <a href="{{ route('mahasiswa.dashboard') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('mahasiswa.dashboard') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Beranda</a>
                        <a href="{{ route('mahasiswa.progress') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('mahasiswa.progress') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Progres Skripsi</a>
                        <a href="{{ route('mahasiswa.attendance') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('mahasiswa.attendance') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Kalender &amp; Izin</a>
                        <a href="{{ route('profile.show') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('profile.*') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Profil &amp; Pencapaian</a>
                    @endif
                </nav>

                <div class="p-4 border-t border-[#DCE3EA] text-xs">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn-secondary w-full text-xs py-1.5">Keluar</button>
                    </form>
                </div>
            </aside>

            <div class="flex-1 min-w-0 flex flex-col">
                <header class="bg-white border-b border-[#DCE3EA] px-4 lg:px-8 py-2.5 flex items-center justify-between sticky top-0 z-20">
                    <div class="flex items-center lg:hidden">
                        <img src="/images/monsi-lockup.png" alt="MonSI" style="height:32px;width:auto;" class="block">
                    </div>
                    <div class="hidden lg:block text-xs text-[#526575]">
                        {{ now()->translatedFormat('l, d F Y') }} &bull; WIB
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
    @else
        <main class="min-h-screen flex items-center justify-center p-4">
            @yield('content')
        </main>
    @endauth
</body>
</html>
