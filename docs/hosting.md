# Hosting FinTrack untuk pemakaian pribadi

Panduan ini untuk menjalankan FinTrack sebagai aplikasi pribadi yang bisa dibuka dari HP dan laptop. Untuk rilis publik, lihat [roadmap.md](roadmap.md).

## Pilih cara hosting

| Cara | Cocok kalau | Biaya | Kerja |
| --- | --- | --- | --- |
| **A. Shared hosting (disarankan)** | Mau selalu online, bisa dibuka dari mana saja, tanpa urus server | Paket hosting + domain/subdomain | Paling sedikit |
| **B. VPS** | Mau kontrol penuh, nyaman pakai terminal Linux | Sewa VPS bulanan | Sedang |
| **C. PC sendiri + Tailscale** | Mau gratis dan hanya perangkat sendiri yang bisa akses | Gratis | Sedikit, tapi PC harus menyala |

Apa pun caranya, FinTrack **tidak butuh cron atau queue worker**: transaksi berulang dicatat otomatis saat aplikasi dibuka.

## Sebelum mulai (semua cara)

1. Pastikan semua test lulus di komputer sendiri: `php artisan test`.
2. Build aset tampilan di komputer sendiri: `npm run build`. Hasilnya ada di `public/build/` (folder ini tidak masuk git, jadi perlu di-upload sendiri kalau server tidak punya Node.js).
3. Siapkan nilai `.env` produksi. Jangan pernah commit file `.env`.

```dotenv
APP_NAME=FinTrack
APP_ENV=production
APP_DEBUG=false
APP_URL=https://keuangan.domainanda.com
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=user_database_khusus
DB_PASSWORD=password_database_yang_kuat

SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true

QUEUE_CONNECTION=sync
MAIL_MAILER=log

# Biarkan true sampai akun Anda sendiri sudah dibuat, lalu ubah ke false.
FINTRACK_REGISTRATION=true
```

Dengan `APP_URL` yang diawali `https://`, semua link dan redirect otomatis memakai HTTPS.

## A. Shared hosting (cPanel / hPanel)

**Yang harus ada di paket hosting:** PHP 8.3 atau lebih baru, MySQL/MariaDB, akses SSH, Composer, SSL gratis (Let's Encrypt/AutoSSL), dan bisa mengatur *document root* subdomain. Cek ini sebelum membeli; paket paling murah kadang tidak punya SSH.

1. **Buat subdomain**, misalnya `keuangan.domainanda.com`, dengan document root `fintrack/public` (bukan `public_html`). Kalau panel tidak mengizinkan, lihat catatan di bawah.
2. **Buat database dan user database** di menu MySQL. Beri user itu akses penuh hanya ke database tersebut. Catat nama database, user, dan password.
3. **Atur versi PHP** ke 8.3+ dan aktifkan ekstensi `pdo_mysql`, `mbstring`, `intl`, `fileinfo`, `openssl`.
4. **Masuk lewat SSH** dan ambil kode:
   ```bash
   cd ~
   git clone https://github.com/arifmrzd/fintrack.git fintrack
   cd fintrack
   composer install --no-dev --optimize-autoloader
   cp .env.example .env
   ```
   Repo ini private, jadi `git clone` akan meminta login GitHub. Pakai *personal access token* (fine-grained, read-only, hanya repo `fintrack`) sebagai password, atau tambahkan SSH deploy key dari server ke repo.
5. **Upload folder `public/build/`** dari komputer Anda ke `~/fintrack/public/build/` (lewat File Manager atau `scp -r public/build user@server:~/fintrack/public/`). Lewati langkah ini kalau server punya Node.js; cukup jalankan `npm ci && npm run build` di server.
6. **Isi `.env`** dengan nilai produksi di atas (`nano .env`), lalu:
   ```bash
   php artisan key:generate
   php artisan migrate --force
   php artisan optimize
   chmod -R 775 storage bootstrap/cache
   ```
7. **Aktifkan SSL** untuk subdomain di panel (AutoSSL / Let's Encrypt).
8. **Buka situsnya, daftar akun Anda sendiri**, lalu tutup pendaftaran:
   ```bash
   sed -i 's/^FINTRACK_REGISTRATION=.*/FINTRACK_REGISTRATION=false/' .env
   php artisan optimize
   ```
   Setelah ini halaman daftar mengembalikan 404 dan link "Create an account" hilang.
9. **Isi starting balance** di halaman Profile, supaya Total balance sama dengan uang Anda sekarang.

**Kalau document root tidak bisa diubah** (hanya `public_html`): taruh project di `~/fintrack`, kosongkan `public_html`, lalu buat symlink: `rm -rf ~/public_html && ln -s ~/fintrack/public ~/public_html`. Jangan pernah menaruh seluruh project di dalam `public_html`, karena `.env` bisa terbaca dari internet.

## B. VPS (Ubuntu 24.04)

```bash
sudo apt update && sudo apt install -y nginx mariadb-server git unzip \
  php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-intl php8.3-xml php8.3-curl php8.3-zip
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
sudo mysql_secure_installation
sudo mysql -e "CREATE DATABASE fintrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER 'fintrack'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_KUAT';
  GRANT ALL ON fintrack.* TO 'fintrack'@'localhost';"
```

Ambil kode ke `/var/www/fintrack` seperti langkah A.4 sampai A.6 (Node.js opsional; tanpa Node, upload `public/build`). Lalu:

```bash
sudo chown -R www-data:www-data /var/www/fintrack/storage /var/www/fintrack/bootstrap/cache
```

Konfigurasi Nginx (`/etc/nginx/sites-available/fintrack`):

```nginx
server {
    listen 80;
    server_name keuangan.domainanda.com;
    root /var/www/fintrack/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }

    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/fintrack /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo apt install -y certbot python3-certbot-nginx && sudo certbot --nginx -d keuangan.domainanda.com
```

Lanjutkan dengan langkah A.8 dan A.9. Aktifkan juga firewall: `sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable`.

## C. PC sendiri + Tailscale (gratis, paling privat)

> Panduan lengkap untuk membuka FinTrack dari internet lewat **Tailscale Funnel** dan menjadikannya **APK Android** ada di [tailscale-funnel-apk.md](tailscale-funnel-apk.md).

Cocok kalau hanya Anda yang memakai dan PC/laptop sering menyala. Data tidak pernah keluar ke internet publik.

1. Jalankan FinTrack di PC seperti biasa (Laragon, atau MariaDB portable + `php artisan serve --host=0.0.0.0 --port=8000`).
2. Pasang **Tailscale** di PC dan di HP, login dengan akun yang sama.
3. Di HP, buka `http://<nama-pc>:8000` (nama PC terlihat di aplikasi Tailscale).
4. Set `APP_URL` ke alamat itu. Karena tidak memakai HTTPS, biarkan `SESSION_SECURE_COOKIE=false`.

`php artisan serve` cukup untuk satu orang. Untuk lebih stabil, pakai Apache/Nginx bawaan Laragon.

## Pasang di HP sebagai aplikasi

FinTrack bisa dipasang seperti aplikasi (ikon di layar utama, terbuka tanpa bilah browser):

- **Android (Chrome):** buka situsnya → menu ⋮ → *Install app* / *Add to Home screen*.
- **iPhone (Safari):** tombol Share → *Add to Home Screen*.

Tekan lama ikonnya untuk pintasan **Add transaction**.

## Update ke versi baru

Dari komputer: commit dan push ke GitHub. Di server (SSH, di folder project):

```bash
bash scripts/deploy.sh
```

Script itu menyalakan mode maintenance, `git pull`, `composer install`, build aset kalau ada Node.js, `migrate`, lalu `optimize`. Kalau server tanpa Node.js, upload ulang `public/build/` sebelum menjalankan script. Kalau script berhenti karena error, situs tetap di mode maintenance; perbaiki masalahnya lalu jalankan `php artisan up`.

## Backup

Data keuangan Anda hanya ada di database, jadi backup wajib.

- **Shared hosting:** aktifkan backup otomatis di panel kalau ada, dan tambahkan cron harian (menu *Cron Jobs*):
  ```bash
  0 2 * * * mysqldump --single-transaction -u USER -p'PASSWORD' NAMA_DB | gzip > ~/backups/fintrack-$(date +\%F).sql.gz && find ~/backups -name 'fintrack-*.sql.gz' -mtime +14 -delete
  ```
  Buat folder `~/backups` dulu, dan pastikan folder itu di luar `public`.
- **VPS:** cron yang sama di `crontab -e` user biasa.
- **Semua cara:** sesekali unduh **Export CSV** dari halaman Transactions sebagai salinan cadangan yang mudah dibaca.

Untuk memulihkan: `gunzip < fintrack-2026-12-13.sql.gz | mysql -u USER -p NAMA_DB`.

## Lupa password

Email reset password butuh SMTP. Untuk pemakaian pribadi, lebih mudah reset lewat SSH:

```bash
php artisan tinker
>>> App\Models\User::where('email', 'anda@email.com')->first()->update(['password' => 'password-baru-yang-kuat']);
```

Password otomatis di-hash. Kalau mau email reset berfungsi, isi `MAIL_MAILER=smtp` dan `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` dari penyedia email Anda (misalnya Gmail dengan *App Password*), lalu `php artisan optimize`.

## Checklist keamanan

- [ ] `APP_ENV=production` dan `APP_DEBUG=false`
- [ ] Situs dibuka lewat `https://` dan `SESSION_SECURE_COOKIE=true`
- [ ] Document root mengarah ke folder `public`, bukan ke folder project
- [ ] User database khusus FinTrack dengan password kuat (bukan `root`)
- [ ] `FINTRACK_REGISTRATION=false` setelah akun Anda dibuat
- [ ] Demo seeder **tidak** dijalankan di server
- [ ] Backup database harian berjalan, dan sudah pernah dicoba dipulihkan
- [ ] `php artisan optimize` dijalankan ulang setiap kali `.env` diubah
