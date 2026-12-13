# FinTrack di PC sendiri lewat Tailscale Funnel, lalu jadi APK

Panduan ini membuat FinTrack bisa dibuka dari mana saja di `https://<nama>.<tailnet>.ts.net` (gratis, sudah HTTPS), lalu membungkusnya jadi aplikasi Android (`.apk`).

Cara kerjanya: FinTrack tetap jalan di PC Anda. Tailscale Funnel meneruskan pengunjung dari internet ke PC. Aplikasi Android hanya membuka alamat itu tanpa bilah browser. **Data tetap di PC Anda**, jadi PC harus menyala dan terhubung internet.

| Tahap | Isi | Waktu |
| --- | --- | --- |
| 1 | Salinan "live" FinTrack, terpisah dari folder pengembangan | 15 menit |
| 2 | Pasang Tailscale | 5 menit |
| 3 | Jalankan FinTrack dan aktifkan Funnel | 10 menit |
| 4 | Buat akun, tutup pendaftaran | 5 menit |
| 5 | Nyala otomatis dan backup | 10 menit |
| 6 | Buat APK dengan PWABuilder | 15 menit |
| 7 | Pasang di HP | 5 menit |

Di bawah, ganti:
- `<mariadb>` dengan folder MariaDB Anda (yang berisi `bin\` dan `start-mariadb.ps1`)
- `<nama>.<tailnet>.ts.net` dengan alamat yang muncul di tahap 3

Semua perintah dijalankan di PowerShell.

---

## Tahap 1 — Salinan live, terpisah dari folder pengembangan

Folder pengembangan berisi data demo dan mode debug. Yang dibuka dari internet harus salinan bersih dengan database sendiri.

1. Ambil kode ke folder baru:
   ```powershell
   cd D:\
   git clone https://github.com/arifmrzd/fintrack.git FinTrack-live
   cd D:\FinTrack-live
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   Copy-Item .env.example .env
   php artisan key:generate
   ```
   Repo ini private, jadi `git clone` minta login GitHub di browser.

2. Buat database dan user khusus. Ganti `PASSWORD_KUAT` dengan password Anda sendiri:
   ```powershell
   & <mariadb>\start-mariadb.ps1
   & <mariadb>\bin\mariadb.exe -uroot -e "CREATE DATABASE fintrack_live CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER 'fintrack'@'localhost' IDENTIFIED BY 'PASSWORD_KUAT'; GRANT ALL ON fintrack_live.* TO 'fintrack'@'localhost';"
   ```

3. Buka `D:\FinTrack-live\.env` di editor, lalu ubah baris-baris ini. `APP_URL` diisi di tahap 3.
   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=http://127.0.0.1:8080

   DB_DATABASE=fintrack_live
   DB_USERNAME=fintrack
   DB_PASSWORD=PASSWORD_KUAT

   SESSION_SECURE_COOKIE=true
   FINTRACK_REGISTRATION=true
   ```

4. Buat tabelnya. **Jangan** jalankan `db:seed`: data demo tidak boleh ada di sini.
   ```powershell
   php artisan migrate --force
   ```

Versi live memakai port **8080**, jadi tidak bentrok dengan versi pengembangan di port 8000.

## Tahap 2 — Pasang Tailscale

1. Unduh **Tailscale untuk Windows** dari https://tailscale.com/download lalu pasang. Pemasang ini butuh **hak administrator sekali**. Kalau PC ini tidak punya akses admin, lihat bagian *Tanpa hak admin* di bawah.
2. Login (bisa pakai akun Google atau GitHub). Paket Personal gratis untuk pemakaian pribadi.
3. Opsional, supaya alamatnya rapi: di https://login.tailscale.com/admin/machines, buka menu ⋯ di PC ini → **Edit machine name** → `fintrack`. Alamatnya jadi `fintrack.<tailnet>.ts.net`.

## Tahap 3 — Jalankan FinTrack dan aktifkan Funnel

1. Jalankan FinTrack:
   ```powershell
   cd D:\FinTrack-live
   powershell -ExecutionPolicy Bypass -File scripts\windows\start-fintrack.ps1 -Port 8080 -MariaDbStart "<mariadb>\start-mariadb.ps1"
   ```
   Script ini menyalakan MariaDB, menjalankan FinTrack tanpa jendela di `127.0.0.1:8080`, lalu menjalankan `tailscale funnel --bg 8080`.

2. Pertama kali, Tailscale mencetak **link persetujuan** untuk mengaktifkan HTTPS dan Funnel. Buka link itu, setujui, lalu jalankan perintah di atas sekali lagi.

3. Lihat alamat publiknya:
   ```powershell
   tailscale funnel status
   ```
   Hasilnya seperti `https://fintrack.tail1234.ts.net`. DNS-nya bisa butuh sampai sekitar 10 menit sebelum bisa dibuka.

4. Masukkan alamat itu ke `.env`, lalu muat ulang konfigurasi:
   ```dotenv
   APP_URL=https://fintrack.tail1234.ts.net
   ```
   ```powershell
   php artisan optimize
   ```

5. Buka alamat `https://...ts.net` di browser HP (pakai data seluler, bukan Wi-Fi rumah) untuk memastikan bisa diakses dari luar.

Mulai sekarang, **selalu buka lewat alamat `https://...ts.net`**, juga dari PC sendiri. Dengan `SESSION_SECURE_COOKIE=true`, login lewat `http://127.0.0.1:8080` akan gagal ("Page expired").

## Tahap 4 — Buat akun dan tutup pendaftaran

1. Buka `https://...ts.net/register` dan daftar akun Anda. Pakai password yang panjang, karena halaman login ini bisa dicapai siapa pun di internet.
2. Tutup pendaftaran: ubah `.env` jadi `FINTRACK_REGISTRATION=false`, lalu jalankan:
   ```powershell
   php artisan optimize
   ```
   Setelah ini `/register` memberi 404 dan link "Create an account" hilang.
3. Di **Profile → Starting balance**, isi uang yang Anda punya sekarang.

## Tahap 5 — Nyala otomatis dan backup

**Nyala otomatis saat login Windows** (tidak butuh admin). Buat shortcut di folder Startup:

```powershell
$s = (New-Object -ComObject WScript.Shell).CreateShortcut("$env:APPDATA\Microsoft\Windows\Start Menu\Programs\Startup\FinTrack.lnk")
$s.TargetPath = 'powershell.exe'
$s.Arguments = '-ExecutionPolicy Bypass -WindowStyle Hidden -File "D:\FinTrack-live\scripts\windows\start-fintrack.ps1" -Port 8080 -MariaDbStart "<mariadb>\start-mariadb.ps1"'
$s.Save()
```

**Jangan sampai PC tidur:** Settings → System → Power → *When plugged in, put my device to sleep after* → **Never**. Kalau PC tidur, aplikasi di HP akan menampilkan halaman *You're offline*.

**Backup harian.** Data keuangan Anda hanya ada di PC ini. Jalankan ini sekarang untuk mencoba:

```powershell
cd D:\FinTrack-live
powershell -ExecutionPolicy Bypass -File scripts\windows\backup-db.ps1 -MariaDbBin "<mariadb>\bin" -Target "D:\FinTrack-backup"
```

Lalu jadwalkan tiap hari jam 21.00:

```powershell
schtasks /Create /SC DAILY /ST 21:00 /TN "FinTrack backup" /TR "powershell -ExecutionPolicy Bypass -WindowStyle Hidden -File D:\FinTrack-live\scripts\windows\backup-db.ps1 -MariaDbBin <mariadb>\bin -Target D:\FinTrack-backup"
```

Script menyimpan 14 hari terakhir. Sesekali, salin folder `D:\FinTrack-backup` ke Google Drive atau flashdisk. Kalau PC-nya rusak, backup yang hanya ada di PC itu ikut hilang.

## Tahap 6 — Buat APK dengan PWABuilder

FinTrack sudah punya manifest, ikon, service worker, dan halaman offline, jadi bisa langsung dibungkus.

1. Buka https://www.pwabuilder.com, masukkan alamat `https://...ts.net`, lalu klik **Start**.
2. Pilih **Package for stores → Android → Generate Package**. Isian:
   - **Package ID:** misalnya `com.namaanda.fintrack`. Harus unik dan tidak bisa diganti nanti.
   - **App name:** `FinTrack`
   - **Signing key:** *Create new*
3. Unduh ZIP-nya. Isinya antara lain:
   - `*.apk` — untuk dipasang langsung di HP
   - `*.aab` — hanya kalau nanti mau masuk Play Store
   - `signing.keystore` dan `signing-key-info.txt` — **kunci aplikasi**
   - `assetlinks.json`
4. **Simpan `signing.keystore` dan `signing-key-info.txt` di tempat aman** (misalnya Google Drive pribadi), **jangan** di folder project atau repo. Tanpa kunci ini, aplikasi tidak bisa di-update.
5. Pasang `assetlinks.json` di server, supaya aplikasi terbuka tanpa bilah alamat:
   ```powershell
   New-Item -ItemType Directory -Force D:\FinTrack-live\public\.well-known
   Copy-Item "<folder ZIP>\assetlinks.json" D:\FinTrack-live\public\.well-known\assetlinks.json
   ```
   Cek: `https://...ts.net/.well-known/assetlinks.json` harus menampilkan isi JSON-nya. Folder ini sengaja tidak masuk git, karena isinya khusus untuk kunci Anda.

## Tahap 7 — Pasang di HP

1. Kirim file `.apk` ke HP (Google Drive, kabel USB, atau kirim ke diri sendiri lewat chat).
2. Buka file-nya. Android akan minta izin **Install unknown apps** untuk aplikasi pembukanya; izinkan, lalu pasang.
3. Buka FinTrack dari layar HP dan login.
   - **Tanpa bilah alamat:** sudah benar.
   - **Ada bilah alamat di atas:** `assetlinks.json` belum terbaca. Lihat *Kalau ada masalah*.

Saat FinTrack di PC di-update, **APK tidak perlu dibuat ulang**, karena aplikasinya membuka situs Anda. APK baru hanya perlu dibuat kalau nama, ikon, atau alamat berubah, dan harus ditandatangani dengan **kunci yang sama**.

---

## Update FinTrack live

Setelah ada perubahan yang sudah di-push ke GitHub:

```powershell
cd D:\FinTrack-live
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan optimize
php artisan up
```

## Mematikan

- **Tutup akses dari internet** (FinTrack tetap jalan di PC): `tailscale funnel reset`
- **Matikan FinTrack:** tutup proses `php.exe` di Task Manager, atau jalankan:
  ```powershell
  Get-NetTCPConnection -LocalPort 8080 -State Listen | ForEach-Object { Stop-Process -Id $_.OwningProcess }
  ```

## Kalau ada masalah

| Gejala | Penyebab dan solusi |
| --- | --- |
| Alamat `.ts.net` belum bisa dibuka | DNS baru; tunggu sekitar 10 menit. Cek `tailscale funnel status`. |
| "Page expired" (419) setelah login | Situs dibuka lewat `127.0.0.1`, atau `APP_URL` tidak sama dengan alamat `.ts.net`. Perbaiki `.env`, lalu `php artisan optimize`. |
| Aplikasi menampilkan *You're offline* | PC mati/tidur, internet PC putus, atau FinTrack belum jalan. Jalankan `start-fintrack.ps1`. |
| Ada bilah alamat di aplikasi | `assetlinks.json` tidak ada di `public\.well-known\`, atau berasal dari kunci yang berbeda dengan yang menandatangani APK. |
| Perubahan `.env` tidak berpengaruh | Jalankan `php artisan optimize` setiap kali `.env` diubah. |
| Error 500 | Lihat `storage\logs\laravel.log` dan `storage\logs\serve-error.log`. |

## Keamanan

- Halaman login bisa dicapai siapa pun yang tahu alamatnya. Pakai password panjang, dan biarkan `FINTRACK_REGISTRATION=false`.
- `APP_DEBUG=false` wajib: kalau `true`, halaman error menampilkan detail kode, query, dan isi request ke siapa pun yang memicunya.
- Database dan FinTrack hanya mendengarkan di `127.0.0.1`. Satu-satunya pintu masuk dari luar adalah Funnel.
- Login dibatasi 5 percobaan per menit untuk setiap email.
- Perbarui Windows dan Tailscale secara rutin.
- Kalau hanya Anda yang memakai, ada pilihan yang lebih tertutup: **Serve, bukan Funnel**. Jalankan `start-fintrack.ps1 ... -NoFunnel`, lalu `tailscale serve --bg 8080`. Alamat `https://...ts.net` yang sama hanya bisa dibuka oleh perangkat di akun Tailscale Anda, jadi pasang Tailscale juga di HP. Situs tidak terlihat dari internet sama sekali. Kekurangannya: PWABuilder tidak bisa membukanya, jadi tidak ada APK. Pakai *Add to Home screen* dari Chrome saja.

## Tanpa hak admin

Tailscale untuk Windows butuh admin untuk dipasang. Kalau tidak bisa:

- Minta pemilik/admin PC memasangkan sekali. Setelah itu tahap lain tidak butuh admin.
- Atau pakai **Cloudflare Tunnel**: `cloudflared.exe` bisa jalan tanpa dipasang, tapi butuh domain yang dikelola di Cloudflare (misalnya domain gratis DigitalPlat). Langkah tahap 1, 4, 5, 6 dan 7 tetap sama; hanya tahap 2 dan 3 yang berbeda.
