# Deploy MonSI ke Server Proxmox CT 103 (`10.5.6.104`)

## 1. Upload Kode ke Server
Dari PowerShell laptop Windows (atau push ke GitHub lalu `git pull` di server):

```powershell
Set-Location 'C:\Users\user\.gemini\antigravity\scratch\app-skripsi'
git init
git add .
git commit -m "Initial MonSI Monitoring Skripsi app"
```

Atau kirim langsung via `tar` + `ssh` ke `10.5.6.104` (tanpa `vendor`, `node_modules`, `.env`):

```powershell
tar --exclude=vendor --exclude=node_modules --exclude=.env --exclude=database/database.sqlite -czf ..\app-skripsi.tar.gz -C 'C:\Users\user\.gemini\antigravity\scratch\app-skripsi' .
scp ..\app-skripsi.tar.gz root@10.5.6.104:/tmp/
```

## 2. Jalankan di Console CT 103 (`10.5.6.104`)

```bash
cd /var/www/app-skripsi
tar -xzf /tmp/app-skripsi.tar.gz -C /var/www/app-skripsi
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader
npm install && npm run build
php artisan migrate --seed
php artisan storage:link
chown -R www-data:www-data /var/www/app-skripsi/storage /var/www/app-skripsi/bootstrap/cache
chmod -R 775 /var/www/app-skripsi/storage /var/www/app-skripsi/bootstrap/cache
php artisan optimize:clear
```

## 3. Tambahkan Konfigurasi AdGuard Home di `.env` Server

Tambahkan di `/var/www/app-skripsi/.env`:

```env
ADGUARD_URL=http://10.5.6.102:8080
ADGUARD_USERNAME=admin_adguard_kamu
ADGUARD_PASSWORD=password_adguard_kamu
MIKROTIK_HOTSPOT_URL=http://10.5.6.1/login
```

## 4. Aktifkan Cron Sinkronisasi Otomatis (Tiap 5 Menit)

Di console CT `103`:

```bash
(crontab -l 2>/dev/null; echo "* * * * * cd /var/www/app-skripsi && php artisan schedule:run >> /dev/null 2>&1") | crontab -
```
