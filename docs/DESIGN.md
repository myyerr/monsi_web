# Design System - MonSI (Monitoring Skripsi Lab Teknik Informatika UTM)

> Panduan visual resmi untuk antarmuka **MonSI Web** (Laravel + Tailwind CSS v4) dan **MonSI Dosen Android** (Flutter). Seluruh warna, tipografi, radius, dan permukaan wajib memakai token di bawah agar tampilan Web dan Android konsisten.

## 1. Gaya: Warm Editorial Dashboard (Petak Palette)

Hangat, bersih, membulat lembut, dengan kontras kuat antara kanvas krem parchment dan kartu gelap navy.

- Mode tema: **Light (default)** dan **Dark** (toggle bulan/matahari tersimpan di perangkat)
- Font heading & body: **Plus Jakarta Sans** (`400, 500, 600, 700, 800`)
- Font angka / NIM / waktu: **JetBrains Mono** (`500, 600`, `tabular-nums`)
- Radius kartu utama: **`22px`**
- Radius sub-kartu / input: **`12px` - `14px`**
- Radius tombol, tab, & badge: **`9999px` (pill)**

## 2. Token Warna

### Light Mode (`:root`)

| Token | Hex | Dipakai untuk |
|---|---|---|
| `--bg` | `#F3EFE8` | Latar halaman (parchment hangat) |
| `--card` | `#FFFDF9` | Permukaan kartu utama (ivory) |
| `--card2` | `#F8F4ED` | Permukaan inset, baris lembut, pill netral |
| `--line` | `#E7DFD2` | Border utama kartu & input (1px pasir) |
| `--line2` | `#EFE8DC` | Pembatas baris tabel / list |
| `--ink` | `#1E2A3B` | Teks utama, tombol primer, sidebar gelap |
| `--ink2` | `#3C4757` | Teks sekunder & ikon tool |
| `--muted` | `#7A7468` | Label, subtitle, timestamp |
| `--navy` | `#2B3A55` | Garis grafik, aksen gelap sekunder |
| `--navy-d` | `#1E2A3B` | Sidebar kiri, kartu fokus gelap (hero card) |
| `--saffron` | `#EFB03C` | CTA pada kartu gelap, ikon aktif, avatar, meter bar |
| `--saffron-soft` | `#FBE8BE` | Badge izin/cuti/pending, sel kalender intensitas ringan |
| `--saffron-ink` | `#7A5310` | Teks kontras di atas saffron-soft & tautan hangat |
| `--terra` | `#D2663F` | Status terlambat, absen, peringatan/error, badge notif |
| `--terra-soft` | `#F2CDBD` | Latar alert error & badge distraksi |
| `--sage-soft` | `#E8EFE1` | Badge hadir penuh / produktif / berhasil |
| `--sage-ink` | `#2F4523` | Teks di atas sage-soft |
| `--sky` | `#BCCDDF` | Pendukung kategori izin & grafik |
| `--shelf1` / `--shelf2` | `#F7EBD6` -> `#EFE3CF` | Gradasi kartu ringkasan pasir hangat |

### Dark Mode (`:root[data-theme="dark"]`)

| Token | Hex |
|---|---|
| `--bg` | `#121821` |
| `--card` | `#1A2230` |
| `--card2` | `#202A3A` |
| `--line` / `--line2` | `#2A3445` / `#243042` |
| `--ink` / `--ink2` | `#EFE8DC` / `#C9C3B7` |
| `--muted` | `#9199A7` |
| `--navy` / `--navy-d` | `#8FA6C9` / `#0D131C` |
| `--saffron-soft` / `--saffron-ink` | `#3F341F` / `#F6CF7E` |
| `--terra-soft` | `#5A3427` |
| `--sage-soft` / `--sage-ink` | `#263428` / `#BBD1A6` |

## 3. Komponen Utama

- **Sidebar Desktop (Web):** latar gelap `--navy-d` (`#1E2A3B`), lebar `248px` (bisa diciutkan ke `76px` dengan klik logo Prodi IF UTM). Item aktif berlatar `#F3EFE8` teks `#1E2A3B` dengan ikon `#EFB03C`.
- **Header Melayang:** tanpa bar putih berkotak; tanggal dan tombol bundar (`40px`, latar `--card`, border `--line`) untuk toggle tema, suara, dan avatar saffron melayang langsung di atas `--bg`.
- **Kartu Fokus (`.sheet-focal` / `FocalBox`):** latar `--navy-d`, radius `22px`, cahaya radial lembut saffron di pojok kanan atas, dan bar progres bergaris diagonal saffron.
- **Tombol:** semua tombol utama (`.btn-primary`), sekunder (`.btn-secondary`), dan CTA di kartu gelap (`.btn-light` berlatar `#EFB03C`) berbentuk pill (`9999px`) dengan tinggi minimum `40px` (`44px` di mobile).
- **Logo & Identitas:**
  - Di dalam antarmuka Web & layar Login Android: emblem **Prodi Teknik Informatika UTM** di dalam kotak gading membulat (`#FFFDF9`).
  - Ikon aplikasi Android (launcher): ikon **MonSI**.

## 4. Token CSS Siap Pakai

Lihat implementasi lengkap di [`resources/css/app.css`](../resources/css/app.css) untuk Web dan `lib/theme.dart` di repositori `monsi-dosen-android` untuk Flutter Android.
