<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0D2B2A">
    <link rel="icon" type="image/png" href="/favicon.png?v=2">
    <link rel="apple-touch-icon" href="/images/monsi-logo.png">
    <title>Unduh Aplikasi Android Dosen | MonSI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col">
    <header class="bg-white/95 border-b border-[#DCE1DC] sticky top-0 z-20">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center">
                <img src="/images/monsi-lockup.png" alt="MonSI" width="132" height="36" style="height:36px;width:auto;" class="block">
            </a>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('landing') }}" class="btn-secondary text-xs sm:text-sm">Beranda</a>
                <a href="{{ route('login') }}" class="btn-primary text-xs sm:text-sm">Masuk Web</a>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-10">
        <section class="sheet-focal p-7 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-7">
                <div class="text-xs font-semibold uppercase tracking-wider text-[#99E2D4]">Khusus Dosen Pembimbing</div>
                <h1 class="text-2xl sm:text-4xl font-extrabold text-white mt-2 leading-tight">
                    Aplikasi Android MonSI Dosen
                </h1>
                <p class="mt-3 text-sm sm:text-base text-[#CFE3DF] leading-relaxed">
                    Pantau kehadiran mahasiswa bimbingan di laboratorium, periksa grafik jam kerja harian, tinjau logbook, dan setujui pendaftaran Wi-Fi langsung dari ponsel Android.
                </p>

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <a href="https://github.com/myyerr/monsi_app/releases/latest/download/monsi-dosen.apk" target="_blank" rel="noopener" class="btn-light px-5 py-3 text-sm font-bold">
                        <svg class="w-4 h-4 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        Unduh APK MonSI Dosen
                    </a>
                    <span class="text-xs text-[#A7C4BE]">Format .apk | Android 8.0 ke atas</span>
                </div>
            </div>

            <div class="lg:col-span-5 rounded-xl bg-white/8 border border-white/15 p-5 space-y-3 text-xs">
                <div class="flex items-center gap-3 pb-3 border-b border-white/12">
                    <img src="/images/monsi-logo.png" alt="Logo MonSI" width="44" height="44" class="rounded-lg bg-white p-1 shrink-0">
                    <div>
                        <div class="font-bold text-white text-sm">MonSI Dosen</div>
                        <div class="text-[#A7C4BE]">Rilis terbaru (GitHub Releases)</div>
                    </div>
                </div>
                <div>
                    <div class="text-[#A7C4BE] mb-1">Alamat Server untuk dimasukkan di aplikasi:</div>
                    <div class="flex items-center gap-2">
                        <code id="server-url-val" class="flex-1 px-3 py-2 rounded-lg bg-[#081C1B] text-[#99E2D4] font-mono-data text-xs border border-white/10 truncate">{{ url('/') }}</code>
                        <button type="button" id="copy-server-btn" onclick="copyServerUrl()" class="px-3 py-2 rounded-lg bg-white/15 hover:bg-white/25 text-white font-semibold text-xs min-h-[36px]">Salin</button>
                    </div>
                </div>
                <p class="text-[11px] text-[#A7C4BE] leading-relaxed">
                    Halaman ini ditujukan khusus untuk dosen pembimbing. Mahasiswa cukup mengakses portal web melalui browser.
                </p>
            </div>
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 sheet p-6 sm:p-7">
                <h2 class="text-lg font-bold text-[#122026]">Langkah Instalasi di Android</h2>
                <p class="text-xs text-[#4B5E63] mt-1">Karena aplikasi didistribusikan langsung untuk internal lab (tidak lewat Play Store), ikuti 4 langkah singkat ini:</p>

                <ol class="mt-5 space-y-4 text-sm">
                    <li class="flex gap-3.5">
                        <span class="w-7 h-7 rounded-lg bg-[#E3F2EF] text-[#0B5E58] font-mono-data font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">1</span>
                        <div>
                            <div class="font-semibold text-[#122026]">Unduh berkas APK</div>
                            <p class="text-xs text-[#4B5E63] mt-0.5 leading-relaxed">Tekan tombol <strong>Unduh APK MonSI Dosen</strong> di atas menggunakan browser ponsel Android.</p>
                        </div>
                    </li>
                    <li class="flex gap-3.5">
                        <span class="w-7 h-7 rounded-lg bg-[#E3F2EF] text-[#0B5E58] font-mono-data font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">2</span>
                        <div>
                            <div class="font-semibold text-[#122026]">Izinkan pemasangan dari browser</div>
                            <p class="text-xs text-[#4B5E63] mt-0.5 leading-relaxed">Buka berkas <code>monsi-dosen.apk</code>. Jika muncul peringatan keamanan, pilih <strong>Setelan</strong> lalu aktifkan <strong>Izinkan dari sumber ini</strong>, kemudian tekan <strong>Instal</strong>.</p>
                        </div>
                    </li>
                    <li class="flex gap-3.5">
                        <span class="w-7 h-7 rounded-lg bg-[#E3F2EF] text-[#0B5E58] font-mono-data font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">3</span>
                        <div>
                            <div class="font-semibold text-[#122026]">Isi Alamat Server dan login akun dosen</div>
                            <p class="text-xs text-[#4B5E63] mt-0.5 leading-relaxed">Masukkan alamat server <code class="font-mono-data text-[#0B5E58]">{{ url('/') }}</code>, lalu login menggunakan email dosen dan password yang diberikan Admin Lab.</p>
                        </div>
                    </li>
                    <li class="flex gap-3.5">
                        <span class="w-7 h-7 rounded-lg bg-[#E3F2EF] text-[#0B5E58] font-mono-data font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">4</span>
                        <div>
                            <div class="font-semibold text-[#122026]">Pastikan terhubung ke jaringan lab</div>
                            <p class="text-xs text-[#4B5E63] mt-0.5 leading-relaxed">Gunakan Wi-Fi kampus saat di laboratorium. Jika ingin mengakses dari luar kampus, aktifkan koneksi VPN/Tailscale lab terlebih dahulu.</p>
                        </div>
                    </li>
                </ol>
            </div>

            <div class="lg:col-span-5 space-y-5">
                <section class="sheet p-6">
                    <h2 class="text-base font-bold text-[#122026] mb-3">Yang Bisa Dilakukan di Aplikasi</h2>
                    <ul class="space-y-2.5 text-xs text-[#4B5E63]">
                        <li class="pb-2.5 border-b border-[#DCE1DC]">
                            <span class="font-semibold text-[#122026] block">Pantauan Live Wi-Fi &amp; Kalender Lab</span>
                            Melihat siapa mahasiswa bimbingan yang sedang hadir sekarang dan ringkasan harian pada kalender bulanan.
                        </li>
                        <li class="pb-2.5 border-b border-[#DCE1DC]">
                            <span class="font-semibold text-[#122026] block">Grafik Jam Kerja &amp; Logbook</span>
                            Membaca grafik garis durasi lab per mahasiswa (minggu ini, bulan ini, 30 hari, atau 3 bulan), ringkasan domain DNS, dan mengirim catatan bimbingan.
                        </li>
                        <li class="pb-2.5 border-b border-[#DCE1DC]">
                            <span class="font-semibold text-[#122026] block">Persetujuan Pendaftaran &amp; Izin</span>
                            Menyetujui atau menolak akun Wi-Fi mahasiswa baru dan pengajuan izin tidak hadir tanpa harus membuka laptop.
                        </li>
                        <li>
                            <span class="font-semibold text-[#122026] block">Profil &amp; Ganti Password</span>
                            Mengubah password akun dosen secara mandiri dari halaman profil.
                        </li>
                    </ul>
                </section>

                <section class="sheet-inset p-5 text-xs text-[#4B5E63] space-y-1.5">
                    <div class="font-semibold text-[#122026]">Cara update versi terbaru</div>
                    <p class="leading-relaxed">Saat ada pembaruan aplikasi, cukup buka kembali halaman <code class="font-mono-data text-[#122026]">{{ url('/download') }}</code>, unduh APK terbaru, dan instal menimpa aplikasi lama tanpa perlu mencopot pemasangan.</p>
                </section>
            </div>
        </section>
    </main>

    <footer class="border-t border-[#DCE1DC] bg-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-5 flex flex-wrap items-center justify-between gap-2 text-xs text-[#4B5E63]">
            <span>&copy; {{ date('Y') }} MonSI | Sistem Monitoring Skripsi Laboratorium</span>
            <a href="{{ route('login') }}" class="font-medium text-[#0F766E] hover:underline">Kembali ke halaman masuk</a>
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
