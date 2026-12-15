# Web Profil LSP TIK Global

Aplikasi web profil publik dan Content Management System (CMS) admin untuk **LSP TIK Global** berbasis Laravel 13, Filament 5, Livewire 4, Tailwind CSS, dan MariaDB.

## Prasyarat Lokal

- PHP 8.5 dengan ekstensi `ctype`, `curl`, `dom`, `exif`, `fileinfo`, `filter`, `gd`, `intl`, `mbstring`, `pdo_mysql`, `pdo_sqlite`, `xml`, `zip`
- Composer 2.x
- MariaDB 10.6+ / MySQL 8+ (pengujian PHPUnit default menggunakan SQLite)

## Setup & Pengembangan Lokal

1. Salin konfigurasi contoh dan pasang dependensi PHP:

```bash
cp .env.example .env
composer install
php artisan key:generate
```

2. Sesuaikan koneksi database di `.env`, lalu jalankan migrasi:

```bash
php artisan migrate
```

3. CSS publik dan Filament dikompilasi tanpa Node.js menggunakan binary Tailwind CSS standalone:

```bash
./bin/build-css.sh
```

4. Jalankan server pengembangan lokal:

```bash
php artisan serve
```

## Verifikasi

```bash
./vendor/bin/pint --test
composer validate --strict
php artisan test
```
