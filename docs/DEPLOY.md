# Panduan Deploy TripSummit ke VPS

Target: VPS Ubuntu 24.04 (minimal 1 vCPU / 2 GB RAM), domain sudah diarahkan (A record) ke IP VPS.
Stack: Nginx + PHP 8.4-FPM + MySQL 8 + Supervisor (antrean) + cron (scheduler & backup) + Let's Encrypt.

Semua file konfigurasi siap pakai ada di folder [`deploy/`](../deploy). Ganti `tripsummit.example.com` dengan domain Anda.

---

## 0. Sebelum mulai (wajib)

1. **Ganti semua kunci yang pernah bocor di riwayat git**: Stripe, PayPal/Midtrans lama, kata sandi email/SMTP, Google OAuth, kata sandi database. Anggap semua yang pernah ter-commit sudah tidak rahasia.
2. Siapkan akun **Duitku** (mode produksi aktif setelah verifikasi), akun **SMTP** untuk email, dan (opsional) Google OAuth.

## 1. Paket server

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y software-properties-common curl unzip git
sudo add-apt-repository -y ppa:ondrej/php
sudo apt install -y nginx mysql-server supervisor \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml php8.4-curl \
  php8.4-zip php8.4-gd php8.4-intl php8.4-bcmath php8.4-exif
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer

# Firewall
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable
```

Atur batas unggah PHP (foto paket bisa beberapa MB) di `/etc/php/8.4/fpm/php.ini`:

```
upload_max_filesize = 10M
post_max_size = 12M
memory_limit = 256M
expose_php = Off
```

## 2. Database

```bash
sudo mysql_secure_installation
sudo mysql
```

```sql
CREATE DATABASE tripsummit CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'tripsummit'@'localhost' IDENTIFIED BY 'GANTI_KATA_SANDI_KUAT';
GRANT ALL PRIVILEGES ON tripsummit.* TO 'tripsummit'@'localhost';
FLUSH PRIVILEGES;
```

**Pindah dari database lokal** (data yang sudah ada): ekspor di komputer lokal lalu impor di server.

```bash
# lokal
mysqldump -u root -p --single-transaction tripsummit > tripsummit.sql
# server (setelah upload file .sql)
mysql -u tripsummit -p tripsummit < tripsummit.sql
```

## 3. Kode aplikasi

```bash
sudo mkdir -p /var/www && cd /var/www
sudo git clone <URL-REPO> tripsummit
sudo chown -R www-data:www-data /var/www/tripsummit
cd /var/www/tripsummit

sudo -u www-data cp .env.production.example .env
sudo -u www-data nano .env            # isi APP_URL, DB_*, MAIL_*, DUITKU_*, dll.
sudo -u www-data composer install --no-dev --optimize-autoloader
sudo -u www-data php artisan key:generate
sudo -u www-data php artisan migrate --force
```

- **Instalasi baru** (database kosong): isi `ADMIN_EMAIL` & `ADMIN_PASSWORD` di `.env`, lalu `sudo -u www-data php artisan db:seed --force`. Ini membuat semua permission, role `super_admin`, admin awal, dan konten dasar.
- **Data lama diimpor**: cukup `migrate`. Seeder juga aman dijalankan untuk melengkapi permission (`php artisan db:seed --class=PermissionSeeder --force`).

Izin folder:

```bash
sudo chown -R www-data:www-data storage bootstrap/cache public/uploads public/trash
sudo chmod -R ug+rwX storage bootstrap/cache public/uploads public/trash
chmod +x deploy/*.sh
```

Optimasi gambar yang sudah ada (sekali saja, boleh cek dulu dengan `--dry-run`):

```bash
sudo -u www-data php artisan images:optimize --dry-run
sudo -u www-data php artisan images:optimize
```

Cache produksi:

```bash
sudo -u www-data php artisan config:cache && sudo -u www-data php artisan route:cache && sudo -u www-data php artisan view:cache
```

## 4. Nginx + HTTPS

```bash
sudo cp deploy/nginx-tripsummit.conf /etc/nginx/sites-available/tripsummit
sudo nano /etc/nginx/sites-available/tripsummit      # ganti server_name
sudo ln -s /etc/nginx/sites-available/tripsummit /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx

sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d tripsummit.example.com -d www.tripsummit.example.com
```

Certbot memperpanjang sertifikat otomatis. Bila memakai Cloudflare (proxy oranye), set SSL mode **Full (strict)** dan isi `TRUSTED_PROXIES=*` di `.env`.

## 5. Antrean (email, e-ticket, notifikasi) — wajib

Email booking, e-ticket, dan notifikasi admin dikirim lewat antrean. Tanpa worker, email tidak akan terkirim.

```bash
sudo cp deploy/supervisor-tripsummit-worker.conf /etc/supervisor/conf.d/tripsummit-worker.conf
sudo supervisorctl reread && sudo supervisorctl update
sudo supervisorctl status          # harus RUNNING
```

## 6. Scheduler & backup — wajib

Lihat [`deploy/crontab.txt`](../deploy/crontab.txt):

```bash
sudo crontab -u www-data -e     # baris schedule:run
sudo crontab -e                  # baris backup.sh (root)
```

Scheduler menjalankan: kedaluwarsa booking yang tidak dibayar (tiap 5 menit), pengingat H-3 keberangkatan dan pengingat pelunasan DP (setiap hari 08:00).

Backup (`deploy/backup.sh`) menyimpan dump database + arsip `public/uploads` di `/var/backups/tripsummit` selama 14 hari. **Simpan salinan di luar server**: pasang `rclone` lalu set `RCLONE_REMOTE`, contoh di crontab root:

```
30 2 * * * RCLONE_REMOTE="gdrive:tripsummit-backup" /var/www/tripsummit/deploy/backup.sh >> /var/log/tripsummit-backup.log 2>&1
```

Uji pemulihan sesekali:

```bash
gunzip < /var/backups/tripsummit/db-YYYYMMDD-HHMMSS.sql.gz | mysql -u tripsummit -p tripsummit_restore_test
```

## 7. Duitku

1. Di dashboard Duitku > Proyek: catat **Merchant Code** dan **API Key**, isi ke `.env` (`DUITKU_SANDBOX=true` untuk uji coba, `false` untuk produksi).
2. Daftarkan **Callback URL**: `https://DOMAIN-ANDA/payment/duitku/callback` dan **Return URL**: `https://DOMAIN-ANDA/payment/duitku/return`.
3. Jalankan `php artisan config:cache` setelah mengubah `.env`.
4. Uji di sandbox: buat booking dengan metode Duitku, bayar memakai simulator Duitku, pastikan status booking menjadi *Lunas* / *DP Dibayar* dan email terkirim. Cek log di `storage/logs` bila callback tidak masuk (callback ditolak bila signature/merchant code salah).

Catatan teknis: endpoint dan rumus signature mengikuti library resmi `duitkupg/duitku-php` (POP: `api-sandbox.duitku.com` / `api-prod.duitku.com`). Bila Duitku mengubah host, set `DUITKU_BASE_URL` tanpa perlu mengubah kode. Status pembayaran tidak pernah dipercaya dari parameter URL; aplikasi mengecek ke API Duitku atau memakai callback bertanda tangan.

## 8. Rilis berikutnya

```bash
cd /var/www/tripsummit
sudo -u www-data bash deploy/deploy.sh
```

Skrip ini: mode maintenance, `git pull`, `composer install`, `migrate`, membangun ulang cache, me-restart worker antrean, lalu aplikasi aktif kembali.

> Folder `public/uploads` saat ini ikut di-commit di repo. Unggahan baru di server tidak akan bentrok dengan `git pull`, tetapi setelah `images:optimize` file lama di server berubah sehingga `git pull` bisa menolak. Disarankan berhenti melacak folder ini: `git rm -r --cached public/uploads`, tambahkan `/public/uploads` ke `.gitignore`, lalu pindahkan isinya ke server lewat backup/rsync.

## 9. Checklist setelah live

- [ ] `APP_DEBUG=false`, `APP_ENV=production`, `APP_URL` memakai `https://`
- [ ] Halaman error tidak menampilkan detail (buka URL acak, harus 404 rapi)
- [ ] `supervisorctl status` RUNNING; uji kirim email (daftar akun baru)
- [ ] `sudo -u www-data php artisan schedule:list` menampilkan tugas booking
- [ ] Booking uji coba Duitku berhasil end-to-end; callback masuk
- [ ] Backup pertama ada di `/var/backups/tripsummit` dan tersalin ke luar server
- [ ] Ganti kata sandi admin awal setelah login pertama
- [ ] Semua kunci lama di riwayat git sudah diganti
