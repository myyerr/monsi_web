<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F766E">
    <link rel="icon" type="image/png" href="/favicon.png?v=2">
    <link rel="apple-touch-icon" href="/images/monsi-logo.png">
    <title>MonSI — Sistem Monitoring Skripsi &amp; Wi-Fi Lab</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F5F7F9] text-[#13222E] flex flex-col">
    <header class="bg-white/95 backdrop-blur border-b border-[#DCE3EA] sticky top-0 z-20">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center">
                <img src="/images/monsi-lockup.png" alt="MonSI — Monitoring Skripsi" style="height:36px;width:auto;" class="block">
            </a>
            <div class="flex items-center gap-2.5">
                @auth
                    @php
                        $dash = auth()->user()->isAdmin() ? route('admin.dashboard') : (auth()->user()->isDosen() ? route('dosen.dashboard') : route('mahasiswa.dashboard'));
                    @endphp
                    <a href="{{ $dash }}" class="btn-primary text-xs sm:text-sm">Buka Dashboard</a>
                @else
                    <a href="{{ route('register') }}" class="btn-secondary text-xs sm:text-sm">Daftar</a>
                    <a href="{{ route('login') }}" class="btn-primary text-xs sm:text-sm">Masuk</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        <section class="max-w-6xl mx-auto px-4 sm:px-6 pt-14 pb-16 sm:pt-20 sm:pb-20">
            <div class="max-w-3xl">
                <span class="pill pill-teal mb-4 inline-block">Laboratorium Skripsi &bull; FreeRADIUS + DNS Analytics</span>
                <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-[#13222E] leading-[1.15]">
                    Monitoring Kehadiran &amp; Progres Skripsi Lab secara Otomatis.
                </h1>
                <p class="mt-4 text-sm sm:text-base text-[#526575] leading-relaxed max-w-2xl">
                    MonSI menghubungkan login Wi-Fi laboratorium dengan pencatatan jam hadir, skor fokus belajar, logbook harian, progres tahapan skripsi berbobot, dan sistem pencapaian dalam satu portal terpadu.
                </p>
                <div class="mt-7 flex flex-wrap items-center gap-3">
                    @auth
                        <a href="{{ $dash }}" class="btn-primary px-5 py-2.5 text-sm">Lanjut ke Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="btn-primary px-5 py-2.5 text-sm">Masuk ke Portal</a>
                        <a href="{{ route('register') }}" class="btn-secondary px-5 py-2.5 text-sm">Daftar Mahasiswa Baru</a>
                        <a href="{{ route('portal.show') }}" class="text-xs sm:text-sm font-medium text-[#0F766E] hover:underline px-2 py-2">Login Wi-Fi Lab &rarr;</a>
                    @endauth
                </div>
            </div>

            <div class="mt-14 grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="sheet p-5">
                    <div class="w-9 h-9 rounded-lg bg-[#E6F4F1] text-[#0F766E] font-mono-data font-bold text-sm flex items-center justify-center mb-3">01</div>
                    <h2 class="text-sm font-bold text-[#13222E]">Presensi Wi-Fi Otomatis</h2>
                    <p class="text-xs text-[#526575] mt-1.5 leading-relaxed">
                        Sambungkan laptop ke Wi-Fi lab dan login menggunakan NIM. Jam datang, durasi hadir, dan sesi aktif tercatat otomatis lewat MikroTik &amp; FreeRADIUS tanpa absen pulang manual.
                    </p>
                </div>
                <div class="sheet p-5">
                    <div class="w-9 h-9 rounded-lg bg-[#E6F4F1] text-[#0F766E] font-mono-data font-bold text-sm flex items-center justify-center mb-3">02</div>
                    <h2 class="text-sm font-bold text-[#13222E]">Skor Fokus &amp; Progres Berbobot</h2>
                    <p class="text-xs text-[#526575] mt-1.5 leading-relaxed">
                        Pantau konsistensi fokus dari aktivitas domain belajar (AdGuard DNS), catat logbook harian, dan bandingkan progres tahapan skripsi dengan target jadwal hari ini.
                    </p>
                </div>
                <div class="sheet p-5">
                    <div class="w-9 h-9 rounded-lg bg-[#E6F4F1] text-[#0F766E] font-mono-data font-bold text-sm flex items-center justify-center mb-3">03</div>
                    <h2 class="text-sm font-bold text-[#13222E]">Bimbingan, Laporan &amp; Badge</h2>
                    <p class="text-xs text-[#526575] mt-1.5 leading-relaxed">
                        Dosen pembimbing memantau kalender kehadiran, grafik jam lab, persetujuan izin, dan cetak laporan PDF/CSV, sementara mahasiswa terdorong oleh 6 jalur badge progresif.
                    </p>
                </div>
            </div>
        </section>

        <section class="border-t border-[#DCE3EA] bg-white">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-12">
                <h2 class="text-base font-bold text-[#13222E] mb-5">Alur Singkat Penggunaan di Lab</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 text-xs">
                    <div class="p-4 rounded-xl bg-[#F5F7F9] border border-[#DCE3EA]">
                        <div class="font-bold text-[#0F766E] mb-1">Mahasiswa Skripsi</div>
                        <p class="text-[#526575] leading-relaxed">Daftar akun sekali, tunggu persetujuan pembimbing/admin, lalu login Wi-Fi lab setiap datang dan isi logbook progres harian.</p>
                    </div>
                    <div class="p-4 rounded-xl bg-[#F5F7F9] border border-[#DCE3EA]">
                        <div class="font-bold text-[#0F766E] mb-1">Dosen Pembimbing</div>
                        <p class="text-[#526575] leading-relaxed">Lihat siapa yang sedang di lab, pantau mahasiswa yang tertinggal dari jadwal, beri catatan bimbingan, dan setujui pendaftaran maupun izin.</p>
                    </div>
                    <div class="p-4 rounded-xl bg-[#F5F7F9] border border-[#DCE3EA]">
                        <div class="font-bold text-[#0F766E] mb-1">Admin Laboratorium</div>
                        <p class="text-[#526575] leading-relaxed">Atur target jam harian, kelola akun mahasiswa &amp; dosen, kategori domain produktif/distraksi, serta ekspor rekap kehadiran bulanan.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-[#DCE3EA] bg-[#F5F7F9]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-5 flex flex-wrap items-center justify-between gap-2 text-xs text-[#526575]">
            <span>&copy; {{ date('Y') }} MonSI — Monitoring Skripsi Laboratorium</span>
            <div class="flex items-center gap-4">
                <a href="{{ route('login') }}" class="hover:text-[#0F766E]">Masuk</a>
                <a href="{{ route('register') }}" class="hover:text-[#0F766E]">Daftar</a>
                <a href="{{ route('portal.show') }}" class="hover:text-[#0F766E]">Wi-Fi Lab</a>
            </div>
        </div>
    </footer>
</body>
</html>
