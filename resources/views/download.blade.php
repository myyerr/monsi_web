<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#2A2B22">
    <link rel="icon" type="image/png" href="/favicon.png?v=3">
    <link rel="apple-touch-icon" href="/images/monsi-logo.png">
    <title>Unduh Aplikasi Android Dosen | MonSI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&family=Michroma&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col">
    <header class="bg-white/95 border-b-[1.5px] border-[#2A2B22] sticky top-0 z-20">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center">
                <img src="/images/monsi-lockup.png?v=3" alt="MonSI" width="132" height="36" style="height:36px;width:auto;" class="block">
            </a>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('landing') }}" class="btn-secondary text-xs sm:text-sm">Beranda</a>
                <a href="{{ route('login') }}" class="btn-primary text-xs sm:text-sm">Masuk Web</a>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-10">
        <section data-motion="hero" class="sheet-focal p-7 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-7">
                <div data-motion="hero-item" class="font-tech text-[10px] uppercase text-[#D4ED57]">KHUSUS DOSEN PEMBIMBING</div>
                <h1 data-motion="hero-item" class="text-2xl sm:text-4xl font-bold text-white mt-2 leading-tight">
                    Aplikasi Android MonSI Dosen
                </h1>
                <p data-motion="hero-item" class="mt-3 text-sm sm:text-base text-[#D1D5DB] leading-relaxed">
                    Pantau kehadiran mahasiswa bimbingan di laboratorium, periksa grafik jam kerja harian, tinjau logbook, dan setujui pendaftaran Wi-Fi langsung dari ponsel Android.
                </p>

                <div data-motion="hero-item" class="mt-6 flex flex-wrap items-center gap-3">
                    <a href="https://github.com/myyerr/monsi_app/releases/latest/download/monsi-dosen.apk" target="_blank" rel="noopener" class="btn-light px-5 py-3 text-sm font-bold">
                        <svg class="w-4 h-4 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        Unduh APK MonSI Dosen
                    </a>
                    <span class="font-mono-data text-xs text-[#D1D5DB]">Format .apk | Android 8.0+</span>
                </div>
            </div>

            <div data-motion="hero-focal" class="lg:col-span-5 rounded-xl bg-white/8 border border-white/20 p-5 space-y-3 text-xs">
                <div class="flex items-center gap-3 pb-3 border-b border-white/15">
                    <img src="/images/monsi-logo.png?v=3" alt="Logo MonSI" width="44" height="44" class="rounded-lg bg-white p-1 shrink-0">
                    <div>
                        <div class="font-bold text-white text-sm">MonSI Dosen</div>
                        <div class="font-mono-data text-[11px] text-[#D4ED57]">Rilis terbaru (GitHub Releases)</div>
                    </div>
                </div>
                <div>
                    <div class="text-[#D1D5DB] mb-1">Alamat Server untuk dimasukkan di aplikasi:</div>
                    <div class="flex items-center gap-2">
                        <code id="server-url-val" class="flex-1 px-3 py-2 rounded-lg bg-[#1A1B15] text-[#D4ED57] font-mono-data text-xs border border-[#D4ED57]/30 truncate">{{ url('/') }}</code>
                        <button type="button" id="copy-server-btn" onclick="copyServerUrl()" class="px-3 py-2 rounded-lg bg-[#D4ED57] hover:bg-[#E2F47A] text-[#111827] font-bold text-xs min-h-[36px]">Salin</button>
                    </div>
                </div>
                <p class="text-[11px] text-[#D1D5DB] leading-relaxed">
                    Halaman ini ditujukan khusus untuk dosen pembimbing. Mahasiswa cukup mengakses portal web melalui browser.
                </p>
            </div>
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 sheet p-6 sm:p-7">
                <div class="font-tech text-[10px] uppercase text-[#5A6A18] mb-1">PANDUAN INSTALASI</div>
                <h2 class="text-lg font-bold text-[#111827]">Langkah Instalasi di Android</h2>
                <p class="text-xs text-[#4B5563] mt-1">Karena aplikasi didistribusikan langsung untuk internal lab (tidak lewat Play Store), ikuti 4 langkah singkat ini:</p>

                <ol class="mt-5 space-y-4 text-sm">
                    <li class="flex gap-3.5">
                        <span class="w-7 h-7 rounded-lg bg-[#DCE8AD] border border-[#2A2B22] text-[#111827] font-mono-data font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">1</span>
                        <div>
                            <div class="font-bold text-[#111827]">Unduh berkas APK</div>
                            <p class="text-xs text-[#4B5563] mt-0.5 leading-relaxed">Tekan tombol <strong>Unduh APK MonSI Dosen</strong> di atas menggunakan browser ponsel Android.</p>
                        </div>
                    </li>
                    <li class="flex gap-3.5">
                        <span class="w-7 h-7 rounded-lg bg-[#DCE8AD] border border-[#2A2B22] text-[#111827] font-mono-data font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">2</span>
                        <div>
                            <div class="font-bold text-[#111827]">Izinkan pemasangan dari browser</div>
                            <p class="text-xs text-[#4B5563] mt-0.5 leading-relaxed">Buka berkas <code>monsi-dosen.apk</code>. Jika muncul peringatan keamanan, pilih <strong>Setelan</strong> lalu aktifkan <strong>Izinkan dari sumber ini</strong>, kemudian tekan <strong>Instal</strong>.</p>
                        </div>
                    </li>
                    <li class="flex gap-3.5">
                        <span class="w-7 h-7 rounded-lg bg-[#DCE8AD] border border-[#2A2B22] text-[#111827] font-mono-data font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">3</span>
                        <div>
                            <div class="font-bold text-[#111827]">Masuk dengan akun dosen</div>
                            <p class="text-xs text-[#4B5563] mt-0.5 leading-relaxed">Buka aplikasi lalu login menggunakan email dosen dan password yang diberikan Admin Lab. Alamat server (<code class="font-mono-data text-[#5A6A18] font-semibold">{{ url('/') }}</code>) sudah terisi otomatis; tekan ikon pengaturan di pojok kanan atas layar login jika suatu saat alamat server berubah.</p>
                        </div>
                    </li>
                    <li class="flex gap-3.5">
                        <span class="w-7 h-7 rounded-lg bg-[#DCE8AD] border border-[#2A2B22] text-[#111827] font-mono-data font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">4</span>
                        <div>
                            <div class="font-bold text-[#111827]">Pastikan terhubung ke jaringan lab</div>
                            <p class="text-xs text-[#4B5563] mt-0.5 leading-relaxed">Gunakan Wi-Fi kampus saat di laboratorium. Jika ingin mengakses dari luar kampus, aktifkan koneksi VPN/Tailscale lab terlebih dahulu.</p>
                        </div>
                    </li>
                </ol>
            </div>

            <div class="lg:col-span-5 space-y-5">
                <section class="sheet p-6">
                    <h2 class="text-base font-bold text-[#111827] mb-3">Yang Bisa Dilakukan di Aplikasi</h2>
                    <ul class="space-y-2.5 text-xs text-[#4B5563]">
                        <li class="pb-2.5 border-b border-[#C9CFC6]">
                            <span class="font-bold text-[#111827] block">Pantauan Live Wi-Fi &amp; Kalender Lab</span>
                            Melihat siapa mahasiswa bimbingan yang sedang hadir sekarang dan ringkasan harian pada kalender bulanan.
                        </li>
                        <li class="pb-2.5 border-b border-[#C9CFC6]">
                            <span class="font-bold text-[#111827] block">Grafik Jam Kerja &amp; Logbook</span>
                            Membaca grafik garis durasi lab per mahasiswa (minggu ini, bulan ini, 30 hari, atau 3 bulan), ringkasan domain DNS, dan mengirim catatan bimbingan.
                        </li>
                        <li class="pb-2.5 border-b border-[#C9CFC6]">
                            <span class="font-bold text-[#111827] block">Persetujuan Pendaftaran &amp; Izin</span>
                            Menyetujui atau menolak akun Wi-Fi mahasiswa baru dan pengajuan izin tidak hadir tanpa harus membuka laptop.
                        </li>
                        <li>
                            <span class="font-bold text-[#111827] block">Profil &amp; Ganti Password</span>
                            Mengubah password akun dosen secara mandiri dari halaman profil.
                        </li>
                    </ul>
                </section>

                <section class="sheet-inset p-5 text-xs text-[#2A2B22] space-y-1.5">
                    <div class="font-bold text-[#111827]">Cara update versi terbaru</div>
                    <p class="leading-relaxed">Saat ada pembaruan aplikasi, cukup buka kembali halaman <code class="font-mono-data font-semibold text-[#111827]">{{ url('/download') }}</code>, unduh APK terbaru, dan instal menimpa aplikasi lama tanpa perlu mencopot pemasangan.</p>
                </section>
            </div>
        </section>
    </main>

    <footer class="border-t-[1.5px] border-[#2A2B22] bg-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-5 flex flex-wrap items-center justify-between gap-2 text-xs text-[#4B5563]">
            <span class="font-mono-data">&copy; {{ date('Y') }} MonSI | Sistem Monitoring Skripsi Laboratorium</span>
            <a href="{{ route('login') }}" class="font-semibold text-[#5A6A18] hover:underline">Kembali ke halaman masuk</a>
        </div>
    </footer>

    <script>
        function copyServerUrl() {
            const text = document.getElementById('server-url-val').textContent.trim();
            const btn = document.getElementById('copy-server-btn');
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(function () {
                    btn.textContent = 'Tersalin';
                    setTimeout(function () { btn.textContent = 'Salin'; }, 1800);
                });
            }
        }
    </script>
</body>
</html>
