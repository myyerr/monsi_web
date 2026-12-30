# Deskripsi Sistem MonSI (Monitoring Skripsi Lab)

Dokumen ini menjelaskan arsitektur teknis, stack teknologi, struktur basis data, serta alur kerja lengkap (termasuk flowchart) dari sistem **MonSI (Monitoring Skripsi Lab)**. Sistem ini dirancang untuk memantau kehadiran mahasiswa skripsi di laboratorium secara otomatis melalui jaringan Wi-Fi lab, mencatat aktivitas domain berbasis DNS, mengelola logbook serta progres skripsi, dan mengirim notifikasi real-time ke dosen pembimbing.

---

## 1. Gambaran Umum Sistem

MonSI menggabungkan tiga komponen utama yang saling terintegrasi dalam jaringan lokal kampus:

1. **Infrastruktur Jaringan & Server Lab** (Proxmox VE, MikroTik RB951-2n, FreeRADIUS, AdGuard Home).
2. **Aplikasi Web & REST API** (Laravel 12) untuk peran **Admin Lab**, **Dosen Pembimbing**, **Mahasiswa**, dan **Captive Portal Wi-Fi**.
3. **Aplikasi Mobile Android** (Flutter) khusus **Dosen Pembimbing** lengkap dengan push notification real-time (Firebase Cloud Messaging) dan cetak laporan PDF/CSV.

---

## 2. Stack Teknologi & Framework

### A. Aplikasi Web & Backend API (`monsi_web`)
| Komponen | Teknologi / Versi | Fungsi |
| :--- | :--- | :--- |
| Bahasa Pemrograman | PHP 8.3 (minimum `^8.2`) | Runtime backend server |
| Web Framework | Laravel 12 (`laravel/framework ^12.0`) | Routing, MVC, ORM Eloquent, Scheduler, Mailer |
| Autentikasi API | Laravel Sanctum (`^4.0`) | Bearer token API Android (kedaluwarsa 30 hari) |
| Frontend & Styling | Blade Template, Tailwind CSS v4 (`@tailwindcss/vite`), Vite 6 | Antarmuka web responsif (desktop & mobile) |
| Animasi & Audio UI | GSAP (`^3.15.1`), CSS `@view-transition`, Web Audio API | Transisi halaman, reveal chart/kartu, umpan balik suara |
| Pengujian Otomatis | PHPUnit 11 (`phpunit/phpunit ^11.5`) | Feature & regression test (11 tes, 188 asersi) |
| Email SMTP | Laravel Mail via Gmail SMTP (`smtp.gmail.com:587`) | Pengiriman OTP verifikasi 6 digit & email penolakan |
| Push Notification | OpenSSL RS256 JWT + FCM HTTP v1 (`FcmPushService.php`) | Kirim notifikasi langsung ke HP dosen saat aplikasi tertutup |

### B. Aplikasi Mobile Android (`monsi_app`)
| Komponen | Teknologi / Versi | Fungsi |
| :--- | :--- | :--- |
| Framework Mobile | Flutter (Dart SDK `>=3.3.0 <4.0.0`) | Aplikasi native Android khusus Dosen Pembimbing |
| HTTP & Penyimpanan | `http ^1.2.2`, `shared_preferences ^2.3.2` | Komunikasi REST API Sanctum & simpan sesi login |
| Push & Notifikasi Lokal | `firebase_core ^3.10.0`, `firebase_messaging ^15.2.0`, `flutter_local_notifications ^18.0.1` | Notifikasi real-time background/foreground & auto-refresh |
| Ekspor Laporan | `pdf ^3.11.1`, `printing ^5.13.4`, `share_plus ^10.1.4`, `path_provider ^2.1.5` | Cetak/simpan PDF A4 lanskap & ekspor CSV UTF-8 BOM |
| CI/CD Build APK | GitHub Actions (`flutter analyze` + `flutter build apk --release`) | Build otomatis APK rilis setiap kali push ke `main` |

### C. Infrastruktur Server & Jaringan
| Komponen | Perangkat / Software | Fungsi |
| :--- | :--- | :--- |
| Hypervisor | Proxmox VE (Host `monsi`) | Menjalankan seluruh layanan server dalam LXC Container |
| Basis Data | PostgreSQL (`db_monitoring_skripsi`) | Satu database terpusat untuk FreeRADIUS dan Laravel |
| AAA / Autentikasi Wi-Fi | FreeRADIUS (modul `rlm_sql` PostgreSQL) | Validasi login NIM/password & pencatatan sesi (`radacct`) |
| DNS & Query Logging | AdGuard Home | Resolver DNS Wi-Fi lab & sumber log query domain via HTTP API |
| Reverse Proxy | Nginx Proxy Manager (NPM) / Nginx | Routing HTTP/HTTPS layanan internal |
| Router & Hotspot | MikroTik RB951-2n (RouterOS 6.49.20) | SSID `Monsi Wi-Fi`, Captive Portal, NAT, Force DNS port 53 |
| Remote Admin VPN | Tailscale (`100.102.91.82`) | Akses manajemen aman ke Proxmox & server dari luar kampus |

---

## 3. Topologi Jaringan & Alamat IP

| Perangkat / Container | Hostname | IP Lokal / Subnet | Peran Utama |
| :--- | :--- | :--- | :--- |
| Host Proxmox VE | `monsi` | `10.5.6.101` (Tailscale `100.102.91.82`) | Hypervisor LXC & manajemen server |
| LXC CT `101` | AdGuard & NPM | `10.5.6.102` | DNS Server port 53 & API querylog AdGuard Home |
| LXC CT `102` | `radius-db` | `10.5.6.103` | PostgreSQL port 5432 & FreeRADIUS port 1812/1813 |
| LXC CT `103` | `app-skripsi` | `10.5.6.104` | Web Laravel, Captive Portal `/portal`, REST API `/api/*` |
| MikroTik RB951-2n | `MikroTik-MonSI` | WAN `10.5.6.106` / WLAN `192.168.50.1/24` | Hotspot Wi-Fi lab (`192.168.50.10-250`), Admin LAN `192.168.88.1/24` |

### Diagram Topologi Jaringan

```mermaid
flowchart LR
    MHS["Laptop / HP Mahasiswa (192.168.50.x)"] -->|"Wi-Fi Monsi (Open + Captive Portal)"| MT["MikroTik RB951-2n (WLAN 192.168.50.1 / WAN 10.5.6.106)"]
    MT -->|"RADIUS Auth 1812 & Acct 1813"| CT102["CT 102: FreeRADIUS & PostgreSQL (10.5.6.103)"]
    MT -->|"Force UDP/TCP Port 53 (Direct IP, No NAT)"| CT101["CT 101: AdGuard Home & NPM (10.5.6.102)"]
    MT -->|"Walled Garden HTTP & Internet NAT"| CT103["CT 103: Laravel Web & API (10.5.6.104)"]
    CT103 -->|"Eloquent & Query radacct/radcheck"| CT102
    CT103 -->|"HTTP API /control/querylog"| CT101
    CT103 -->|"SMTP Gmail 587"| MAIL["Email Kampus Mahasiswa (@student.trunojoyo.ac.id)"]
    CT103 -->|"FCM HTTP v1 Push"| FCM["Firebase Cloud Messaging"]
    FCM -->|"Push Real-Time"| APK["Aplikasi Android Dosen"]
    APK -->|"REST API Sanctum"| CT103
    DOSEN["Browser Dosen / Admin"] -->|"Web Dashboard"| CT103
    MT -->|"Gateway 10.5.6.1"| INET["Jaringan Kampus & Internet"]
```

---

## 4. Basis Data & Struktur Tabel

Sistem menggunakan **PostgreSQL** (`db_monitoring_skripsi` di CT `102`, port `5432`) yang dipakai bersama oleh **FreeRADIUS** dan **Laravel** sehingga tidak diperlukan sinkronisasi terpisah antar database.

### A. Tabel FreeRADIUS (AAA & Akuntansi Wi-Fi)
| Tabel | Fungsi |
| :--- | :--- |
| `radcheck` | Menyimpan kredensial Wi-Fi mahasiswa (`username` = NIM, `attribute` = `Cleartext-Password`). Dihapus otomatis jika akun nonaktif/cuti/lulus. |
| `radreply` | Menyimpan parameter balasan RADIUS ke MikroTik (seperti `Idle-Timeout`). |
| `radacct` | Mencatat setiap sesi Wi-Fi dari MikroTik: `username` (NIM), `framedipaddress` (IP `192.168.50.x`), `callingstationid` (MAC), `acctstarttime`, `acctstoptime`, trafik upload/download. |

### B. Tabel Aplikasi MonSI (Laravel)
| Kelompok | Tabel | Fungsi |
| :--- | :--- | :--- |
| Pengguna & Relasi | `users`, `supervisors`, `students`, `student_supervisors`, `personal_access_tokens` | Akun role `admin`/`dosen`/`mahasiswa`, data NIM/prodi/angkatan, status persetujuan (`pending`, `awaiting_verification`, `approved`, `rejected`), status akademik (`aktif`, `cuti`, `lulus`), progres 8 tahap, relasi dosen pembimbing, token Sanctum, `fcm_token`. |
| Kehadiran & Aturan | `lab_rules`, `holidays`, `daily_attendances`, `student_leaves`, `supervisor_notes` | Target jam lab harian, hari libur, rekap kehadiran harian gabungan (jam masuk, keluar, total menit, skor fokus, logbook, link bukti), pengajuan izin/sakit (dengan lampiran privat), catatan bimbingan dosen. |
| DNS Analytics | `domain_categories`, `dns_activity_logs` | Daftar aturan domain (`productive`, `neutral`, `distraction`) dan rekap aktivitas domain per mahasiswa per hari (`framed_ip`, `domain`, `hit_count`, `first_seen_at`, `last_seen_at`). |
| Gamifikasi & Notifikasi | `badges`, `student_badges`, `lab_milestones`, `milestone_cheers`, `app_notifications` | 6 kategori badge x 4 level bertahap (24 level), feed pencapaian mahasiswa lab, fitur apresiasi (cheer), dan notifikasi aplikasi. |

### Diagram Relasi Inti (ERD Ringkas)

```mermaid
erDiagram
    USERS ||--o| STUDENTS : "has one"
    USERS ||--o| SUPERVISORS : "has one"
    STUDENTS }o--o{ SUPERVISORS : "student_supervisors"
    STUDENTS ||--o{ DAILY_ATTENDANCES : "records"
    STUDENTS ||--o{ DNS_ACTIVITY_LOGS : "logs"
    STUDENTS ||--o{ STUDENT_LEAVES : "submits"
    STUDENTS ||--o{ STUDENT_BADGES : "earns"
    DAILY_ATTENDANCES ||--o{ SUPERVISOR_NOTES : "receives"
    BADGES ||--o{ STUDENT_BADGES : "awarded"
    STUDENTS ||--o{ RADACCT : "matches by nim"
    STUDENTS ||--o{ RADCHECK : "syncs by nim"
```

---

## 5. Alur Kerja Sistem & Flowchart

### 5.1 Alur Pendaftaran Mahasiswa, Verifikasi Email Kampus (OTP), & Aktivasi Wi-Fi

Mahasiswa baru mendaftar dengan email kampus resmi (`<nim>@student.trunojoyo.ac.id`). Password disimpan terenkripsi sementara di `pending_wifi_secret` dan akses Wi-Fi baru dibuat di FreeRADIUS setelah disetujui dosen/admin serta diverifikasi kode OTP 6 digit.

```mermaid
flowchart TD
    A["Mahasiswa buka halaman Daftar (/register)"] --> B["Input NIM: Email kampus & Angkatan terisi otomatis"]
    B --> C{"Validasi format NIM & email nim@student.trunojoyo.ac.id"}
    C -->|"Tidak sesuai"| B
    C -->|"Valid"| D["Simpan status pending & enkripsi pending_wifi_secret"]
    D --> E["Kirim notifikasi Web + Push FCM ke Dosen Pembimbing"]
    E --> F{"Keputusan Dosen / Admin"}
    F -->|"Tolak + alasan wajib"| G["Status jadi rejected, kirim email alasan penolakan tanpa OTP"]
    G --> H["Mahasiswa bisa daftar ulang setelah perbaikan"]
    F -->|"Setujui"| I["Generate OTP 6 digit (hash di DB, berlaku 24 jam) & status awaiting_verification"]
    I --> J["Kirim OTP via Gmail SMTP ke email kampus mahasiswa"]
    J --> K["Mahasiswa masukkan NIM + OTP di /verify-email"]
    K --> L{"OTP valid & belum kedaluwarsa?"}
    L -->|"Salah / habis"| K
    L -->|"Benar"| M["Status jadi approved, wifi_active=true, hapus pending_wifi_secret"]
    M --> N["Sinkronkan Cleartext-Password & Idle-Timeout ke tabel radcheck/radreply"]
    N --> O["Kirim Push FCM ke Dosen (Akun Aktif) & arahkan mahasiswa ke /portal?nim=..."]
```

---

### 5.2 Alur Login Wi-Fi Lab (Captive Portal MikroTik -> Laravel -> FreeRADIUS)

Saat mahasiswa menyambung ke `Monsi Wi-Fi`, MikroTik mencegat koneksi HTTP sebelum login dan mengalihkannya ke Captive Portal Laravel. Konteks Hotspot (`mac`, `link-login-only`, `link-orig`) disimpan di session agar tidak hilang saat mahasiswa mendaftar baru dulu sebelum login.

```mermaid
sequenceDiagram
    participant M as Perangkat Mahasiswa (192.168.50.x)
    participant MT as MikroTik Hotspot (192.168.50.1)
    participant L as Laravel Portal (10.5.6.104)
    participant R as FreeRADIUS & PostgreSQL (10.5.6.103)

    M->>MT: Sambung ke Wi-Fi Monsi (dapat IP DHCP 192.168.50.x, DNS 10.5.6.102)
    M->>MT: Akses HTTP / Captive Portal Probe
    MT-->>M: Redirect ke http://10.5.6.104/portal?mac=...&link-login-only=http://192.168.50.1/login
    M->>L: Buka halaman /portal (simpan konteks hotspot ke session)
    M->>L: Submit NIM, Password, & Target Harian (opsional)
    L->>R: Cek status user (aktif, approved, wifi_active) & sinkronkan radcheck
    L->>R: Simpan daily_goal ke daily_attendances
    L-->>M: Render form auto-submit (mikrotik_handoff) ke http://192.168.50.1/login
    M->>MT: POST username (NIM) & password ke MikroTik
    MT->>R: RADIUS Access-Request (UDP 1812, shared secret)
    R-->>MT: RADIUS Access-Accept + Idle-Timeout
    MT->>R: RADIUS Accounting-Start (UDP 1813 -> insert baris baru di radacct)
    MT-->>M: Internet dibuka & redirect ke Dashboard Mahasiswa (/mahasiswa)
    Note over MT,R: Setiap 5 menit MikroTik kirim Interim-Update ke radacct. Jika Wi-Fi putus > keepalive-timeout (1 menit), MikroTik kirim Accounting-Stop.
```

---

### 5.3 Alur DNS Analytics (Perangkat -> MikroTik -> AdGuard Home -> Skor Fokus)

Ini adalah alur inti pelacakan domain tanpa harus memasang aplikasi/agen apa pun di laptop mahasiswa:

1. **DHCP & Force DNS di MikroTik:**
   - DHCP server MikroTik memberi DNS `10.5.6.102` (AdGuard Home).
   - Aturan NAT `pre-hotspot` memaksa semua trafik DNS port 53 (UDP & TCP) dari klien terautentikasi tetap masuk ke `10.5.6.102:53`.
   - Aturan NAT `srcnat` mengecualikan trafik `192.168.50.0/24 -> 10.5.6.102` dari masquerade (`action=accept`), sehingga **AdGuard Home melihat IP asli perangkat mahasiswa (`192.168.50.x`)**, bukan IP WAN router (`10.5.6.106`).
   - Aturan firewall memblokir port TCP `853` (DNS-over-TLS / Private DNS) agar tidak melewati AdGuard.
2. **Korelasi IP -> NIM & Penyaringan Noise di Laravel (`AdGuardSyncService.php`):**
   - Dipicu otomatis oleh **Cron setiap 1 menit** (`php artisan schedule:run` -> `monitoring:sync`) DAN **Auto-Sync on-demand** (`MonitoringAutoSyncService`, throttle 20 detik) setiap kali Web atau Android melakukan refresh.
   - Laravel menarik hingga 1.000 query terbaru dari `http://10.5.6.102:8080/control/querylog` lalu memprosesnya dari terlama ke terbaru (`array_reverse`).
   - Domain noise latar belakang (telemetri OS/browser, probe DoH, beacon Google `gvt*`, SDK mobile, CDN gambar/video, tracker iklan/cookie) disaring oleh `isNoiseDomain()`, sedangkan `www.` dan `m.` dinormalisasi agar tidak duplikat.
   - Timestamp dipotong ke presisi detik (`startOfSecond()`) dalam WIB (`Asia/Jakarta`) untuk mencegah penghitungan ganda.
   - IP klien (`192.168.50.x`) + timestamp dicocokkan dengan tabel `radacct` (`framedipaddress` dan rentang `acctstarttime` s.d. `acctstoptime`) untuk mengetahui **NIM mahasiswa pemilik IP tersebut pada detik itu**.
   - Domain diklasifikasikan berdasarkan `domain_categories` (`productive`, `neutral`, `distraction`), disimpan ke `dns_activity_logs`, lalu `recalculateFocusScore()` memperbarui `daily_attendances.focus_score`.

```mermaid
flowchart TD
    A["Mahasiswa buka situs (mis. github.com, docs.google.com, tiktok.com)"] --> B["Query DNS UDP/TCP Port 53 menuju 10.5.6.102"]
    B --> C["MikroTik: Force Port 53 ke 10.5.6.102 + Direct IP tanpa Masquerade + Blokir DoT 853"]
    C --> D["AdGuard Home (10.5.6.102) me-resolve domain & mencatat client IP 192.168.50.x + timestamp"]
    D --> E["Trigger Sync: Cron tiap 1 menit ATAU Auto-Sync 20 detik saat Web/Android refresh"]
    E --> F["AdGuardSyncService tarik /control/querylog (limit 1000, urut lama ke baru)"]
    F --> G{"Domain termasuk noise / CDN / telemetri?"}
    G -->|"Ya (dan tidak terdaftar eksplisit di domain_categories)"| H["Abaikan & bersihkan log noise lama"]
    G -->|"Tidak"| I["Normalisasi www./m. & potong mikrodetik ke WIB (Asia/Jakarta)"]
    I --> J["Cocokkan client IP + waktu dengan sesi aktif/riwayat di tabel radacct"]
    J --> K{"Ketemu NIM mahasiswa?"}
    K -->|"Tidak"| L["Lewati entri"]
    K -->|"Ya"| M["Klasifikasi domain via domain_categories (productive / neutral / distraction)"]
    M --> N["Upsert dns_activity_logs (hit_count, first_seen_at, last_seen_at)"]
    N --> O["Hitung ulang Skor Fokus terbobot & simpan ke daily_attendances"]
    O --> P["Tampil di Web & Android: Tabel scrollable terbaru + filter Utama / Semua + Kalender Harian"]
```

---

### 5.4 Alur Kehadiran Harian, Notifikasi Dosen, & Laporan Cetak

```mermaid
flowchart TD
    A["Sesi Wi-Fi di tabel radacct"] --> B["RadiusSyncService gabungkan seluruh sesi 1 hari per NIM"]
    B --> C["Hitung total menit, jam masuk pertama, jam keluar terakhir, & status (hadir_penuh / kurang_jam / izin / tidak_hadir)"]
    C --> D["Evaluasi Badge Bertahap (AchievementService) & Alert Absen Berturut-turut"]
    D --> E["Dashboard Web & API Android (gabung live session hari ini agar 100% sinkron)"]
    E --> F["Kalender Lab Interaktif (klik tanggal -> klik mahasiswa -> lihat domain hari itu)"]
    E --> G["Laporan Web & Android (Cetak PDF A4 / Ekspor CSV UTF-8 BOM)"]

    H["Mahasiswa daftar baru / ajukan izin (wajib bukti foto/PDF) / verifikasi OTP"] --> I["Simpan ke DB + AppNotification"]
    I --> J["FcmPushService kirim Push Notification HTTP v1 ke HP Dosen"]
    J --> K["APK Android tampilkan notif real-time & auto-refresh data antrean"]
```

---

## 6. Rumus & Logika Penilaian Utama

1. **Penggabungan Sesi Kehadiran Harian:**
   - Jika mahasiswa memutus dan menyambung Wi-Fi beberapa kali dalam satu hari yang sama, `RadiusSyncService` tetap menyimpannya sebagai **1 baris kehadiran harian** di `daily_attendances` dengan total durasi merupakan akumulasi seluruh sesi hari itu.
   - Status menjadi `hadir_penuh` apabila `total_presence_minutes >= min_presence_minutes` (default 360 menit / 6 jam).
2. **Rumus Skor Fokus Terbobot (`AdGuardSyncService::recalculateFocusScore`):**
   - Bobot kategori: `productive = 1.0`, `neutral = 0.5`, `distraction = 1.5`.
   - Formula:
     $$\text{WeightedTotal} = (P \times 1.0) + (N \times 0.5) + (D \times 1.5)$$
     $$\text{FocusScore} = \text{round}\left(\frac{P + (N \times 0.5)}{\text{WeightedTotal}} \times 100\right)$$
   - Jika belum ada kehadiran/aktivitas pada hari tersebut, tampilan dashboard menunjukkan `-` (bukan 100% palsu).
3. **Progres Skripsi Berbobot (8 Tahap):**
   - Setiap tahap skripsi memiliki bobot persentase (`proposal` 10%, `sempro` 5%, `literatur` 10%, `perancangan` 15%, `implementasi` 30%, `pembahasan` 15%, `semhas` 5%, `sidang` 10%).
   - Sistem membandingkan progres aktual terhadap target jadwal berdasarkan `lab_start_date` dan `target_finish_date` untuk menandai status **Sesuai jadwal** atau **Terlambat**.

---

## 7. Ringkasan Keamanan Sistem

- **Registrasi & Email Resmi:** Validasi ketat format `<nim>@student.trunojoyo.ac.id`, kode OTP 6 digit di-hash di database (kedaluwarsa 24 jam, rate limit 5 percobaan), dan password Wi-Fi sementara dienkripsi (`Crypt::encryptString`) lalu dihapus begitu aktif.
- **Captive Portal Allowlist:** Form handoff `/portal/login` hanya mengizinkan penerusan kredensial ke URL MikroTik resmi (`MIKROTIK_HOTSPOT_URL=http://192.168.50.1/login`) untuk mencegah pencurian kredensial (phishing redirect).
- **Isolasi Jaringan Lab:** Firewall MikroTik memblokir akses dari subnet Wi-Fi mahasiswa (`192.168.50.0/24`) menuju Proxmox (`10.5.6.101:8006/22`) dan PostgreSQL/RADIUS (`10.5.6.103`), serta membatasi SSH/WinBox MikroTik hanya dari subnet server (`10.5.6.0/24`) dan port LAN admin (`192.168.88.0/24`).
- **Kontrol Akses & File Privat:** Middleware peran (`admin`/`dosen`/`mahasiswa`) memverifikasi flag `is_active`, token API Sanctum kedaluwarsa otomatis 30 hari, lampiran surat/foto izin disimpan di storage privat (`storage/app/private/leaves`) dan hanya bisa diunduh oleh pemilik, pembimbing terkait, atau admin, serta seluruh ekspor CSV disanitasi terhadap CSV formula injection.
