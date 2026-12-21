# Tutorial Lengkap Setup Server Proxmox VE (Persiapan USB Rufus hingga Pembuatan LXC Container)

Panduan ini mendokumentasikan langkah demi langkah instalasi server **Proxmox VE** pada PC lab (**HP 280 G4 MT, Intel i7-8700T, RAM 16 GB, Storage 1 TB**) mulai dari pembuatan bootable USB menggunakan **Rufus**, pengaturan BIOS, instalasi Proxmox VE, konfigurasi repository gratis, hingga pembuatan **LXC Container (CT)**.

---

## Daftar Isi
1. [Persiapan Bahan & Pembuatan USB Bootable (Rufus)](#1-persiapan-bahan--pembuatan-usb-bootable-rufus)
2. [Pengaturan Wajib di BIOS/UEFI](#2-pengaturan-wajib-di-biosuefi)
3. [Instalasi Proxmox VE](#3-instalasi-proxmox-ve)
4. [Login Web UI & Pengaturan Repository Gratis](#4-login-web-ui--pengaturan-repository-gratis)
5. [Download Template OS (CT Templates)](#5-download-template-os-ct-templates)
6. [Membuat LXC Container (Create CT)](#6-membuat-lxc-container-create-ct)
7. [Alokasi Container & IP Server Lab](#7-alokasi-container--ip-server-lab)
8. [Auto-Start & Prosedur Aman Memindahkan PC Server](#8-auto-start--prosedur-aman-memindahkan-pc-server)

---

## 1. Persiapan Bahan & Pembuatan USB Bootable (Rufus)

### Bahan yang Diperlukan
- **ISO Resmi Proxmox VE**: Unduh dari [proxmox.com/en/downloads](https://www.proxmox.com/en/downloads).
- **Rufus**: Unduh versi terbaru dari [rufus.ie](https://rufus.ie/).
- **USB Flashdisk**: Minimal kapasitas 4 GB (seluruh isi flashdisk akan diformat).
- **Kabel LAN**: Terhubung dari router/switch jaringan kampus ke port Ethernet PC server.

### Langkah Membuat Bootable USB dengan Rufus
1. Colokkan flashdisk ke laptop Windows, lalu buka **Rufus**.
2. Pada **Device**, pilih USB flashdisk yang akan digunakan.
3. Pada **Boot selection**, klik **SELECT** lalu pilih file `.iso` Proxmox VE yang sudah diunduh.
4. Biarkan pengaturan partisi default, lalu klik **START**.
5. **PENTING:** Saat muncul jendela pilihan mode penulisan (*ISOHybrid image detected*), **wajib pilih `Write in DD Image mode`**, lalu klik **OK**. *(Mode ISO biasa sering menyebabkan installer Proxmox macet saat membaca media USB).*
6. Tunggu status bar berwarna hijau penuh bertuliskan **READY**, lalu cabut flashdisk dengan aman.

![Tampilan Antarmuka Rufus](https://rufus.ie/pics/screenshot1_en.png)

---

## 2. Pengaturan Wajib di BIOS/UEFI

Sebelum melakukan instalasi pada PC server (contoh **HP 280 G4 MT**):
1. Nyalakan PC dan tekan tombol **`F10`** berulang kali untuk masuk ke menu BIOS.
2. **Cek Kapasitas RAM**: Pastikan total RAM (misal 16384 MB / 16 GB) terbaca normal di halaman utama BIOS.
3. **Aktifkan Virtualisasi**: Masuk ke tab **Security → System Security** (atau **Advanced → System Options**), ubah **Virtualization Technology (VTx)** dan **VTd** menjadi **Enabled**.
4. **Aktifkan Auto Power-On**: Masuk ke tab **Advanced → Power Management Options** (atau tab **Power**), ubah **After Power Loss** menjadi **`On` / `Power On`** agar server otomatis menyala kembali setelah listrik padam.
5. **Nonaktifkan Secure Boot**: Pastikan **Secure Boot = Disabled** agar bootloader Proxmox berjalan lancar.
6. Tekan **`F10`** lalu pilih **Yes** untuk menyimpan pengaturan dan keluar dari BIOS.

---

## 3. Instalasi Proxmox VE

### 3.1 Boot dari Flashdisk & Menu Instalasi
1. Colokkan flashdisk ke port **USB 2.0 (warna hitam di belakang PC)** untuk kompatibilitas terbaik.
2. Nyalakan PC, tekan **`F9`** (Boot Menu HP) atau tombol Boot Menu motherboard, lalu pilih USB flashdisk.
3. Pada menu biru Proxmox, pilih **`Install Proxmox VE (Graphical)`** (atau **`Install Proxmox VE (Terminal UI)`** jika layar grafis tidak cocok dengan monitor).

![Menu Boot GRUB Proxmox VE](https://raw.githubusercontent.com/proxmox/pve-docs/master/images/screenshot/pve-grub-menu.png)

> **Troubleshooting jika layar macet pada `modprobe: FATAL: Module shpchp not found`:**
> Pesan `shpchp` bukan penyebab macet, melainkan konflik mode grafis/VGA. Solusinya:
> 1. Pada menu biru GRUB di atas, sorot `Install Proxmox VE (Terminal UI)` lalu tekan tombol **`e`** di keyboard.
> 2. Cari baris yang diawali kata `linux`, tambahkan kata **`nomodeset`** di ujung paling belakang baris tersebut.
> 3. Tekan **`Ctrl + X`** atau **`F10`** untuk melanjutkan boot ke installer.

![Tampilan Installer Terminal UI Proxmox VE](https://raw.githubusercontent.com/proxmox/pve-docs/master/images/screenshot/pve-tui-installer.png)

### 3.2 Pilih Target Harddisk (`ext4`)
1. Setujui lisensi (**I agree**).
2. Pilih disk utama (misal `/dev/sda` 1 TB).
3. Klik **Options** jika ingin memeriksa filesystem: untuk 1 disk dan RAM 8–16 GB, **tetap gunakan `ext4` (LVM-Thin)** dan hindari ZFS agar hemat RAM. Klik **Next**.

![Pemilihan Target Harddisk Proxmox VE](https://raw.githubusercontent.com/proxmox/pve-docs/master/images/screenshot/pve-select-target-disk.png)

### 3.3 Lokasi, Zona Waktu, & Keyboard
Isi sesuai lokasi server:
- **Country**: `Indonesia`
- **Time zone**: `Asia/Jakarta` *(atau sesuaikan WITA/WIT)*
- **Keyboard layout**: `U.S. English`

![Pengaturan Lokasi dan Zona Waktu Proxmox VE](https://raw.githubusercontent.com/proxmox/pve-docs/master/images/screenshot/pve-select-location.png)

### 3.4 Password Root & Email Administrator
Buat password `root` yang kuat dan **catat di tempat aman**. Email boleh diisi email lokal/admin (tidak memerlukan verifikasi online).

![Pengaturan Password dan Email Proxmox VE](https://raw.githubusercontent.com/proxmox/pve-docs/master/images/screenshot/pve-set-password.png)

### 3.5 Konfigurasi Jaringan (IP Static)
Pastikan kabel LAN sudah terpasang ke router/switch kampus agar informasi subnet terbaca otomatis:
- **Management Interface**: pilih port LAN aktif (misal `nic0` / `eno1`).
- **Hostname (FQDN)**: format domain, contoh `monsi.ac.id` atau `pve.lab.local`.
- **IP Address (CIDR)**: IP statis server dalam subnet jaringan, contoh `10.5.6.101/24`.
- **Gateway**: IP router jaringan, contoh `10.5.6.1`.
- **DNS Server**: `8.8.8.8` *(atau IP DNS lokal)*.

![Konfigurasi Jaringan Proxmox VE](https://raw.githubusercontent.com/proxmox/pve-docs/master/images/screenshot/pve-setup-network.png)

### 3.6 Ringkasan & Eksekusi Instalasi
Periksa kembali seluruh pengaturan, centang **`Automatically reboot after successful installation`**, lalu klik **Install**.

![Ringkasan Instalasi Proxmox VE 9.3-1 Server monsi](docs/images/monsi-install-summary.jpg)

Tunggu progress bar instalasi selesai hingga 100%.

![Proses Instalasi Proxmox VE](https://raw.githubusercontent.com/proxmox/pve-docs/master/images/screenshot/pve-installation.png)

> **PENTING:** Begitu instalasi selesai dan layar mulai gelap untuk restart, **segera cabut USB flashdisk** agar PC booting langsung ke Proxmox dari harddisk (tidak kembali ke menu installer).

---

## 4. Login Web UI & Pengaturan Repository Gratis

### 4.1 Akses Dashboard Proxmox dari Browser Laptop
1. Pastikan laptop terhubung pada jaringan yang dapat menjangkau subnet server (`10.5.6.x`).
2. Buka browser dan akses **`https://10.5.6.101:8006`** *(jika muncul peringatan SSL/Not Secure, klik **Advanced → Proceed**)*.
3. Login dengan:
   - **User name**: `root`
   - **Password**: password yang dibuat saat instalasi
   - **Realm**: `Linux PAM standard authentication`

![Halaman Login Web UI Proxmox VE](https://raw.githubusercontent.com/proxmox/pve-docs/master/images/screenshot/gui-login-window.png)

Setelah masuk, halaman **Summary** node menampilkan status CPU, RAM, penyimpanan, dan uptime server.

![Dashboard Summary Node monsi Proxmox VE 9.3-1](docs/images/monsi-summary.png)

### 4.2 Aktifkan Repository No-Subscription (Gratis)
Secara bawaan Proxmox mengaktifkan repository berbayar (*Enterprise*). Ubah ke repository gratis agar `apt update` tidak error:
1. Klik nama node (contoh `monsi`) di panel kiri, lalu buka **Updates → Repositories**.
2. Pilih baris repository bertuliskan **`enterprise`** (`pve-enterprise`, `ceph-...`), lalu klik **Disable**.
3. Klik tombol **Add**, pilih **`No-Subscription`**, lalu klik **Add**.
4. Pindah ke menu **Updates** → klik **Refresh** (tunggu `TASK OK`) → klik **Upgrade** jika ingin memasang patch terbaru.

![Pengaturan Repositories Server monsi (No-Subscription Aktif)](docs/images/monsi-repositories.png)

---

## 5. Download Template OS (CT Templates)

Untuk membuat container ringan (LXC), unduh terlebih dahulu template sistem operasi (misal Ubuntu 24.04):
1. Di panel kiri, klik panah `>` di sebelah node `monsi`, lalu klik storage **`local (monsi)`** *(bukan `local-lvm`)*.
2. Klik menu **CT Templates** → klik tombol **Templates**.
3. Cari **`ubuntu-24.04-standard`**, pilih, lalu klik **Download** dan tunggu hingga muncul `TASK OK`.

![Daftar CT Templates pada Storage local (monsi)](docs/images/monsi-ct-templates.png)

*Alternatif cepat lewat Shell Proxmox:*
```bash
pveam update
pveam available --section system | grep ubuntu-24.04
pveam download local <nama-file-template-yang-muncul>
```

---

## 6. Membuat LXC Container (Create CT)

Klik tombol biru **`Create CT`** di pojok kanan atas Web UI Proxmox, lalu lengkapi 8 tab berikut:

### Tab 1 — General
Isi **CT ID** (contoh `101`), **Hostname** (contoh `proxy-dns`), pastikan **Unprivileged container** dan **Nesting** tercentang, lalu buat **Password** root container.

![Create CT pada Node monsi - Tab General](docs/images/monsi-create-ct-general.png)

### Tab 2 — Template
Pilih storage **`local`** dan template **`ubuntu-24.04-standard`** yang sudah diunduh.

![Create CT pada Node monsi - Tab Template](docs/images/monsi-create-ct-template.png)

### Tab 3 — Disks
Pilih storage **`local-lvm`** dan tentukan kapasitas disk (contoh `15`–`30` GiB sesuai kebutuhan layanan).

![Create CT pada Node monsi - Tab Disks](docs/images/monsi-create-ct-disks.png)

### Tab 4 — CPU
Atur jumlah **Cores** (contoh `2` core untuk server aplikasi/database).

![Create CT pada Node monsi - Tab CPU](docs/images/monsi-create-ct-cpu.png)

### Tab 5 — Memory
Atur kapasitas **Memory (MiB)** dan **Swap (MiB)** (contoh `2048` MiB RAM dan `1024` MiB Swap).

![Create CT pada Node monsi - Tab Memory](docs/images/monsi-create-ct-memory.png)

### Tab 6 — Network
Pilih bridge **`vmbr0`**, ubah IPv4 menjadi **Static**, lalu isi **IPv4/CIDR** (contoh `10.5.6.102/24`) dan **Gateway** (`10.5.6.1`).

![Create CT pada Node monsi - Tab Network](docs/images/monsi-create-ct-network.png)

### Tab 7 — DNS
Biarkan kosong agar container otomatis mewarisi pengaturan DNS dari host Proxmox (`8.8.8.8`).

![Create CT pada Node monsi - Tab DNS](docs/images/monsi-create-ct-dns.png)

### Tab 8 — Confirm
Periksa ringkasan konfigurasi, centang **`Start after created`**, lalu klik **Finish**. Tunggu hingga muncul `TASK OK` dan ikon container di panel kiri menyala hijau.

![Create CT pada Node monsi - Tab Confirm](docs/images/monsi-create-ct-confirm.png)

---

## 7. Alokasi Container & IP Server Lab

Sebagai referensi, berikut pembagian node dan container yang berjalan pada server **`monsi`**:

| CT ID | Hostname | IP Static | CPU | RAM | Disk | Fungsi Layanan |
| :---: | :--- | :--- | :---: | :---: | :---: | :--- |
| Host | `monsi` | `10.5.6.101/24` | 6C/12T | 16 GB | 1 TB | Proxmox VE Host |
| `101` | `proxy-dns` | `10.5.6.102/24` | 2 Core | 1 GB | 15 GB | Nginx Proxy Manager (`:81`) + AdGuard Home (`:8080`, DNS `:53`) |
| `102` | `radius-db` | `10.5.6.103/24` | 2 Core | 2 GB | 30 GB | PostgreSQL 16 + FreeRADIUS 3 (`1812`/`1813`) |
| `103` | `app-skripsi` | `10.5.6.104/24` | 2 Core | 2 GB | 25 GB | Aplikasi MonSI (Laravel + Captive Portal + API Android) |
| `104` | `profile-si` | `10.5.6.105/24` | 2 Core | 2 GB | 20 GB | Aplikasi Web Profile SI (Laravel + PostgreSQL) |

---

## 8. Auto-Start & Prosedur Aman Memindahkan PC Server

### Aktifkan Auto-Start Container
Agar semua container otomatis menyala setiap kali PC server dihidupkan:
1. Klik masing-masing container (`101`, `102`, `103`, `104`).
2. Buka menu **Options** → klik dua kali **`Start at boot`** → centang **Start at boot** → klik **OK**.
3. *(Opsional)* Atur **Start/Shutdown order**: beri angka `1` untuk `101 (proxy-dns)` & `102 (radius-db)` agar database/DNS menyala lebih dulu sebelum `103 (app-skripsi)`.

![Pengaturan Options Start at Boot pada CT 101 proxy-dns](docs/images/monsi-ct-options.png)

### Cara Aman Shutdown & Pindah Posisi PC
1. Buka Web UI Proxmox (`https://10.5.6.101:8006`), klik node **`monsi`**, lalu klik tombol **Shutdown** di pojok kanan atas *(jangan langsung mencabut kabel listrik agar database PostgreSQL tidak rusak)*.
2. Tunggu hingga lampu indikator PC dan kipas benar-benar berhenti.
3. Cabut kabel power & LAN, pindahkan PC ke posisi baru.
4. Pasang kabel LAN ke **switch/jaringan subnet yang sama (`10.5.6.x`)** lalu nyalakan PC. Seluruh IP static dan konfigurasi jaringan akan tetap sama persis tanpa perlu setting ulang.
