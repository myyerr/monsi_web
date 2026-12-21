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
        @php $user = auth()->user(); @endphp
        <div class="min-h-screen flex flex-col lg:flex-row">
            <aside class="hidden lg:flex lg:flex-col lg:w-60 bg-white border-r border-[#DCE3EA] shrink-0">
                <div class="px-5 py-4">
                    <img src="/images/monsi-lockup.png" alt="MonSI — Monitoring Skripsi" style="width:150px;height:auto;" class="block mx-auto">
                </div>

                <nav class="p-3 flex-1 space-y-1 text-sm">
                    @if($user->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Ringkasan Lab</a>
                        <a href="{{ route('admin.students') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('admin.students') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Mahasiswa & Wi-Fi</a>
                        <a href="{{ route('admin.rules') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('admin.rules') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Aturan Jam Lab</a>
                        <a href="{{ route('admin.domains') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('admin.domains') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Kategori Domain</a>
                        <a href="{{ route('reports.index') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('reports.*') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Laporan &amp; Cetak</a>
                        <a href="{{ route('portal.show') }}" class="block px-3 py-2 rounded-lg font-medium text-[#526575] hover:bg-[#F5F7F9]">Pratinjau Captive Portal</a>
                    @elseif($user->isDosen())
                        <a href="{{ route('dosen.dashboard') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('dosen.dashboard') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Pantauan Bimbingan</a>
                        <a href="{{ route('reports.index') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('reports.*') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Laporan &amp; Cetak</a>
                    @else
                        <a href="{{ route('mahasiswa.dashboard') }}" class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('mahasiswa.dashboard') ? 'bg-[#E6F4F1] text-[#0F766E]' : 'text-[#526575] hover:bg-[#F5F7F9]' }}">Ruang Kerja Saya</a>
                        <a href="{{ route('portal.show') }}" class="block px-3 py-2 rounded-lg font-medium text-[#526575] hover:bg-[#F5F7F9]">Portal Wi-Fi Lab</a>
                    @endif
                </nav>

                <div class="p-4 border-t border-[#DCE3EA] text-xs">
                    <div class="font-semibold text-[#13222E] truncate">{{ $user->name }}</div>
                    <div class="text-[#526575] capitalize mb-3">{{ $user->role }}</div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn-secondary w-full text-xs py-1.5">Keluar</button>
                    </form>
                </div>
            </aside>

            <header class="lg:hidden bg-white border-b border-[#DCE3EA] px-4 py-3 flex items-center justify-between sticky top-0 z-20">
                <div class="flex items-center">
                    <img src="/images/monsi-lockup.png" alt="MonSI" style="height:34px;width:auto;" class="block">
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-[#526575] max-w-[130px] truncate">{{ $user->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-xs font-medium text-[#BE123C] px-2 py-1">Keluar</button>
                    </form>
                </div>
            </header>

            <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 pb-24 lg:pb-8">
                <div class="max-w-6xl mx-auto">
                    @if(session('status'))
                        <div class="mb-5 px-4 py-3 rounded-lg bg-[#E6F4F1] border border-[#99D5C9] text-sm text-[#0F766E] font-medium">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="mb-5 px-4 py-3 rounded-lg bg-[#FFE4E6] border border-[#FDA4AF] text-sm text-[#BE123C]">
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

            <nav class="lg:hidden fixed bottom-0 inset-x-0 bg-white border-t border-[#DCE3EA] flex justify-around py-2 text-xs z-20">
                @if($user->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="px-2 py-1 font-medium {{ request()->routeIs('admin.dashboard') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Lab</a>
                    <a href="{{ route('admin.students') }}" class="px-2 py-1 font-medium {{ request()->routeIs('admin.students') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Mahasiswa</a>
                    <a href="{{ route('admin.rules') }}" class="px-2 py-1 font-medium {{ request()->routeIs('admin.rules') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Aturan</a>
                    <a href="{{ route('admin.domains') }}" class="px-2 py-1 font-medium {{ request()->routeIs('admin.domains') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Domain</a>
                    <a href="{{ route('reports.index') }}" class="px-2 py-1 font-medium {{ request()->routeIs('reports.*') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Laporan</a>
                @elseif($user->isDosen())
                    <a href="{{ route('dosen.dashboard') }}" class="px-3 py-1 font-medium {{ request()->routeIs('dosen.dashboard') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Pantauan</a>
                    <a href="{{ route('reports.index') }}" class="px-3 py-1 font-medium {{ request()->routeIs('reports.*') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Laporan</a>
                @else
                    <a href="{{ route('mahasiswa.dashboard') }}" class="px-3 py-1 font-medium {{ request()->routeIs('mahasiswa.dashboard') ? 'text-[#0F766E]' : 'text-[#526575]' }}">Ruang Kerja</a>
                    <a href="{{ route('portal.show') }}" class="px-3 py-1 font-medium text-[#526575]">Wi-Fi Lab</a>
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
