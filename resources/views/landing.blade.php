<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1E2A3B">
    <link rel="icon" type="image/png" href="/favicon.png?v=5">
    <link rel="apple-touch-icon" href="/images/prodi-if-mark.png?v=5">
    <title>MonSI | Sistem Monitoring Skripsi &amp; Wi-Fi Lab</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col">
    <header class="bg-[var(--bg)]/90 backdrop-blur-sm sticky top-0 z-20">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <a href="{{ route('landing') }}" class="w-11 h-11 rounded-[12px] bg-[#FFFDF9] border border-[var(--line)] p-1.5 flex items-center justify-center shrink-0 shadow-sm" aria-label="Beranda MonSI Teknik Informatika UTM">
                <img src="/images/prodi-if-mark.png?v=5" alt="Teknik Informatika UTM" width="32" height="32" class="w-full h-full object-contain">
            </a>
            <nav aria-label="Navigasi utama" class="flex items-center gap-2 shrink-0">
                @auth
                    @php
                        $dash = auth()->user()->isAdmin() ? route('admin.dashboard') : (auth()->user()->isDosen() ? route('dosen.dashboard') : route('mahasiswa.dashboard'));
                    @endphp
                    <a href="{{ $dash }}" class="btn-primary text-xs sm:text-sm whitespace-nowrap">Buka Dashboard</a>
                @else
                    <a href="{{ route('portal.show') }}" class="hidden sm:inline-flex text-xs font-semibold text-[var(--muted)] hover:text-[var(--ink)] px-2.5 py-2 whitespace-nowrap">Login Wi-Fi Lab</a>
                    <a href="{{ route('register') }}" class="btn-secondary text-xs sm:text-sm whitespace-nowrap">Daftar</a>
                    <a href="{{ route('login') }}" class="btn-primary text-xs sm:text-sm whitespace-nowrap">Masuk</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="flex-1">
        <section data-motion="hero" class="max-w-6xl mx-auto px-4 sm:px-6 pt-10 pb-14 sm:pt-16 sm:pb-20">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                <div class="lg:col-span-7">
                    <h1 data-motion="hero-item" class="text-3xl sm:text-5xl font-bold text-[var(--ink)] leading-[1.06]">
                        Kehadiran Wi-Fi Lab dan Progres Skripsi dalam Satu Portal.
                    </h1>
                    <p data-motion="hero-item" class="mt-4 text-sm sm:text-base text-[var(--muted)] leading-relaxed max-w-xl">
                        Mahasiswa login Wi-Fi laboratorium memakai NIM, durasi hadir tercatat otomatis lewat FreeRADIUS, dan dosen pembimbing memantau logbook, skor fokus, serta jadwal tahapan skripsi tanpa rekap manual.
                    </p>
                    <div data-motion="hero-item" class="mt-7 flex flex-wrap items-center gap-3">
                        @auth
                            <a href="{{ $dash }}" class="btn-primary px-5 py-2.5 text-sm">Buka Dashboard Saya</a>
                        @else
                            <a href="{{ route('login') }}" class="btn-primary px-5 py-2.5 text-sm">Masuk ke Portal</a>
                            <a href="{{ route('register') }}" class="btn-secondary px-5 py-2.5 text-sm">Daftar Akun Mahasiswa</a>
                        @endauth
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div data-motion="hero-focal" class="sheet-focal p-6 space-y-4">
                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-white/15">
                            <div>
                                <div class="font-tech text-[10px] uppercase text-[#EFB03C] flex items-center gap-2"><span class="live-dot"></span>ALUR SESI LAB</div>
                                <div class="text-sm font-bold text-white mt-1">Contoh catatan satu hari kerja</div>
                            </div>
                            <span class="text-[11px] font-mono-data px-2.5 py-1 rounded-full bg-[#EFB03C]/16 text-[#EFB03C] border border-[#EFB03C]/40">Contoh</span>
                        </div>

                        <div class="space-y-3 text-xs">
                            <div data-motion="hero-step" class="p-3.5 rounded-lg bg-white/8 border border-white/15 flex items-center justify-between gap-3">
                                <div>
                                    <div class="font-semibold text-white">Login Wi-Fi Lab</div>
                                    <div class="text-[#D1D5DB] mt-0.5">NIM + target pengerjaan hari ini</div>
                                </div>
                                <span class="font-mono-data font-semibold text-[#EFB03C] shrink-0">08:30 WIB</span>
                            </div>
                            <div data-motion="hero-step" class="p-3.5 rounded-lg bg-white/8 border border-white/15 flex items-center justify-between gap-3">
                                <div>
                                    <div class="font-semibold text-white">Pencatatan Otomatis</div>
                                    <div class="text-[#D1D5DB] mt-0.5">Update sesi tiap 5 menit &amp; kategori domain DNS</div>
                                </div>
                                <span class="font-mono-data font-semibold text-[#EFB03C] shrink-0">FreeRADIUS</span>
                            </div>
                            <div data-motion="hero-step" class="p-3.5 rounded-lg bg-white/8 border border-white/15 flex items-center justify-between gap-3">
                                <div>
                                    <div class="font-semibold text-white">Logbook &amp; Pantauan Dosen</div>
                                    <div class="text-[#D1D5DB] mt-0.5">Progres tahapan berbobot vs target jadwal</div>
                                </div>
                                <span class="font-mono-data font-semibold text-[#EFB03C] shrink-0">Siap Cetak</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="border-y-[1.5px] border-[var(--line)] bg-[var(--card)]">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-14 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-4">
                    <div class="font-tech text-[10px] uppercase text-[var(--saffron-ink)] mb-2">SISTEM TERINTEGRASI</div>
                    <h2 class="text-xl font-bold text-[var(--ink)]">Cara Kerja Sistem di Lab</h2>
                    <p class="text-xs sm:text-sm text-[var(--muted)] mt-2 leading-relaxed">
                        Setiap perangkat yang terhubung ke Access Point MikroTik lab otomatis terverifikasi ke akun MonSI tanpa perlu absen sidik jari atau foto wajah.
                    </p>
                </div>

                <div class="lg:col-span-8 divide-y divide-[var(--line2)] border-y-[1.5px] border-[var(--line)]">
                    <div class="py-4 grid grid-cols-1 sm:grid-cols-12 gap-2 sm:gap-4">
                        <div class="sm:col-span-4 font-bold text-sm text-[var(--ink)]">Presensi Wi-Fi Otomatis</div>
                        <p class="sm:col-span-8 text-xs sm:text-sm text-[var(--muted)] leading-relaxed">
                            Cukup sambungkan laptop atau ponsel ke Wi-Fi lab (maksimal 2 perangkat per NIM). Jam datang, durasi aktif, dan waktu pulang dihitung otomatis dari sesi jaringan.
                        </p>
                    </div>
                    <div class="py-4 grid grid-cols-1 sm:grid-cols-12 gap-2 sm:gap-4">
                        <div class="sm:col-span-4 font-bold text-sm text-[var(--ink)]">Fokus Belajar &amp; Jadwal Skripsi</div>
                        <p class="sm:col-span-8 text-xs sm:text-sm text-[var(--muted)] leading-relaxed">
                            Aktivitas domain belajar dicatat oleh AdGuard Home sebagai skor fokus harian. Tahapan skripsi dihitung berbobot 100% dan langsung memberi tanda jika tertinggal dari target tanggal.
                        </p>
                    </div>
                    <div class="py-4 grid grid-cols-1 sm:grid-cols-12 gap-2 sm:gap-4">
                        <div class="sm:col-span-4 font-bold text-sm text-[var(--ink)]">Badge Progresif &amp; Laporan Rapat</div>
                        <p class="sm:col-span-8 text-xs sm:text-sm text-[var(--muted)] leading-relaxed">
                            Mahasiswa mengumpulkan 6 jalur badge bertingkat (Perunggu sampai Zamrud) untuk menjaga ritme kerja, sementara dosen dan admin mencetak laporan kehadiran dalam format PDF atau CSV.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section class="max-w-6xl mx-auto px-4 sm:px-6 py-14">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div class="lg:col-span-7 sheet p-6 sm:p-7 flex flex-col justify-between gap-4">
                    <div>
                        <div class="font-tech text-[10px] uppercase text-[var(--saffron-ink)] mb-1.5">AKSES MAHASISWA</div>
                        <h2 class="text-lg font-bold text-[var(--ink)]">Untuk Mahasiswa Skripsi</h2>
                        <p class="text-xs sm:text-sm text-[var(--muted)] mt-1.5 leading-relaxed">
                            Daftarkan akun satu kali memakai NIM dan pilih dosen pembimbing. Setelah akun disetujui, Wi-Fi laboratorium langsung aktif untuk mencatat kehadiran harian, mengisi logbook progres, melihat kalender bulanan, dan mengajukan izin.
                        </p>
                    </div>
                    <div>
                        <a href="{{ route('register') }}" class="btn-primary text-xs sm:text-sm">Buat Akun Mahasiswa</a>
                    </div>
                </div>

                <div class="lg:col-span-5 sheet-inset p-6 sm:p-7 flex flex-col justify-between gap-4">
                    <div>
                        <div class="font-tech text-[10px] uppercase text-[var(--ink)] mb-1.5">AKSES STAF</div>
                        <h2 class="text-lg font-bold text-[var(--ink)]">Untuk Dosen &amp; Admin Lab</h2>
                        <p class="text-xs sm:text-sm text-[var(--ink)]/85 mt-1.5 leading-relaxed">
                            Pantau siapa yang hadir di kalender lab, buka grafik jam kerja per mahasiswa, beri catatan bimbingan, atur status lulus atau cuti, dan ekspor laporan bulanan.
                        </p>
                    </div>
                    <div>
                        <a href="{{ route('login') }}" class="btn-secondary text-xs sm:text-sm">Masuk Staf / Pembimbing</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-[var(--line)] bg-[var(--card)]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-5 flex flex-wrap items-center justify-between gap-2 text-xs text-[var(--muted)]">
            <span class="font-mono-data">&copy; {{ date('Y') }} MonSI | Monitoring Skripsi Laboratorium</span>
            <div class="flex items-center gap-4 font-semibold">
                <a href="{{ route('login') }}" class="hover:text-[var(--saffron-ink)]">Masuk</a>
                <a href="{{ route('register') }}" class="hover:text-[var(--saffron-ink)]">Daftar</a>
                <a href="{{ route('portal.show') }}" class="hover:text-[var(--saffron-ink)]">Login Wi-Fi Lab</a>
            </div>
        </div>
    </footer>
</body>
</html>
