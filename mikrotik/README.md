# Panduan Integrasi MikroTik Hotspot + MonSI

## 1. Daftarkan MikroTik di FreeRADIUS (Console CT `102 radius-db`)
Tambahkan di akhir `/etc/freeradius/3.0/clients.conf` (ganti `IP_MIKROTIK` dengan IP WAN/LAN MikroTik yang menghadap `10.5.6.103`):

```
client mikrotik-lab {
    ipaddr = IP_MIKROTIK
    secret = RahasiaMikrotik123
    shortname = mikrotik-lab
}
```

Restart FreeRADIUS:
```bash
systemctl restart freeradius
```

## 2. Setting di WinBox MikroTik
1. **RADIUS -> Add (+)**:
   - Service: centang `hotspot`
   - Address: `10.5.6.103`
   - Secret: `RahasiaMikrotik123`
   - Authentication Port: `1812`, Accounting Port: `1813`
2. **IP -> Hotspot -> Server Profiles** (buka profil aktif):
   - Tab **Login**: centang `HTTP PAP` dan `HTTP CHAP`
   - Tab **RADIUS**: centang `Use RADIUS`, `Accounting`, isi `Interim Update = 00:05:00`
3. **IP -> Hotspot -> Walled Garden IP List -> Add (+)**:
   - Action: `accept`
   - Dst. Address: `10.5.6.104` (agar Captive Portal Laravel dapat dibuka sebelum login)
   - Tambahkan juga `10.5.6.102` jika nanti memakai domain `skripsi.lab.local`
4. **IP -> DHCP Server -> Networks** (buka network Hotspot):
   - DNS Servers: `10.5.6.102` (AdGuard Home agar log domain mahasiswa tercatat)
5. **Files**:
   - Drag & drop `login.html` dan `alogin.html` dari folder ini ke dalam folder `hotspot/` (atau `flash/hotspot/`) di WinBox untuk menimpa file bawaan.
