---
modified: 2026-12-11
created: 2026-12-02
---
# Panduan Deployment Produksi cPanel — LSPglobal (TALL Stack)

Panduan ini menjelaskan cara membangun paket deployment (`lspglobal-app.zip` & `lspglobal-public.zip`) dan men-deploy aplikasi monolit TALL stack **LSPglobal** (Laravel 13, Filament 5, Livewire 4, Alpine.js, Tailwind CSS v4) ke shared hosting / cPanel dengan pemisahan direktori aplikasi di luar `public_html`.

---

## 1. Pemetaan File ZIP & Lokasi Extract

| File Paket | Lokasi Upload & Extract di Server cPanel | Keterangan |
| :--- | :--- | :--- |
| **`lspglobal-app.zip`** | `/home/<username>/apps/lspglobal/` | Berisi kode inti Laravel (`app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, `storage/`, `vendor/`, `artisan`, `.env.example`, `.env.production.example`, dll.) langsung di root folder tujuan. **Wajib berada di luar `public_html`** agar `.env`, `storage/`, dan source code tidak dapat diakses langsung lewat browser. |
| **`lspglobal-public.zip`** | `/home/<username>/public_html/<subdomain-lspglobal>/` | Berisi isi folder `public/` (`.htaccess`, `index.php` yang path-nya sudah diarahkan ke `../../apps/lspglobal/`, aset statis `css/`, `js/`, `fonts/`, `images/`, `figma/`, `vendor/leaflet/`, dll.) langsung di root Document Root subdomain. |

> **Catatan:** Ganti `<username>` dengan username akun cPanel Anda, dan `<subdomain-lspglobal>` dengan nama folder Document Root subdomain Anda (misalnya `lsp.domainanda.com` atau `lspglobal`).

### Gambaran Struktur Direktori di Server cPanel

```text
/home/<username>/
├── apps/
│   └── lspglobal/                      <-- Extract lspglobal-app.zip di sini
│       ├── app/
│       ├── bootstrap/
│       │   └── cache/                  <-- Permission 775
│       ├── config/
│       ├── database/
│       ├── resources/
│       ├── routes/
│       ├── storage/                    <-- Permission 775
│       │   └── app/public/             <-- Target symlink storage
│       ├── vendor/                     <-- Sudah --no-dev & optimized autoloader
│       ├── .env                        <-- Disalin dari .env.example & disesuaikan
│       └── artisan
└── public_html/
    └── <subdomain-lspglobal>/          <-- Extract lspglobal-public.zip di sini (Document Root)
        ├── .htaccess
        ├── index.php                   <-- Mengarah ke ../../apps/lspglobal/{vendor,bootstrap}
        ├── css/
        ├── js/
        ├── fonts/
        ├── images/
        ├── figma/
        ├── vendor/
        └── storage -> /home/<username>/apps/lspglobal/storage/app/public   <-- Symlink via Terminal
```

---

## 2. Command Terminal Build & Zip (Packaging Ulang)

Jalankan perintah berikut dari **root project lokal** setiap kali Anda ingin membuat ulang kedua paket ZIP produksi.

### Catatan Aset Frontend (Tailwind, Alpine, Livewire)

Sejak penyederhanaan monolit TALL stack (commit `8a77640`), project ini **tidak menggunakan Node/Vite** (`package.json` dan `public/build/` tidak ada):
- **Tailwind CSS v4** dikompilasi dan di-minify langsung ke `public/css/public.css` dan `public/css/filament/admin/theme.css` menggunakan standalone CLI `./bin/build-css.sh` (`composer run build:css`).
- **Livewire 4 & Alpine.js** dimuat otomatis melalui `@livewireStyles` dan `@livewireScripts`.
- **Aset Filament 5** dipublikasikan otomatis ke `public/css/filament/`, `public/js/filament/`, dan `public/fonts/filament/` saat `composer install` menjalankan `php artisan filament:upgrade`.

### Skrip Perintah Lengkap

```bash
# 1. Install dependensi produksi & optimasi autoloader
composer install --no-dev --optimize-autoloader

# 2. Kompilasi aset produksi Tailwind CSS
composer run build:css

# 3. Buat lspglobal-app.zip (langsung di root ZIP, tanpa folder pembungkus)
#    Mengecualikan: public/, node_modules/, .git/, .env (root saja), storage/logs/*.log, *.zip
rm -f lspglobal-app.zip
zip -ry lspglobal-app.zip . \
  -x "public/*" "public" \
  -x "node_modules/*" "*/node_modules/*" \
  -x ".git/*" "*/.git/*" \
  -x ".env" \
  -x "storage/logs/*.log" \
  -x "*.zip"

# 4. Buat lspglobal-public.zip (salin public/, ubah 2 path di index.php, zip tanpa folder pembungkus)
#    --exclude='storage' mencegah symlink lokal terikut agar ln -s di cPanel berjalan bersih
TMP_PUBLIC=$(mktemp -d /tmp/lspglobal-public-XXXXXX)
rsync -a --exclude='storage' --exclude='hot' public/ "$TMP_PUBLIC/"

sed -i \
  -e "s|__DIR__.'/../vendor/autoload.php'|__DIR__.'/../../apps/lspglobal/vendor/autoload.php'|" \
  -e "s|__DIR__.'/../bootstrap/app.php'|__DIR__.'/../../apps/lspglobal/bootstrap/app.php'|" \
  "$TMP_PUBLIC/index.php"

rm -f lspglobal-public.zip
(cd "$TMP_PUBLIC" && zip -ry "$OLDPWD/lspglobal-public.zip" .)
rm -rf "$TMP_PUBLIC"
```

> **Alternatif bila utilitas `zip` tidak terpasang** (misalnya hanya tersedia `7z` dan `python3`): gunakan daftar file eksplisit untuk `lspglobal-app.zip` agar tidak salah mengecualikan `storage/app/public/` atau `.env.example`, lalu jalankan `7z a -tzip` (atau jalankan `(cd "$TMP_PUBLIC" && 7z a -tzip "$OLDPWD/lspglobal-public.zip" .)` untuk `lspglobal-public.zip`). Pastikan selalu mengecek isi arsip dengan `unzip -l lspglobal-public.zip` agar `.htaccess` dan `index.php` berada langsung di root ZIP.

> **Catatan untuk pengembangan lokal selanjutnya:** Setelah selesai membuat paket ZIP, jika Anda ingin menjalankan PHPUnit atau Pint kembali di mesin lokal, jalankan `composer install` (tanpa `--no-dev`) untuk memasang ulang dependensi development.

---

## 3. Panduan Langkah demi Langkah Menu cPanel

### Langkah 1: Domains (Membuat Subdomain & Cek Document Root)

1. Login ke **cPanel**, lalu buka menu **Domains** (pada bagian *Domains*).
2. Klik **Create A New Domain**.
3. Isi kolom **Domain** dengan nama subdomain Anda (contoh: `lsp.domainanda.com`).
4. **Pastikan opsi "Share document root..." TIDAK dicentang**.
5. Pastikan kolom **Document Root** mengarah ke folder di dalam `public_html`, misalnya:
   ```text
   public_html/<subdomain-lspglobal>
   ```
6. Klik **Submit**.
7. Periksa kembali tabel di halaman **Domains** dan catat path lengkap **Document Root** yang terbentuk (`/home/<username>/public_html/<subdomain-lspglobal>`).

---

### Langkah 2: File Manager (Hidden Files, Upload & Extract)

1. Buka menu **File Manager** di cPanel.
2. Klik **Settings** di pojok kanan atas -> centang **Show Hidden Files (dotfiles)** -> klik **Save**. Langkah ini **wajib** agar file `.htaccess`, `.env.example`, dan `.env` terlihat.
3. **Siapkan folder aplikasi di luar `public_html`:**
   - Klik folder `Home` (`/home/<username>/`) di panel kiri.
   - Klik **+ Folder** -> buat folder `apps`.
   - Masuk ke dalam `apps/`, lalu klik **+ Folder** -> buat folder `lspglobal` sehingga path-nya menjadi `/home/<username>/apps/lspglobal`.
4. **Upload & Extract `lspglobal-app.zip`:**
   - Masuk ke `/home/<username>/apps/lspglobal/`.
   - Klik **Upload** -> pilih `lspglobal-app.zip`. *(Catatan: ukuran `lspglobal-app.zip` sekitar ~1,4 GB karena menyertakan media di `storage/app/public/`. Jika upload melalui browser terbentur batas ukuran Upload File Manager atau koneksi tidak stabil, unggah melalui SFTP/FTP terlebih dahulu ke `/home/<username>/apps/lspglobal/`.)*
   - Setelah upload mencapai 100%, klik **Go Back to "/home/<username>/apps/lspglobal"**.
   - Klik kanan `lspglobal-app.zip` -> pilih **Extract** -> pastikan path tujuan adalah `/home/<username>/apps/lspglobal` -> klik **Extract Files**.
   - Setelah selesai, pastikan file seperti `artisan`, `composer.json`, `vendor/`, `app/`, dan `.env.example` langsung berada di `/home/<username>/apps/lspglobal/`.
   - Hapus `lspglobal-app.zip` untuk menghemat ruang penyimpanan.
5. **Upload & Extract `lspglobal-public.zip`:**
   - Masuk ke `/home/<username>/public_html/<subdomain-lspglobal>/`.
   - Jika ada file placeholder bawaan cPanel (misalnya `index.html` atau `default.html`), hapus terlebih dahulu. **Jangan hapus folder `.well-known/`** bila ada (dibutuhkan oleh AutoSSL).
   - Klik **Upload** -> pilih `lspglobal-public.zip` -> tunggu hingga 100%.
   - Klik kanan `lspglobal-public.zip` -> pilih **Extract** -> pastikan path tujuan adalah `/home/<username>/public_html/<subdomain-lspglobal>` -> klik **Extract Files**.
   - Pastikan `.htaccess`, `index.php`, `css/`, `js/`, `fonts/`, `images/`, `figma/`, dan `vendor/` berada **langsung** di dalam `/home/<username>/public_html/<subdomain-lspglobal>/` (bukan di dalam subfolder `public/`).
   - Hapus `lspglobal-public.zip`.

---

### Langkah 3: MySQL Databases & phpMyAdmin

1. **Membuat Database & User di cPanel:**
   - Buka menu **MySQL Databases** (atau **Manage My Databases**).
   - Pada bagian **Create New Database**, masukkan nama database (misal `<prefix>_lspglobal`) -> klik **Create Database**.
   - Pada bagian **MySQL Users -> Add New User**, buat username database (misal `<prefix>_lspuser`) dan password yang kuat -> klik **Create User**.
   - Pada bagian **Add User To Database**, pilih User dan Database yang baru dibuat -> klik **Add**.
   - Centang **ALL PRIVILEGES** -> klik **Make Changes**. Catat nama database, username, dan password-nya.

2. **Import Database via phpMyAdmin:**
   - Kembali ke dashboard cPanel -> buka **phpMyAdmin**.
   - Di sidebar kiri, klik nama database yang baru dibuat (`<prefix>_lspglobal`).
   - Klik tab **Import**.
   - Klik **Choose File** -> pilih file backup `.sql` dari database lokal Anda -> pastikan format **SQL** -> klik **Import** (atau **Go**) di bagian bawah dan tunggu hingga muncul pesan sukses.
   - *(Opsional jika memulai dengan database kosong tanpa file `.sql`)*: lewat Terminal di Langkah 6, jalankan `php artisan deployment:prepare --import-content` untuk menjalankan migrasi + impor konten awal, lalu `php artisan admin:grant <email>` setelah akun user dibuat.

---

### Langkah 4: Konfigurasi `.env` & Permissions

1. Di File Manager, buka `/home/<username>/apps/lspglobal/`.
2. Klik kanan file `.env.example` -> pilih **Copy** -> ubah nama tujuan menjadi `/home/<username>/apps/lspglobal/.env` -> klik **Copy Files**. *(Tersedia juga `.env.production.example` di folder yang sama sebagai referensi konfigurasi produksi.)*
3. Klik kanan `.env` -> pilih **Edit**, lalu sesuaikan variabel wajib produksi berikut:

   ```dotenv
   APP_NAME="LSP TIK Global"
   APP_ENV=production
   APP_KEY=
   APP_DEBUG=false
   APP_URL=https://<subdomain-lspglobal>

   APP_LOCALE=id
   APP_FALLBACK_LOCALE=en

   LOG_CHANNEL=daily
   LOG_DAILY_DAYS=7
   LOG_LEVEL=warning

   # Sesuaikan DB_CONNECTION dengan engine cPanel Anda: mariadb atau mysql
   DB_CONNECTION=mariadb
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=<prefix>_lspglobal
   DB_USERNAME=<prefix>_lspuser
   DB_PASSWORD=<password_database_anda>

   SESSION_DRIVER=database
   SESSION_LIFETIME=120
   SESSION_ENCRYPT=true
   SESSION_SECURE_COOKIE=true
   SESSION_SAME_SITE=lax
   SESSION_DOMAIN=null

   FILESYSTEM_DISK=local
   MEDIA_MAX_UPLOAD_KB=102400
   QUEUE_CONNECTION=database
   CACHE_STORE=database

   # Opsional jika pernah menjalankan command impor aset dari CLI:
   # FRONTEND_ASSETS_PATH=/home/<username>/public_html/<subdomain-lspglobal>

   # Trusted Proxies (isi IP reverse proxy/Cloudflare atau '*' bila di belakang Cloudflare)
   TRUSTED_PROXIES=127.0.0.1

   # Cloudflare Turnstile (kosongkan jika belum aktif)
   TURNSTILE_SITE_KEY=
   TURNSTILE_SECRET_KEY=

   # Backup Google Drive (opsional — aktifkan Cron schedule:run untuk jadwal otomatis)
   GOOGLE_DRIVE_CLIENT_ID=
   GOOGLE_DRIVE_CLIENT_SECRET=
   GOOGLE_DRIVE_REFRESH_TOKEN=
   GOOGLE_DRIVE_FOLDER=
   ```

4. Klik **Save Changes**.
   - Jika Anda memindahkan database yang sudah punya data terenkripsi, **gunakan `APP_KEY` yang sama dengan environment sebelumnya** agar data terenkripsi tetap terbaca.
   - Jika memulai instalasi baru dan `APP_KEY` masih kosong, kita akan men-generate-nya di Langkah 6 dengan `php artisan key:generate`.

5. **Atur Permissions (`775`) untuk `storage/` dan `bootstrap/cache/`:**
   - Di File Manager pada `/home/<username>/apps/lspglobal/`, klik kanan folder `storage` -> **Change Permissions** -> set ke `775` (centang *User* R/W/X, *Group* R/W/X, *World* R/X).
   - Lakukan hal yang sama untuk folder `bootstrap/cache` -> set ke `775`.
   - Untuk memastikan seluruh subfolder di dalamnya juga `775`, jalankan di Terminal (Langkah 6):
     ```bash
     chmod -R 775 /home/<username>/apps/lspglobal/storage /home/<username>/apps/lspglobal/bootstrap/cache
     ```

---

### Langkah 5: Select PHP Version / MultiPHP Manager

> **PERINGATAN VERSI PHP (Sangat Penting):**
> Meskipun banyak panduan cPanel umum menyebut PHP 8.2/8.3, project **LSPglobal** menggunakan **Laravel 13, Symfony 8, dan Filament 5 (`^5.10`)**. File `composer.json` mensyaratkan `"php": "^8.5"` dan `vendor/composer/platform_check.php` memblokir versi di bawah `8.5` dengan error **HTTP 500** (`Your Composer dependencies require a PHP version ">= 8.5.0"`).
>
> **Wajib pilih PHP 8.5** di cPanel. Jangan gunakan PHP 8.2, 8.3, atau 8.4.

1. **MultiPHP Manager** (bila tersedia di cPanel):
   - Buka **MultiPHP Manager**.
   - Centang subdomain `<subdomain-lspglobal>`.
   - Pada dropdown **PHP Version**, pilih **`ea-php85`** -> klik **Apply**.
2. **Select PHP Version** (CloudLinux PHP Selector, bila hosting Anda memakai menu ini):
   - Buka **Select PHP Version**.
   - Pilih **PHP 8.5** sebagai **Current PHP version** -> klik **Apply**.
   - Aktifkan **seluruh ekstensi PHP wajib** untuk Laravel 13, Filament 5, Livewire 4, Spatie Media Library, dan Excel (PhpSpreadsheet/OpenSpout):
     - `bcmath`
     - `ctype`
     - `curl`
     - `dom`
     - `exif`
     - `fileinfo`
     - `filter`
     - `gd` (atau `imagick` jika tersedia, tetap aktifkan `gd`)
     - `hash`
     - `iconv`
     - `intl`
     - `json`
     - `libxml`
     - `mbstring`
     - `mysqli` / `nd_pdo_mysql` / `pdo_mysql` (wajib untuk koneksi MariaDB/MySQL)
     - `opcache` (direkomendasikan untuk performa produksi)
     - `openssl`
     - `pcre`
     - `pdo`
     - `session`
     - `simplexml`
     - `tokenizer`
     - `xml`
     - `xmlreader`
     - `xmlwriter`
     - `zip`
     - `zlib`
3. **MultiPHP INI Editor** (atau tab **Options** di Select PHP Version):
   - Karena `MEDIA_MAX_UPLOAD_KB=102400` (100 MB), sesuaikan limit berikut agar upload media di panel `/admin` tidak gagal:
     - `upload_max_filesize = 100M`
     - `post_max_size = 110M`
     - `memory_limit = 256M` (atau `512M` jika paket hosting mendukung)
     - `max_execution_time = 120`

---

### Langkah 6: Terminal (atau Cron Jobs) — Symlink Storage & Optimasi

1. Buka menu **Terminal** di cPanel. *(Jika menu Terminal tidak tersedia di paket hosting Anda, gunakan menu **Cron Jobs** dengan jadwal sekali jalan seperti `* * * * *` lalu hapus cron job tersebut segera setelah perintah berhasil berjalan.)*

2. Cek versi PHP CLI terlebih dahulu:
   ```bash
   php -v
   ```
   Pastikan output menunjukkan PHP `8.5`. Jika `php -v` di CLI masih versi lama, panggil binary PHP 8.5 cPanel secara eksplisit, misalnya `/opt/cpanel/ea-php85/root/usr/bin/php` atau `/usr/local/bin/ea-php85`.

3. Buat **symlink** dari `storage/app/public` ke Document Root subdomain di `public_html`:
   ```bash
   ln -s /home/<username>/apps/lspglobal/storage/app/public /home/<username>/public_html/<subdomain-lspglobal>/storage
   ```
   Verifikasi hasilnya:
   ```bash
   ls -la /home/<username>/public_html/<subdomain-lspglobal>/storage
   ```
   Output harus menunjukkan symlink mengarah ke `/home/<username>/apps/lspglobal/storage/app/public`.

4. Pastikan permission writable, generate `APP_KEY` (hanya bila `.env` masih kosong), dan jalankan optimasi produksi:
   ```bash
   cd /home/<username>/apps/lspglobal

   # Pastikan permission writable untuk storage dan bootstrap/cache
   chmod -R 775 storage bootstrap/cache

   # Jalankan HANYA jika APP_KEY di .env masih kosong
   php artisan key:generate --force

   # Jalankan HANYA jika database masih kosong (belum import .sql)
   # php artisan migrate --force

   # Cache konfigurasi, event, route, view, dan komponen/ikon Filament
   php artisan optimize
   php artisan filament:optimize
   ```

5. **Cron Jobs (wajib bila mengaktifkan Backup Otomatis ke Google Drive atau queue database)**: tambahkan di **Cron Jobs** (interval *Once Per Minute* `* * * * *`):
   ```bash
   /usr/local/bin/php /home/<username>/apps/lspglobal/artisan schedule:run >> /dev/null 2>&1
   ```
   Jadwal backup otomatis (`routes/console.php`, hanya berjalan jika `GOOGLE_DRIVE_REFRESH_TOKEN` terisi):
   - `01:00` harian: `backup:clean` (retensi 7 harian + 4 mingguan)
   - `01:30` harian: `backup:run --only-db`
   - `02:30` setiap Minggu: `backup:run --only-files`

---

### Langkah 7: SSL/TLS Status (AutoSSL HTTPS)

1. Pastikan DNS A record subdomain `<subdomain-lspglobal>` sudah mengarah ke IP server cPanel dan sudah terpropagasi.
2. Buka menu **SSL/TLS Status** di cPanel.
3. Centang domain/subdomain target Anda pada daftar.
4. Klik tombol **Run AutoSSL**.
5. Tunggu proses validasi selesai (beberapa detik hingga beberapa menit). Jika berhasil, ikon gembok di sebelah subdomain akan berubah menjadi **hijau** (*AutoSSL Domain Validated*).
6. Kembali ke menu **Domains** dan aktifkan toggle **Force HTTPS Redirect** untuk subdomain tersebut agar seluruh traffic `http://` otomatis diarahkan ke `https://`.
7. Pastikan `.env` sudah memakai `APP_URL=https://<subdomain-lspglobal>` dan `SESSION_SECURE_COOKIE=true`, lalu jalankan `php artisan optimize` ulang bila baru saja mengubah `.env`.

---

## 4. Verifikasi Pasca-Deployment & Troubleshooting

### Daftar Periksa Verifikasi

- [ ] Akses `https://<subdomain-lspglobal>/up` -> mengembalikan status sehat (`HTTP 200`).
- [ ] Akses `https://<subdomain-lspglobal>/` -> tampilan publik ter-render rapi dengan CSS Tailwind (`css/public.css`).
- [ ] Akses halaman **Galeri** & **Skema Sertifikasi** -> gambar/media dari `/storage/...` tampil normal (menandakan symlink `ln -s` bekerja) dan filter interaktif Livewire berjalan lancar.
- [ ] Akses `https://<subdomain-lspglobal>/admin` -> halaman login Filament tampil dengan tema (`css/filament/admin/theme.css`), tidak ada asset 404 di DevTools Network.
- [ ] Akses `https://<subdomain-lspglobal>/.env` -> **ditolak / 404** (karena `.env` berada di luar `public_html`).

### Troubleshooting Ringkas

| Gejala | Penyebab Umum | Solusi |
| :--- | :--- | :--- |
| **HTTP 500: `Your Composer dependencies require a PHP version ">= 8.5.0"`** | Subdomain masih memakai PHP di bawah 8.5 di cPanel. | Ubah versi PHP ke **8.5** di **MultiPHP Manager** / **Select PHP Version**. |
| **Gambar di `/storage/...` 404 Not Found** | Symlink `storage` belum dibuat atau target salah. | Hapus `public_html/<subdomain-lspglobal>/storage` bila rusak, lalu jalankan ulang perintah `ln -s` pada Langkah 6. |
| **419 Page Expired saat login `/admin` atau submit form** | `APP_URL` masih `http://` atau `SESSION_SECURE_COOKIE=true` saat diakses via HTTP. | Pastikan akses via `https://`, `APP_URL=https://...`, lalu jalankan `php artisan optimize:clear && php artisan optimize`. |
| **Perubahan `.env` tidak terbaca** | Config sudah ter-cache oleh `php artisan optimize`. | Jalankan `php artisan optimize:clear` lalu `php artisan optimize` di `/home/<username>/apps/lspglobal`. |
| **Error permission / unable to write log or views** | Permission `storage/` atau `bootstrap/cache/` belum `775`. | Jalankan `chmod -R 775 storage bootstrap/cache` di `/home/<username>/apps/lspglobal`. |


---

## Upgrade Paket yang Sudah Terpasang (DB & `.env` yang Sama)

Jika aplikasi sudah berjalan di cPanel dan Anda hanya ingin memperbarui kode/fitur tanpa mengulang setup database maupun `.env`:

1. **Backup Dulu (Wajib):**
   - Jalankan `php artisan backup:run --only-db` di Terminal cPanel (atau klik tombol **Backup Database** di panel admin Filament) sebelum mulai menimpa file.
   - Salin cadangan file `.env` (mis. `cp .env .env.bak`) sebagai pengaman.
2. **Upload & Extract Paket Terbaru:**
   - Upload `lspglobal-app.zip` ke folder aplikasi (`/home/<username>/apps/lspglobal`) lalu **Extract** (pilih *Overwrite*). Karena `.env` dan `storage/logs` tidak ada di dalam ZIP, file `.env` dan file upload di `storage/app/public` Anda **tetap aman**.
   - Upload `lspglobal-public.zip` ke folder webroot (`public_html` atau subfolder domain) lalu **Extract** (pilih *Overwrite*). Pastikan file `index.php` masih mengarah ke folder `apps/lspglobal` yang benar.
3. **Tambahkan Variabel `.env` Baru (Jika Ada):**
   - Bandingkan `.env` lama dengan `.env.production.example` dan tambahkan variabel baru yang belum ada (mis. `TRUSTED_PROXIES`, `TURNSTILE_*`, `GOOGLE_DRIVE_*`). Variabel yang masih kosong aman dibiarkan kosong terlebih dahulu.
4. **Jalankan Migrasi & Refresh Cache:**
   ```bash
   cd /home/<username>/apps/lspglobal
   php artisan migrate --force
   php artisan optimize:clear
   php artisan optimize
   ```

---

## Panduan Setup Keamanan Lengkap (Produksi)

### 1. Cloudflare Dashboard (Free Tier)
1. **DNS Proxy & Email Security:**
   - Arahkan Nameserver domain ke Cloudflare.
   - Set **Proxied (awan oranye)** untuk domain `lsp-global`.
   - Biarkan `MX`, `TXT`, `mail`, `cpanel`, dan `ftp` tetap **DNS Only (awan abu-abu)** untuk mencegah kebocoran IP asli server (*Origin IP Leak*).
   - Pastikan record **SPF**, **DKIM**, dan **DMARC** aktif di DNS Cloudflare.
2. **SSL/TLS:**
   - Pastikan AutoSSL cPanel aktif atau pasang **Cloudflare Origin CA Certificate** (15 tahun) di cPanel → *SSL/TLS*.
   - Set mode SSL/TLS Cloudflare ke **Full (Strict)**, aktifkan **Always Use HTTPS**, **Automatic HTTPS Rewrites**, dan **Minimum TLS 1.2**.
3. **Turnstile:**
   - Masuk *Turnstile → Add widget* (mode *Managed*), daftarkan hostname domain, lalu salin **Site Key** & **Secret Key** ke `.env` (`TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`).
4. **WAF (Managed Rules + Custom Rules):**
   - Aktifkan **Cloudflare Free Managed Ruleset** (*Security → WAF → Managed rules*).
   - Buat Custom Rules (*Security → WAF → Custom rules*):
     - **Rule 1 (Blokir Path Sensitif):** *Block* `/.env`, `/.git`, `/wp-login.php`, `/xmlrpc.php`, `/composer.json`, `/vendor/`.
     - **Rule 2 (Proteksi Admin Luar Negeri):** *Managed Challenge* untuk `/admin/*` jika `Country ne "ID"`.
     - **Rule 3 (Challenge Page Pintu Masuk):** *Interactive Challenge* untuk pengunjung masuk website publik, dengan pengecualian Verified Bots (`not cf.client.bot`) dan `/up`. Atur durasi *Challenge Passage* di *Security → Settings* (1–2 jam).
5. **Rate Limiting & Cache Rules:**
   - **Rate Limiting:** Batasi `POST` ke `/admin/login` dan `/kontak/verifikasi` (mis. `> 10 req / 10 detik` per IP → *Managed Challenge* / *Block*).
   - **Cache Rules:** Bypass cache untuk `/admin/*`, `/livewire/*`, `/up`; Cache statis untuk `/media/profile-video`, `/css/*`, `/js/*`, `/build/*`, `/fonts/*`, `/images/*`.
6. **Bot Fight Mode, Scrape Shield & Notifications:**
   - Aktifkan **Bot Fight Mode**, **Email Address Obfuscation**, **Hotlink Protection**, serta notifikasi email **HTTP DDoS Attack Alerter** & **SSL/TLS Certificate Expiration**.

### 2. Google Drive Backup (Off-site)
1. Di Google Cloud Console, buat project → aktifkan **Google Drive API**.
2. Di **OAuth Consent Screen**, pilih *External* lalu **Publish App ke Production** *(wajib agar refresh token tidak kedaluwarsa setiap 7 hari)*.
3. Buat **OAuth 2.0 Client ID** (*Web application*, redirect URI `https://developers.google.com/oauthplayground`), ambil **Refresh Token** via OAuth Playground (scope `drive.file` atau `drive`).
4. Buat folder backup di Google Drive, catat **Folder ID**, lalu isi `GOOGLE_DRIVE_*` di `.env` dan uji dengan `php artisan backup:run --only-db`.

### 3. Hardening cPanel & Cron Job
- Pastikan folder `apps/lspglobal` berada **di luar `public_html`**.
- Set file permission: folder `755`, file `644`, dan `.env` **`600`** (atau `640`).
- Aktifkan **2FA** di akun cPanel dan Cloudflare, serta pastikan **Imunify360 / ModSecurity** aktif.
- Pastikan Cron Job aktif setiap menit:
  ```bash
  * * * * * php /home/<username>/apps/lspglobal/artisan schedule:run >> /dev/null 2>&1
  ```
