# Kajian Kelayakan Static Export Frontend LSP TIK Global dan Pipeline Build/Deploy cPanel

**Tanggal:** 20 November 2026  
**Status:** audit dan perencanaan; **belum ada perubahan source code, konfigurasi produksi, database, DNS, atau deployment**  
**Lingkup:** frontend Next.js, backend Laravel/Filament yang sudah berjalan, dan kemampuan cPanel akun yang sama  
**Dokumen pendamping:** [`docs/claude-technical-planning-prompt.md`](claude-technical-planning-prompt.md)

---

## 1. Ringkasan eksekutif

### 1.1 Putusan

**Static export layak untuk situs publik ini, tetapi tidak layak dilakukan hanya dengan menambahkan `output: "export"`.**

Situs publik LSP TIK Global hampir seluruhnya bersifat baca-saja: konten CMS, katalog skema, direktori TUK/asesor, galeri, mitra, dan alur asesmen diambil dari API lalu dirender menjadi halaman. Interaksi yang tersisa—pencarian, filter, tab, carousel, peta, lightbox, dan form kontak—sudah berjalan di browser. Pola ini cocok untuk static export.

Yang tidak cocok adalah empat kebiasaan request-time yang saat ini melekat di kode:

1. `connection()` dari `next/server` di beberapa modul data.
2. `cache: "no-store"` pada semua fetch konten.
3. `searchParams` di halaman detail skema.
4. `force-dynamic` di halaman admin preview.

Selain itu, ada satu fitur yang secara arsitektur memang dinamis: **preview alur asesmen bertanda tangan** di `/informasi/alur-asesmen/[slug]/preview?expires=...&signature=...`. URL ini tidak bisa dilayani sebagai halaman statis per slug tanpa mengubah cara preview bekerja. Fitur ini bisa dipertahankan dengan menjadikannya **static shell + validasi tanda tangan di API**, bukan dengan menghapusnya.

### 1.2 Bukti spike lokal

Spike dilakukan pada salinan proyek di `/tmp/opencode/static-spike`, bukan di source repository. Node 20.20.2, Next.js 16.4.5.

| Skenario | Hasil |
|---|---|
| `output: "export"` tanpa perubahan lain | Gagal: route preview tidak punya `generateStaticParams()` |
| Setelah route preview dikeluarkan dari spike dan `force-dynamic` dihapus | Gagal: `_not-found` memakai `connection()` |
| Setelah `connection()` dihapus | Gagal: halaman detail skema memakai `await searchParams` |
| Setelah `searchParams` dihapus dari halaman detail | **Berhasil**: 52 halaman, `out/` sekitar 13 MB, 348 file |
| Build dengan API mati, setelah blocker di atas diatasi | **Tetap exit 0**, tetapi halaman berisi fallback kosong; ini risiko paling berbahaya |
| Build dengan API live | Halaman berisi konten nyata, termasuk 39+ halaman detail skema |

Spike membuktikan dua hal sekaligus:

- static export **bisa** menghasilkan situs lengkap;
- tanpa **strict build**, build bisa "sukses" tetapi menerbitkan situs kosong.

### 1.3 Rekomendasi

**Rekomendasi utama:** terapkan static export di cPanel, pertahankan backend Laravel/Filament dan database di tempat sekarang, dan bangun pipeline build/deploy yang seluruhnya berjalan di akun cPanel.

Komponen wajib:

1. Refactor kecil di frontend untuk menghapus request-time API dan `searchParams`.
2. Static shell untuk preview bertanda tangan.
3. Strict build yang gagal jika API tidak tersedia atau konten fallback ikut terbawa.
4. Worker build short-lived yang dipicu cPanel Cron, bukan daemon dan bukan HTTP request Filament.
5. Release directory, build lock, validasi artifact, smoke test, rollback, dan retensi.
6. Verifikasi kemampuan cPanel yang belum terbukti sebelum implementasi produksi.

**Perkiraan usaha:** 6–9 hari kerja untuk implementasi dan cutover yang aman, di luar waktu tunggu konfirmasi provider. Rincian ada di Bagian 15.

### 1.4 Yang tidak direkomendasikan

- Menjalankan Next.js server di cPanel: sudah terbukti tidak ada jalur serving Node (Passenger/LiteSpeed native tidak lengkap).
- GitHub Actions, Vercel, Netlify, VPS build server, atau CI/CD eksternal: bertentangan dengan constraint.
- Menghapus preview atau menonaktifkan fitur demi build: tidak perlu dan tidak boleh.
- Membangun lewat HTTP request Filament: berat, rawan timeout, dan tidak aman.
- Mengandalkan `output: "export"` tanpa strict validation: berisiko menerbitkan halaman fallback kosong.

---

## 2. Ruang lingkup, metode, dan status bukti

### 2.1 Ruang lingkup

**Termasuk:**

- Audit route, rendering, fetch, dan ketergantungan request-time di frontend.
- Audit endpoint API backend yang dikonsumsi frontend.
- Audit kemampuan runtime hosting dari laporan sebelumnya.
- Spike static export lokal.
- Desain pipeline build/deploy cPanel-only.
- Rencana preview, pengujian, rollback, dan acceptance criteria.

**Tidak termasuk:**

- Mengubah source code, konfigurasi produksi, database, DNS, atau menjalankan migrasi/deployment.
- Memindahkan backend, database, atau media.
- Menghapus fitur.
- Menjanjikan kemampuan cPanel yang belum diverifikasi.
- Audit keamanan menyeluruh atau penetration test.

### 2.2 Metode

1. Membaca source frontend dan backend, route, resource, observer, serta test yang relevan.
2. Memeriksa respons API live `https://apibeta.lspglobal.id` secara read-only.
3. Menggunakan laporan runtime Node yang sudah dibuat di `deploy/cpanel-fixed-2026-11-19/LAPORAN-RUNTIME-NODE.md`.
4. Menjalankan build spike di salinan terpisah dengan `output: "export"`.
5. Membedakan fakta, temuan, asumsi, dan pertanyaan provider.

### 2.3 Legenda status

| Label | Arti |
|---|---|
| **Fakta** | Terverifikasi dari kode, respons HTTP, atau laporan runtime. |
| **Temuan** | Kesimpulan analisis dari fakta; dapat berubah jika kode berubah. |
| **Asumsi** | Diperlukan untuk desain, tetapi belum terbukti di akun cPanel. |
| **Belum terverifikasi** | Harus dikonfirmasi provider atau diuji di akun sebelum produksi. |
| **Keputusan** | Arah yang dipilih dalam dokumen ini; belum dieksekusi. |

### 2.4 Batas dokumen

Dokumen ini adalah **kajian dan rencana**, bukan instruksi deploy. Tidak ada perintah destruktif yang dijalankan. Semua path produksi yang belum pasti ditandai sebagai belum terverifikasi.

---

## 3. Arsitektur saat ini dan alur data

### 3.1 Gambaran sistem

```text
Pengunjung
   |
   v
Next.js frontend (beta.lspglobal.id)
   |  fetch JSON saat request (connection + no-store)
   v
Laravel API (apibeta.lspglobal.id)
   |
   +--> MariaDB
   +--> storage/app/public (media)
   |
Filament admin (apibeta.lspglobal.id/admin)
   |
   +--> preview via postMessage / signed API
```

Frontend saat ini **bukan** aplikasi statis. Setiap request halaman membutuhkan proses Next.js untuk mengambil data dari API. Karena hosting tidak bisa menjalankan proses Node, frontend tidak bisa disajikan dalam bentuk sekarang.

### 3.2 Route frontend

| Route | Tipe | Data yang diambil | Catatan |
|---|---|---|---|
| `/` | Server component | landing, public content | Beranda, carousel, skema unggulan, mitra |
| `/tentang-kami` | Server component | about/profile, organization, landing | Profil, visi/misi, sertifikat, struktur |
| `/tentang-kami/struktur-organisasi` | Server component | organization | Halaman noindex |
| `/skema-sertifikasi` | Server component + client browser | public content, landing | Filter/search di client |
| `/skema-sertifikasi/[slug]` | Dynamic server component | public content, landing, `searchParams` | Detail skema, unit, persyaratan, tautan dokumen |
| `/informasi` | Server component | public content, information, processes | Direktori TUK/asesor, peta, alur asesmen |
| `/galeri` | Server component + client browser | public content, landing | Filter tahun, lightbox foto/video |
| `/mitra` | Server component | public content, landing | Grid mitra/TUK |
| `/kontak` | Server component + client form | landing | Form hanya membuat draf `mailto:`/WhatsApp |
| `/admin-preview/[kind]` | Dynamic server shell | tidak fetch | `organization`, `process`, `tuks`; menerima postMessage |
| `/informasi/alur-asesmen/[slug]/preview` | Dynamic server component | signed process API | `expires` + `signature` dari query |
| `/_not-found` | Generated | landing via layout metadata | Belum ada `not-found.tsx` kustom |

### 3.3 Endpoint backend yang dikonsumsi

| Endpoint | Method | Konsumen | Cache/limit |
|---|---|---|---|
| `/api/landing-page` | GET | layout, beranda, banyak halaman | throttle publik |
| `/api/profile-page` | GET | tentang kami | throttle publik |
| `/api/information-page` | GET | informasi | throttle publik |
| `/api/organization` | GET | tentang kami, struktur | `Cache-Control: no-store` |
| `/api/content-directory` | GET | beranda, skema, informasi, galeri, mitra | cache 30 detik, versi cache |
| `/api/processes` | GET | informasi | `no-store` |
| `/api/processes/{slug}` | GET | informasi | `no-store` |
| `/api/processes/{slug}/preview` | GET | preview Filament | signed, `no-store` |

**Fakta:** CORS respons API saat ini mengembalikan `access-control-allow-origin: *`. Ini cukup untuk preview client-side, tetapi perlu ditinjau jika kebijakan keamanan diperketat.

**Fakta:** rate limit publik 600 request/menit per IP (`backend/config/security.php`). Build hanya memanggil beberapa endpoint, jadi tidak mendekati limit.

### 3.4 Alur data saat ini vs static export

**Sekarang:**

```text
request halaman -> Next.js -> API -> render HTML per request
```

**Static export:**

```text
build -> Next.js -> API -> HTML/RSC statis -> disajikan LiteSpeed
```

Konsekuensinya:

- Perubahan CMS **tidak langsung** tampil. Perubahan harus memicu rebuild.
- Semua endpoint harus tersedia saat build.
- Semua halaman yang bergantung pada data harus punya `generateStaticParams` atau parameter yang diketahui.
- Fitur yang membutuhkan request-time harus dipindahkan ke client atau ke backend.

---

## 4. Temuan runtime hosting

### 4.1 Fakta yang sudah terbukti

| Komponen | Hasil | Bukti |
|---|---|---|
| Node.js | 20.20.2 berfungsi | `/opt/alt/alt-nodejs20/root/usr/bin/node` |
| npm | 10.8.2 berfungsi | binary yang sama |
| Node Selector | aktif, versi 8–20 | laporan runtime |
| Aplikasi Node terdaftar | kosong | `node-selector.json` = `{}` |
| `node_wrapper` | gagal exit 127 | `alt-nodejsutils` tidak ada |
| `mod_passenger.so` | tidak ada | pencarian paket/runtime |
| Paket Passenger | tidak ada | `rpm -qa` kosong |
| LiteSpeed `lsnode` native | tidak ada | hanya `lsnode.js`/`lsnodesm.js` |
| Vhost LiteSpeed | root-only | tidak bisa diubah user |
| Backend `apibeta` | 200 | PHP 8.5.13, LiteSpeed |
| Frontend `beta` | 404 pada 20 Nov 2026 | belum ada penyajian frontend |

### 4.2 Kesimpulan runtime

**Temuan:** Node hanya bisa dipakai untuk **build**, bukan untuk **serve**. Tidak ada Passenger, tidak ada binary LiteSpeed Node native, dan konfigurasi vhost tidak dapat diubah dari akun.

**Keputusan:** satu-satunya jalur cPanel-only yang realistis adalah **static export**. Menjalankan Next.js server di akun ini tidak layak.

### 4.3 Kemampuan cPanel yang belum terverifikasi

Ini adalah daftar hal yang **tidak boleh diasumsikan** dan harus diuji sebelum pipeline dianggap siap:

| Kebutuhan | Mengapa penting | Cara verifikasi read-only |
|---|---|---|
| Cron menjalankan PHP CLI | Worker build | `crontab -l`, buat cron uji `php -v` |
| Cron menjalankan Node/npm | Build | cron uji `node -v` dengan `PATH` eksplisit |
| Batas durasi cron | `npm ci` + build | dokumentasi provider; uji build kecil |
| `proc_open`/`exec` tidak diblokir | Laravel `Process` | `php -r 'var_dump(function_exists("proc_open"));'` |
| Git tersedia | Sumber build | `git --version`, `git ls-remote` |
| Outbound ke GitHub | `git fetch` | `git ls-remote https://github.com/...` |
| Outbound ke npm registry | `npm ci` | `curl -I https://registry.npmjs.org` |
| Outbound ke Google Fonts | `next/font/google` | `curl -I https://fonts.googleapis.com` |
| Symlink di docroot | Atomic release | `ln -s`, `readlink`, akses HTTP |
| Atomic rename | Switch release | `mv -T` pada path uji |
| `flock` | Build lock | `flock -n /tmp/test.lock true` |
| Kuota disk/inode | `node_modules` + releases | `df -h`, `quota -s` |
| Tulis ke docroot oleh cron | Deploy | buat file uji di docroot, hapus |
| `.htaccess` mengizinkan `mod_headers`, `mod_expires`, `ErrorDocument` | Header/404/cache | uji di subdomain uji |
| Docroot mengikuti symlink | Switch release | uji dengan file uji |
| Batas CPU/memory | Build Next.js | dokumentasi provider; pantau build |
| Email cron | Notifikasi gagal | konfigurasi alamat email cron |

**Catatan:** fitur yang terlihat di panel cPanel (misalnya "Setup Node.js App") tidak otomatis berarti fitur itu berfungsi. Kasus Node Selector di akun ini adalah contohnya.

---

## 5. Matriks kelayakan per route/fitur

| Route/fitur | Kondisi sekarang | Layak static? | Tindakan | Risiko |
|---|---|---|---|---|
| `/` | Fetch landing + content | **Ya** | Hapus `connection`/`no-store`; build saat publish | Konten telat tampil sampai rebuild |
| `/tentang-kami` | Fetch profile + organization + landing | **Ya** | Sama | Sama |
| `/tentang-kami/struktur-organisasi` | Fetch organization | **Ya** | Sama; tetap noindex | Sama |
| `/skema-sertifikasi` | Fetch content; filter client | **Ya** | Sama | Filter harus tetap berfungsi |
| `/skema-sertifikasi/[slug]` | Fetch content + `searchParams` | **Ya dengan refactor** | `generateStaticParams`; pindahkan back-link ke client | Slug baru butuh rebuild |
| `/informasi` | Fetch content + information + processes | **Ya** | Hapus request-time API | Alur asesmen ikut dibekukan |
| `/galeri` | Fetch content; filter/lightbox client | **Ya** | Sama | Media tetap dari API |
| `/mitra` | Fetch content | **Ya** | Sama | Sama |
| `/kontak` | Fetch landing; form draf | **Ya** | Sama | Tidak ada submit API |
| `/admin-preview/[kind]` | `force-dynamic`, shell postMessage | **Ya** | Hapus `force-dynamic`; `generateStaticParams` 3 kind | Origin harus benar saat build |
| `/informasi/alur-asesmen/[slug]/preview` | Signed URL, fetch server | **Tidak bisa apa adanya** | Static shell + client fetch ke API bertanda tangan | Perlu CORS, shell baru, dan uji expiry |
| 404 | Default Next | **Ya** | Tambah `not-found.tsx` + `ErrorDocument` | Pastikan path `basePath` |
| `sitemap.xml`/`robots.txt` | Belum ada | **Ya** | Tambah metadata route statis | Harus memuat semua slug saat build |
| Pencarian/filter | Client-side | **Ya** | Tidak berubah | Pastikan Suspense |
| Peta TUK | Leaflet client | **Ya** | Tidak berubah | Tile eksternal tetap |
| Video profil | File/media | **Ya** | URL absolut | Tidak ada transcode di static |
| Admin preview | postMessage | **Ya** | Shell statis | CSP `frame-ancestors` |
| Signed preview | Request-time | **Perlu desain ulang** | Client shell | Lihat Bagian 9 |

---

## 6. Temuan kode yang memblokir static export

### 6.1 `connection()` memaksa dynamic rendering

**Fakta:** `connection()` dipakai di:

- `frontend/src/lib/content-api.ts:18`
- `frontend/src/lib/landing.ts:77`
- `frontend/src/lib/assessment-process-api.ts:9,14`

`connection()` memberi tahu Next.js bahwa render harus menunggu request. Ini tidak kompatibel dengan `output: "export"`. Bahkan `_not-found` ikut gagal karena layout memanggil `getLandingContent()` yang memakai `connection()`.

**Perbaikan:** hapus `connection()` dari modul data. Untuk static export, data harus diambil saat build. Jika ada kebutuhan request-time yang sah, pindahkan ke client component.

### 6.2 `cache: "no-store"` mencegah fetch statis

**Fakta:** `cache: "no-store"` dipakai di:

- `frontend/src/lib/organization-api.ts:9`
- `frontend/src/lib/information-api.ts:10`
- `frontend/src/lib/about.ts:23`
- `frontend/src/lib/content-api.ts:21`
- `frontend/src/lib/assessment-process.ts` (fetch proses)
- `frontend/src/lib/landing.ts:81`

Dengan `no-store`, Next.js menandai fetch sebagai dynamic. Pada build export, ini memicu `NEXT_STATIC_GEN_BAILOUT`. Pada spike, error ini **tertangkap** oleh `try/catch` dan build tetap lolos dengan fallback kosong.

**Perbaikan:** gunakan fetch build-time (default cache atau `next: { revalidate: false }`). Untuk konten yang perlu selalu segar, solusinya adalah rebuild, bukan `no-store`.

### 6.3 Fallback menelan kegagalan API

**Fakta:** hampir semua modul data mengembalikan fallback saat API gagal:

| Modul | Fallback |
|---|---|
| `content-api.ts` | `{ unavailable: true, tuks: [], assessors: [], schemes: [], gallery: [] }` |
| `landing.ts` | `defaultLandingContent` |
| `information-api.ts` | `defaultInformationContent` |
| `about.ts` | `fallback` |
| `organization-api.ts` | `{ nodes: [], unavailable: true }` |
| `assessment-process.ts` | `{ process: null, unavailable: true }` |

Di runtime server, fallback ini berguna. Di build static, fallback ini **berbahaya** karena bisa menghasilkan situs yang tampak sukses tetapi kosong.

**Bukti spike:** dengan API diarahkan ke `http://127.0.0.1:9`, build `output: "export"` exit 0, tetapi:

- `out/index.html` berisi konten default, bukan konten CMS;
- `out/skema-sertifikasi/dummy/index.html` berisi "Skema sementara tidak tersedia";
- log build berisi `NEXT_STATIC_GEN_BAILOUT` tetapi tidak menggagalkan build.

**Perbaikan wajib:** mode `BUILD_STRICT=1` yang melempar error (atau validation script yang memeriksa marker fallback) saat build produksi.

### 6.4 `force-dynamic` di admin preview

**Fakta:** `frontend/src/app/admin-preview/[kind]/page.tsx:7` memakai `export const dynamic = 'force-dynamic'`.

Halaman ini sebenarnya hanya shell client yang menerima `postMessage` dari Filament (`frontend/src/components/admin/admin-preview.tsx`, `frontend/src/lib/admin-preview.ts`). Tidak ada fetch server. Jadi `force-dynamic` tidak diperlukan.

**Perbaikan:** hapus `force-dynamic`, tambahkan `generateStaticParams()` untuk `organization`, `process`, `tuks`, dan `dynamicParams = false`.

### 6.5 `searchParams` di halaman detail skema

**Fakta:** `frontend/src/app/skema-sertifikasi/[slug]/page.tsx:15,24,36-39` memakai `await searchParams` untuk menghitung tautan kembali ke daftar dengan filter.

Pada spike dengan API live, build gagal:

```text
Route /skema-sertifikasi/[slug] with `dynamic = "error"` couldn't be rendered statically
because it used `await searchParams`, `searchParams.then`, or similar.
```

**Perbaikan:** pindahkan perhitungan back-link ke client component kecil yang memakai `useSearchParams()` di dalam `<Suspense>`, atau terima kehilangan filter pada back-link (tidak disarankan). Halaman tetap static.

### 6.6 `headers()` tidak berlaku pada export

**Fakta:** `frontend/next.config.ts:12-22` mendefinisikan `headers()`. Next.js memberi peringatan:

```text
Specified "headers" will not automatically work with "output: export".
```

Header keamanan saat ini tidak akan dikirim oleh file statis.

**Perbaikan:** pindahkan header ke `.htaccess` LiteSpeed/Apache:

- `X-Content-Type-Options: nosniff`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy: camera=(), microphone=(), geolocation=()`
- `Content-Security-Policy: object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self' https://apibeta.lspglobal.id`
- `ErrorDocument 404 /404.html`
- cache header untuk `/_next/static`
- blokir dotfile dan source map jika ada

### 6.7 `next/image` belum dioptimalkan untuk export

**Fakta:** `frontend/src/components/public-image.tsx` memakai `next/image` default. `next.config.ts:23-30` hanya mengatur `remotePatterns`.

Static export tidak punya image optimizer server. Tanpa `images.unoptimized: true`, gambar bisa gagal atau memakai loader yang tidak tersedia.

**Perbaikan:** set `images.unoptimized: true`; pertahankan `remotePatterns` untuk validasi build; pastikan `basePath` diterapkan pada aset lokal.

### 6.8 SEO dasar belum lengkap

**Fakta:** belum ada:

- `frontend/src/app/sitemap.ts`
- `frontend/src/app/robots.ts`
- `frontend/src/app/not-found.tsx`
- `metadataBase` di metadata
- canonical/Open Graph yang konsisten

**Perbaikan:** tambahkan metadata route statis, `metadataBase`, canonical, sitemap yang memuat semua slug skema, robots yang mengecualikan admin/preview, dan 404 kustom. Sitemap harus dibangun dari data yang sama dengan halaman; jika API gagal, build harus gagal.

### 6.9 `next/font/google` membutuhkan network saat build

**Fakta:** `frontend/src/app/layout.tsx:4-12` memakai `next/font/google` (Figtree). Next.js mengunduh font saat build.

**Risiko:** jika cPanel memblokir outbound ke Google Fonts, build gagal. Ini belum diuji di akun.

**Mitigasi:** verifikasi outbound; jika diblokir, pindahkan font ke `next/font/local` dengan file font di repository. Ini perubahan kecil dan menghilangkan ketergantungan build pada Google.

### 6.10 Preview bertanda tangan

**Fakta:** `backend/routes/api.php:21` mendaftarkan:

```php
Route::get('/processes/{slug}/preview', [ProcessController::class, 'preview'])
    ->middleware('signed:relative');
```

Filament membuat URL sementara 10 menit di `backend/app/Filament/Resources/Processes/Pages/EditProcess.php:63-65`:

```php
$signed = URL::temporarySignedRoute('api.processes.preview', now()->addMinutes(10), ['slug' => ...], absolute: false);
return rtrim(config('services.frontend.url'), '/').'/informasi/alur-asesmen/'.rawurlencode($slug).'/preview?'.parse_url($signed, PHP_URL_QUERY);
```

Frontend memanggil `getAssessmentPreview()` yang memakai `connection()` dan `fetch` server-side. Tidak ada cara menghasilkan halaman statis untuk setiap kombinasi slug + expires + signature.

**Keputusan:** lihat Bagian 9. Rekomendasi: static shell + client fetch ke API bertanda tangan. Fitur dipertahankan, validasi tetap di backend.

### 6.11 Ringkasan blocker dan biaya

| Blocker | Dampak | Perbaikan | Perkiraan |
|---|---|---|---|
| `connection()` (3 file) | Build gagal | Hapus | 0,5 hari |
| `no-store` (6 file) | Build bailout/fallback | Ganti fetch build-time | 0,5 hari |
| `force-dynamic` | Build gagal | Hapus + params | 0,25 hari |
| `searchParams` | Build gagal | Client back-link | 0,5 hari |
| `headers()` | Header hilang | `.htaccess` | 0,25 hari |
| `next/image` | Gambar rusak | `unoptimized` | 0,1 hari |
| Preview signed | Fitur hilang | Client shell | 1–1,5 hari |
| SEO/404/sitemap | Kualitas turun | Metadata route | 0,5 hari |
| Strict build | Risiko situs kosong | Guard + validator | 1 hari |
| Pipeline | Operasional | Command + cron + release | 2–3 hari |

---

## 7. Analisis fitur yang harus dipertahankan

### 7.1 Konten CMS

Semua konten dari landing, profile, information, organization, content-directory, dan processes akan **dibekukan saat build**. Ini bukan kehilangan fitur, tetapi perubahan perilaku:

- Admin mengubah konten → status "pending build" → cron membangun → situs berubah.
- Perubahan tidak instan. Untuk situs profil dengan frekuensi edit rendah, ini dapat diterima.
- Tombol "Bangun situs" di Filament dan indikator "build terakhir" perlu ditambahkan agar admin tidak bingung.

**Yang harus dipertahankan:** semua field yang saat ini tampil, termasuk:

- identitas, logo, favicon, video, poster;
- hero, tentang, why us, statistik, review, mitra;
- skema: nama, kategori, level, tipe, metode, harga, unit, persyaratan dasar/administratif, thumbnail, registration URL, document URL;
- TUK: nama, kode, kota, provinsi, alamat, map, koordinat, logo, website;
- asesor: nama, sertifikat, bidang;
- galeri: tahun, tanggal, lokasi, deskripsi, foto/video, alt;
- alur asesmen: aktor, tahap, langkah, koneksi, tipe, dokumen, informasi;
- struktur organisasi: hierarki, anggota, jabatan;
- SEO: title, description, canonical, sitemap, robots.

### 7.2 Detail skema

Halaman detail mempertahankan:

- hero dan thumbnail;
- level KKNI, jenis skema, metode, jumlah unit;
- harga dan format;
- tautan pendaftaran eksternal/WhatsApp;
- tautan dokumen skema;
- tab unit kompetensi dan persyaratan;
- back-link ke daftar dengan filter (setelah refactor client).

**Risiko:** slug baru atau skema nonaktif tidak punya halaman sampai build berikutnya. Solusi: build otomatis setelah publish dan retensi halaman lama sampai release baru sukses.

### 7.3 Galeri dan media

- Semua URL media berasal dari API (`https://apibeta.../storage/...`), bukan dari filesystem frontend.
- Static export tidak menyalin media; media tetap di backend.
- Filter tahun, pencarian, lightbox, video, dan navigasi keyboard tetap client-side.
- Jika media dihapus di CMS, URL lama bisa 404 sampai build berikutnya; ini sama dengan perilaku saat ini setelah cache.

### 7.4 Informasi, peta, dan alur

- Direktori TUK/asesor dan peta Leaflet tetap berjalan karena data sudah dibekukan di HTML/RSC.
- Tile peta tetap eksternal (`tile.openstreetmap.org`), perlu CSP `img-src`/`connect-src` jika CSP diperketat. Saat ini CSP tidak membatasi `img-src`, jadi tidak berubah.
- Alur asesmen publik memakai data proses yang dibekukan. Preview memakai shell terpisah.

### 7.5 Navigasi dan pencarian

- Header search dan filter skema/galeri memakai `useSearchParams` di client dan sudah dibungkus `<Suspense>` di halaman yang membutuhkannya.
- Static export menyajikan HTML awal; hidrasi React mengambil alih filter.
- Pastikan tidak ada `useSearchParams` baru di server component.

### 7.6 SEO

Static export justru meningkatkan SEO dan performa:

- HTML lengkap tanpa menunggu API.
- TTFB lebih rendah.
- Bisa di-cache LiteSpeed/CDN.
- Sitemap dan robots statis.
- Canonical dan Open Graph dapat ditambahkan.

Yang hilang: image optimizer Next.js. Mitigasi: `unoptimized`, ukuran gambar yang sudah wajar, atau optimasi di backend/media library.

### 7.7 Admin preview

- `admin-preview/[kind]` adalah shell yang menerima `postMessage`.
- Static shell tetap bisa menerima event dari Filament.
- Tiga kind: `organization`, `process`, `tuks`.
- `ADMIN_PREVIEW_ORIGIN` harus benar saat build karena nilai itu masuk ke bundle dan CSP.
- `trustedPreviewEvent` memeriksa `event.source === parent` dan `event.origin === origin`; ini tetap berlaku.
- Tidak ada data yang di-fetch oleh shell; data dikirim dari Filament.

### 7.8 Preview alur bertanda tangan

Ini satu-satunya fitur yang benar-benar berubah arsitektur. Detail keputusan di Bagian 9.

### 7.9 Form kontak

**Fakta:** `frontend/src/components/contact/contact-form.tsx` hanya membuat draf `mailto:`/WhatsApp; tidak submit ke API. Static export tidak mengubah perilaku ini. Tidak ada kehilangan fitur.

### 7.10 Yang tidak boleh dilakukan

- Menghapus halaman preview dari build.
- Mengganti preview dengan halaman "segera hadir".
- Menonaktifkan pencarian/filter agar build lolos.
- Menghapus halaman skema yang tidak aktif dari daftar publik (memang sudah difilter API).
- Menganggap fallback sebagai konten sah.
- Mengarahkan pengunjung ke API secara langsung untuk seluruh halaman (mengubah arsitektur dan SEO).

---

## 8. Perubahan yang diperlukan

> **Status:** rencana. Belum ada perubahan yang diterapkan ke source.

### 8.1 Perubahan konfigurasi Next.js

`frontend/next.config.ts`:

```ts
// mediaOrigin tetap dihitung dari LANDING_MEDIA_ORIGIN seperti konfigurasi saat ini.
const nextConfig: NextConfig = {
  output: "export",
  trailingSlash: true,
  basePath: process.env.NEXT_PUBLIC_BASE_PATH ?? "",
  images: {
    unoptimized: true,
    remotePatterns: [
      {
        protocol: mediaOrigin.protocol === "https:" ? "https" : "http",
        hostname: mediaOrigin.hostname,
        port: mediaOrigin.port,
        pathname: "/storage/**",
      },
    ],
  },
};
```

Catatan:

- `headers()` dihapus dari config; pindah ke `.htaccess`.
- `basePath` kosong jika deploy di root `beta.lspglobal.id`.
- `trailingSlash: true` menghasilkan `route/index.html`, cocok untuk LiteSpeed.
- `images.unoptimized: true` wajib untuk export.

### 8.2 Perubahan modul data

| File | Perubahan |
|---|---|
| `frontend/src/lib/content-api.ts` | Hapus `connection()` dan `cache: "no-store"`; gunakan fetch build-time; strict throw |
| `frontend/src/lib/landing.ts` | Sama |
| `frontend/src/lib/assessment-process-api.ts` | Hapus `connection()`; untuk publik gunakan build-time; untuk preview pindah ke client |
| `frontend/src/lib/assessment-process.ts` | Hapus `cache: "no-store"` pada fetch publik; strict throw |
| `frontend/src/lib/organization-api.ts` | Hapus `connection()`/`no-store`; strict throw |
| `frontend/src/lib/information-api.ts` | Sama |
| `frontend/src/lib/about.ts` | Sama |

**Pola strict build yang disarankan:**

```ts
async function getJson<T>(url: string): Promise<T> {
  const response = await fetch(url, { signal: AbortSignal.timeout(5000) });
  if (!response.ok) throw new Error(`API ${url} returned ${response.status}`);
  return response.json() as Promise<T>;
}
```

Fallback hanya boleh dipakai saat `process.env.BUILD_STRICT !== "1"`. Untuk build produksi, `BUILD_STRICT=1` harus membuat error menggagalkan build.

Alternatif yang lebih aman: hapus fallback dari jalur build dan buat komponen menampilkan fallback hanya untuk runtime client. Namun karena static export tidak punya runtime server, fallback build tidak diperlukan; error harus terlihat.

### 8.3 Halaman detail skema

- Tambahkan `generateStaticParams()` yang mengambil `schemes` dari `getPublicContent()`.
- Tambahkan `export const dynamicParams = false`.
- Hapus `searchParams` dari server component.
- Buat client component `SchemeBackLink` yang memakai `useSearchParams()` di dalam `<Suspense>` untuk mempertahankan filter kembali.
- Pastikan `notFound()` tetap bekerja untuk slug yang tidak ada. Dengan `dynamicParams = false`, slug yang tidak digenerate akan menjadi 404.

### 8.4 Admin preview

```tsx
export function generateStaticParams() {
  return [{ kind: "organization" }, { kind: "process" }, { kind: "tuks" }];
}
export const dynamicParams = false;
```

Hapus `export const dynamic = "force-dynamic"`.

### 8.5 Preview bertanda tangan

Buat route statis baru, misalnya:

```text
/informasi/alur-asesmen/preview?slug=...&expires=...&signature=...
```

atau pertahankan bentuk URL lama dengan route statis:

```text
/informasi/alur-asesmen/[slug]/preview
```

tetapi dengan `generateStaticParams()` yang hanya menghasilkan satu halaman shell yang membaca `slug` dari path dan `expires`/`signature` dari query. Karena semua slug berbagi shell yang sama, lebih sederhana memakai satu route:

```text
/informasi/alur-asesmen/preview?slug=...
```

Namun mengubah URL akan mengubah tautan Filament. Untuk kompatibilitas, route `[slug]/preview` bisa dipertahankan dengan `generateStaticParams` yang mengembalikan semua slug aktif, lalu shell client membaca `useParams()` dan `useSearchParams()`. Ini menghasilkan satu file HTML per slug, tetapi isinya sama; tidak masalah untuk 39+ halaman. Alternatif yang lebih hemat adalah satu route shell dan ubah generator tautan Filament. Rekomendasi: **satu route shell** dan sesuaikan tautan Filament, karena signed URL tidak perlu per-slug statis.

Karena keputusan ini menyentuh backend, lihat Bagian 9 dan prompt Claude.

### 8.6 SEO dan 404

Tambahkan:

- `frontend/src/app/sitemap.ts` — daftar route statis + semua slug skema.
- `frontend/src/app/robots.ts` — allow publik, disallow `/admin-preview/`, `/informasi/alur-asesmen/preview`, dan path preview.
- `frontend/src/app/not-found.tsx` — 404 dengan navigasi.
- `metadataBase` di `layout.tsx` atau metadata root.
- canonical dan Open Graph di halaman utama/detail.
- `ErrorDocument 404 /404.html` di `.htaccess`.

### 8.7 `.htaccess`

Contoh minimum (sesuaikan dengan `basePath` dan origin admin):

```apache
ErrorDocument 404 /404.html

<IfModule mod_headers.c>
  Header always set X-Content-Type-Options "nosniff"
  Header always set Referrer-Policy "strict-origin-when-cross-origin"
  Header always set Permissions-Policy "camera=(), microphone=(), geolocation=()"
  Header always set Content-Security-Policy "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self' https://apibeta.lspglobal.id"
</IfModule>

<IfModule mod_expires.c>
  ExpiresActive On
  ExpiresByType text/html "access plus 0 seconds"
  ExpiresByType text/css "access plus 1 year"
  ExpiresByType application/javascript "access plus 1 year"
  ExpiresByType image/png "access plus 1 year"
  ExpiresByType image/jpeg "access plus 1 year"
  ExpiresByType image/svg+xml "access plus 1 year"
  ExpiresByType font/woff2 "access plus 1 year"
</IfModule>

<FilesMatch "(^\.|\.map$|\.env|composer\.(json|lock)|package(-lock)?\.json)">
  Require all denied
</FilesMatch>
```

Catatan:

- Jangan menaruh `Header` di dalam `<IfModule>` yang tidak tersedia tanpa fallback; uji di subdomain.
- `frame-ancestors` harus mengizinkan origin Filament. Jika admin memakai origin lain, ganti.
- Jangan menambahkan `script-src` ketat tanpa menguji inline bootstrap Next.js; CSP saat ini sengaja tidak membatasi `script-src`.
- Cache HTML `0` agar publish baru langsung terlihat; aset ber-hash boleh `immutable`.

### 8.8 Environment build

Contoh:

```dotenv
LANDING_API_URL=https://apibeta.lspglobal.id/api/landing-page
PROFILE_API_URL=https://apibeta.lspglobal.id/api/profile-page
ORGANIZATION_API_URL=https://apibeta.lspglobal.id/api/organization
CONTENT_API_URL=https://apibeta.lspglobal.id/api/content-directory
INFORMATION_API_URL=https://apibeta.lspglobal.id/api/information-page
PROCESSES_API_URL=https://apibeta.lspglobal.id/api/processes
ADMIN_PREVIEW_ORIGIN=https://apibeta.lspglobal.id
LANDING_MEDIA_ORIGIN=https://apibeta.lspglobal.id
NEXT_PUBLIC_MAP_TILE_URL=https://tile.openstreetmap.org/{z}/{x}/{y}.png
NEXT_PUBLIC_MAP_ATTRIBUTION='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
BUILD_STRICT=1
```

Untuk preview client-side, tambahkan origin API yang dapat diakses browser:

```dotenv
NEXT_PUBLIC_API_ORIGIN=https://apibeta.lspglobal.id
```

Jangan menaruh secret di `NEXT_PUBLIC_*`.

### 8.9 Validasi build

Buat `scripts/validate-export.mjs` (atau command Laravel) yang memeriksa:

1. `out/index.html` ada dan berisi title/identitas yang diharapkan.
2. `out/404.html` ada.
3. Jumlah `index.html` sesuai perkiraan: minimal 13 halaman non-skema (termasuk 404, `_not-found`, dan admin preview) + jumlah skema aktif.
4. Setiap slug dari API punya `out/skema-sertifikasi/<slug>/index.html`.
5. Tidak ada string `127.0.0.1`, `localhost`, `frontend.example.com`, `backend.example.com`.
6. Tidak ada marker fallback: `sementara tidak tersedia`, `belum dapat dimuat`, `Unable to load`.
7. Tidak ada `NEXT_STATIC_GEN_BAILOUT` di log build.
8. Semua aset `_next/static` yang direferensikan ada.
9. `build-manifest.json` cocok dengan commit dan waktu build.
10. Tidak ada `.map`, `.env`, atau file source di `out`.

---

## 9. Keputusan arsitektur preview

### 9.1 Opsi

| Opsi | Cara kerja | Kelebihan | Kekurangan | Putusan |
|---|---|---|---|---|
| A. Laravel/Blade preview | Backend merender preview sendiri | Tidak perlu CORS; signed URL natural | Duplikasi UI React; sulit menjaga tampilan | Tidak dipilih |
| B. Static shell + client fetch | HTML statis membaca query, fetch API signed | Mempertahankan komponen React; tidak ada server Node; signature tetap divalidasi backend | Perlu CORS; shell baru; data fetch di browser | **Dipilih** |
| C. Pre-generate semua slug tanpa signature | Build semua halaman preview | Sederhana | Membocorkan konten nonaktif; tidak menghormati expiry | Ditolak |
| D. Node runtime khusus preview | Jalankan Next server | Tidak perlu refactor preview | Mustahil di hosting ini; melanggar constraint | Ditolak |

### 9.2 Desain opsi B

**Alur:**

1. Filament membuat signed URL 10 menit ke API `processes/{slug}/preview`.
2. Filament membuka halaman frontend statis, misalnya:

   ```text
   https://beta.lspglobal.id/informasi/alur-asesmen/preview?slug=...&expires=...&signature=...
   ```

3. Halaman statis adalah client component yang membaca `slug`, `expires`, `signature` dari query.
4. Client fetch ke:

   ```text
   https://apibeta.lspglobal.id/api/processes/{slug}/preview?expires=...&signature=...
   ```

5. Backend tetap memvalidasi signature dan expiry. Tidak ada perubahan pada logika keamanan.
6. Jika valid, `parseAssessmentProcess()` merender `AssessmentProcessView` dengan `preview`.
7. Jika tidak valid/kedaluwarsa, tampilkan pesan `preview_unavailable` yang sudah ada.
8. Halaman `noindex`, `no-store`, dan `Referrer-Policy: no-referrer`.

**Perubahan yang diperlukan:**

- Frontend: satu route shell + client component. Tidak memakai `connection()`.
- Frontend: `NEXT_PUBLIC_API_ORIGIN` untuk base URL API di browser.
- Frontend: `trustedPreviewEvent` tidak berubah untuk admin preview; preview alur ini tidak memakai postMessage.
- Backend: generator URL di `EditProcess.php` diubah ke route shell baru.
- Backend: CORS harus mengizinkan `https://beta.lspglobal.id`. Saat ini `*`, jadi secara teknis sudah bisa; untuk produksi, pertimbangkan allowlist.
- Backend: tidak perlu endpoint baru; endpoint signed yang ada dipakai.
- `.htaccess`: CSP `connect-src` harus mengizinkan `https://apibeta.lspglobal.id` jika CSP diperketat. Saat ini CSP tidak membatasi `connect-src`, tetapi fetch tetap mengikuti CORS.

### 9.3 Keamanan preview

- Signature tetap 10 menit dan divalidasi server.
- Data nonaktif hanya keluar jika signature valid.
- Jangan menaruh signature di log atau analytics.
- Jangan meng-cache respons preview (`no-store`).
- `noindex, nofollow`.
- Rate limit 600/menit sudah berlaku.
- Jika ingin lebih ketat, gunakan `Referrer-Policy: no-referrer` pada route preview.

### 9.4 Acceptance preview

- Signed URL valid menampilkan alur lengkap, termasuk konten nonaktif.
- URL kedaluwarsa menampilkan pesan yang ramah, bukan error mentah.
- Signature salah/terpotong menampilkan pesan yang sama.
- Halaman tidak dapat diindeks.
- Tidak ada request ke `127.0.0.1` atau server Node.
- CORS tidak memblokir browser.
- Preview admin `organization`/`process`/`tuks` tetap bekerja via postMessage.

---

## 10. Desain pipeline cPanel-only

### 10.1 Prinsip

1. **Tidak ada CI/CD eksternal.** GitHub hanya sumber kode.
2. **Tidak ada daemon.** Worker adalah perintah pendek yang dipicu cron.
3. **Tidak ada build lewat HTTP.** Filament hanya menandai permintaan build.
4. **Satu build pada satu waktu.** Lock wajib.
5. **Release immutable.** Build baru ke direktori baru; jangan menimpa langsung.
6. **Gagal aman.** Jika build/validasi/smoke gagal, release lama tetap aktif.
7. **Bisa di-rollback.** Minimal satu release sebelumnya disimpan.
8. **Sederhana.** Tidak perlu Docker, Kubernetes, Redis, atau message broker.

### 10.2 Diagram alur

```text
Admin edit konten
      |
      v
Filament action / observer
      |
      v
frontend_builds (pending)  <--- coalescing
      |
      v
cPanel Cron (*/5 menit)
      |
      v
php artisan frontend:build --once
      |
      +--> flock / Cache::lock
      +--> update source (git pull atau source upload)
      +--> npm ci (cache jika ada)
      +--> npm run build (BUILD_STRICT=1)
      +--> validate-export
      +--> release dir + manifest
      +--> switch symlink / rsync
      +--> smoke test
      +--> success / failed + log
      |
      v
beta.lspglobal.id (LiteSpeed, static)
```

### 10.3 Trigger dan coalescing

**Sumber trigger:**

- Aksi manual "Bangun situs" di Filament.
- Observer `ContentDirectoryObserver` setelah commit, untuk perubahan model konten.
- Perubahan media/galeri.
- Perubahan halaman `SitePage`, profil, informasi.
- Perubahan proses/alur.

**Jangan** memicu build langsung di request Filament. Cukup tulis satu baris status:

```text
frontend_builds:
  id, status, requested_at, started_at, finished_at,
  source_ref, release_path, manifest_path, log_path,
  error_message, requested_by
```

Aturan:

- Jika sudah ada `pending` atau `running`, jangan buat baris baru; perbarui `requested_at`.
- Saat build selesai, jika ada perubahan baru selama build, status kembali `pending` untuk cron berikutnya.
- Build manual `--force` boleh mengabaikan `pending`, tetapi tetap menghormati lock.

**Alternatif lebih sederhana:** satu baris `frontend_build_state` + cache key. Namun tabel lebih mudah diaudit dan ditampilkan di Filament. Pilih tabel jika ingin status yang tahan cache clear.

### 10.4 Sumber kode

Dua mode, pilih setelah verifikasi provider:

**Mode A — Git (disarankan jika tersedia):**

```text
$HOME/lsp-global/source/  (clone repo)
$HOME/lsp-global/releases/
$HOME/lsp-global/current -> releases/<id>
```

Cron/worker:

```bash
git -C "$SOURCE_DIR" fetch --depth 1 origin main
git -C "$SOURCE_DIR" reset --hard "origin/main"
```

`reset --hard` hanya menyentuh source clone, bukan produksi. Jika Git tidak tersedia, gunakan Mode B.

**Mode B — source upload/SFTP:**

```text
$HOME/lsp-global/source/  (diisi manual via File Manager/SFTP)
```

Worker build dari source tersebut. GitHub tetap sumber, tetapi tidak dieksekusi.

**Jangan** menjalankan `git pull` di docroot.

### 10.5 Build

Contoh environment:

```bash
export PATH="/opt/alt/alt-nodejs20/root/usr/bin:$PATH"
export NEXT_TELEMETRY_DISABLED=1
export NODE_ENV=production
export BUILD_STRICT=1
export NODE_OPTIONS="--max-old-space-size=768"
```

Langkah:

```bash
cd "$SOURCE_DIR/frontend"
npm ci --no-audit --no-fund
npm run build
```

Jika `npm ci` terlalu lambat/berisiko, simpan cache `node_modules` dan gunakan `npm ci --offline` atau `npm install --prefer-offline`. Verifikasi dulu bahwa cache aman dan tidak mencampur versi.

**Jangan** memakai `npm install --production`; build butuh devDependencies (TypeScript, Tailwind, ESLint config).

### 10.6 Validasi

Sebelum release:

1. Cek exit code build.
2. Cek log tidak mengandung `NEXT_STATIC_GEN_BAILOUT`, `Unable to load`, `ECONNREFUSED`.
3. Jalankan `validate-export`.
4. Cek jumlah halaman dan slug.
5. Cek tidak ada fallback marker.
6. Cek aset dan manifest.
7. Cek ukuran `out` wajar (misalnya 10–30 MB).
8. Cek `404.html`.

Jika salah satu gagal: **jangan switch**.

### 10.7 Release dan switch

**Struktur:**

```text
$HOME/lsp-global/
  source/
  builds/20261120T081500Z-a1b2c3/
  releases/20261120T081500Z-a1b2c3/
    out/
    build-manifest.json
  current -> releases/20261120T081500Z-a1b2c3
  previous -> releases/20261119T...
  logs/
  locks/
```

**Opsi A — symlink (disarankan jika didukung):**

```bash
ln -sfn "$RELEASE_DIR" "$HOME/lsp-global/current.new"
mv -Tf "$HOME/lsp-global/current.new" "$HOME/lsp-global/current"
```

Docroot `beta.lspglobal.id` diarahkan ke `$HOME/lsp-global/current/out`, atau docroot adalah symlink ke sana. Ini atomik dan rollback cepat.

**Opsi B — rsync (fallback):**

```bash
rsync -a --delete --exclude='.htaccess' "$RELEASE_DIR/out/" "$DOCROOT/"
```

Ini tidak atomik. Untuk situs kecil, downtime/inkonsistensi biasanya singkat, tetapi tidak ideal. Simpan backup `.htaccess` dan file penting.

**Jangan** menghapus docroot sebelum release baru siap.

### 10.8 Smoke test

Setelah switch:

```bash
curl -fsS https://beta.lspglobal.id/ >/dev/null
curl -fsS https://beta.lspglobal.id/skema-sertifikasi/ >/dev/null
curl -fsS https://beta.lspglobal.id/informasi/ >/dev/null
curl -fsS https://beta.lspglobal.id/admin-preview/organization/ >/dev/null
```

Cek juga:

- title halaman mengandung "LSP TIK Global";
- tidak ada fallback marker;
- satu aset CSS/JS mengembalikan 200;
- halaman slug yang baru dibangun 200;
- 404 mengembalikan halaman kustom;
- header keamanan ada.

Jika gagal: rollback ke `previous`, catat error, kirim notifikasi.

### 10.9 Rollback

**Symlink:**

```bash
ln -sfn "$PREVIOUS_RELEASE" "$HOME/lsp-global/current.new"
mv -Tf "$HOME/lsp-global/current.new" "$HOME/lsp-global/current"
```

**Rsync:**

- Simpan salinan release sebelumnya.
- `rsync -a --delete` dari release sebelumnya.
- Verifikasi smoke.

Rollback harus < 2 menit dan tidak memerlukan build ulang.

### 10.10 Retensi dan cleanup

- Simpan 3–5 release terakhir.
- Hapus build temp setelah release sukses.
- Hapus release lebih lama dari 30 hari, kecuali release yang ditandai.
- Log build 30–90 hari.
- Jangan hapus `node_modules` cache jika mempercepat build dan kuota cukup.
- Cek inode; `node_modules` bisa puluhan ribu file.

### 10.11 Notifikasi

- Status build tampil di Filament (waktu, status, log link).
- Opsional: email via Laravel Mail. Saat ini `MAIL_MAILER=log` di contoh produksi, jadi email tidak terkirim. Jangan mengandalkan email tanpa konfigurasi.
- Cron cPanel bisa mengirim email output; verifikasi.
- Notifikasi minimal: build gagal, smoke gagal, rollback.

### 10.12 Keamanan pipeline

- Command build tidak diekspos sebagai route HTTP.
- Hanya admin Filament yang bisa memicu.
- Source dan `.env` di luar docroot.
- `.env` permission 600.
- Jangan menaruh `NEXT_PUBLIC_*` berisi secret.
- Jangan menaruh `node_modules`, `.git`, `builds`, `logs` di docroot.
- Validasi artifact tidak mengandung `.map`/source.
- Lock file mencegah dua build.
- Timeout build (misalnya 15 menit) dan kill process group jika melebihi.
- Batasi akses ke `storage/logs`.

### 10.13 Kegagalan yang harus ditangani

| Kegagalan | Perilaku |
|---|---|
| API mati saat build | Build gagal; release lama tetap |
| API mengembalikan data kosong | Validator gagal; release lama tetap |
| `npm ci` gagal | Build gagal; log |
| Disk penuh | Build gagal; alert |
| Cron tidak jalan | Status pending; alert dari monitoring |
| Dua trigger bersamaan | Satu build, satu menunggu |
| Switch symlink gagal | Jangan hapus release lama; fallback rsync/manual |
| Smoke gagal | Rollback otomatis |
| Preview CORS gagal | Preview gagal, situs publik tetap |
| Font download gagal | Build gagal; mitigasi font lokal |

---

## 11. Kontrak data, perintah, dan struktur direktori

### 11.1 Tabel `frontend_builds` (usulan, belum dibuat)

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint | PK |
| `status` | string | `pending`, `running`, `success`, `failed` |
| `requested_at` | timestamp | Waktu trigger |
| `started_at` | timestamp nullable | Saat worker mulai |
| `finished_at` | timestamp nullable | Selesai |
| `requested_by` | foreignId nullable | User Filament |
| `source_ref` | string nullable | Commit SHA/tag |
| `release_path` | string nullable | Path release |
| `manifest_path` | string nullable | Path manifest |
| `log_path` | string nullable | Path log |
| `error_message` | text nullable | Ringkasan error |
| `created_at`/`updated_at` | timestamp | Standar |

Index: `status`, `requested_at`.

### 11.2 Command `frontend:build` (usulan)

```text
php artisan frontend:build --once
php artisan frontend:build --once --force
```

Perilaku:

1. Ambil lock `frontend-build` (TTL 20 menit).
2. Jika tidak `--force`, cek `pending`; jika tidak ada, exit 0.
3. Tandai `running`.
4. Update source.
5. Jalankan `npm ci`.
6. Jalankan `npm run build` dengan `BUILD_STRICT=1`.
7. Jalankan validator.
8. Buat release + manifest.
9. Switch.
10. Smoke.
11. Tandai `success`, atau rollback + `failed`.
12. Tulis log.

### 11.3 Cron

Contoh (path harus disesuaikan setelah verifikasi):

```cron
*/5 * * * * cd /home/USER/lsp-global/backend && /usr/local/bin/php artisan frontend:build --once >> /home/USER/lsp-global/logs/cron-build.log 2>&1
```

Catatan:

- Jangan memakai `* * * * *` jika build bisa > 1 menit; lock mencegah tumpang tindih, tetapi cron tetap menumpuk. `*/5` lebih aman.
- Jika provider membatasi durasi cron, gunakan `nohup`/`setsid` dengan hati-hati, atau minta batas lebih tinggi. Jangan membuat daemon permanen.
- Verifikasi path PHP (`which php`) dan Node.
- Jangan mengandalkan `node` dari `.bashrc`; cron tidak memuat shell interaktif.

### 11.4 Struktur direktori yang disarankan

```text
$HOME/lsp-global/
  source/                 # clone/upload, di luar docroot
  builds/                 # build sementara
  releases/               # release immutable
  current -> releases/... # symlink
  previous -> releases/... # symlink (opsional)
  logs/
  locks/
  backend/                # Laravel yang sudah ada
  public_html/
    beta.lspglobal.id/    # docroot statis
```

**Jangan** menaruh `source`, `builds`, `releases`, `logs`, `node_modules`, `.env` di docroot.

### 11.5 Build manifest

Contoh:

```json
{
  "built_at": "2026-11-20T08:15:00Z",
  "source_ref": "a1b2c3d",
  "node": "20.20.2",
  "next": "16.4.5",
  "pages": 52,
  "schemes": 40,
  "content_version": "2026-11-20T08:00:00Z",
  "artifact_sha256": "..."
}
```

Manifest membantu audit, rollback, dan verifikasi bahwa situs yang live sesuai build.

### 11.6 Environment worker

- `PATH` eksplisit ke Node 20.
- `NODE_OPTIONS=--max-old-space-size=768` (sesuaikan dengan batas hosting).
- `NEXT_TELEMETRY_DISABLED=1`.
- `BUILD_STRICT=1`.
- `TZ=UTC` untuk konsistensi.
- Jangan menaruh `APP_KEY` backend di environment frontend.

---

## 12. Runbook operasional

### 12.1 Deploy pertama

1. Verifikasi semua pertanyaan provider di Bagian 14.
2. Siapkan source di `$HOME/lsp-global/source`.
3. Siapkan `.env.production`.
4. Jalankan `npm ci` dan build manual sekali.
5. Jalankan validator.
6. Buat release pertama.
7. Arahkan docroot/symlink.
8. Smoke test.
9. Aktifkan cron.
10. Uji trigger dari Filament.

### 12.2 Publish normal

1. Admin menyimpan perubahan.
2. Status menjadi `pending`.
3. Cron berikutnya menjalankan build.
4. Validasi + release + smoke.
5. Status `success`; situs baru live.
6. Jika gagal, status `failed`; release lama tetap.

### 12.3 Build gagal

1. Buka log `logs/frontend-build-*.log`.
2. Cek API, disk, Node, npm, dan marker fallback.
3. Perbaiki penyebab.
4. Trigger manual `--force`.
5. Jangan menimpa release lama sebelum sukses.

### 12.4 Rollback

1. Pilih release sebelumnya.
2. Switch symlink/rsync.
3. Smoke test.
4. Catat alasan rollback.
5. Perbaiki build berikutnya.

### 12.5 Keadaan darurat

- Jika situs down karena release baru: rollback.
- Jika cron tidak berjalan: build manual via Terminal cPanel.
- Jika disk penuh: hapus release lama dan build temp, lalu build ulang.
- Jika API down: jangan build; situs lama tetap tampil.

### 12.6 Log dan audit

- Log build per run.
- Log cron.
- Status di Filament.
- Manifest per release.
- Simpan bukti smoke test.

---

## 13. Pengujian manual dan acceptance criteria

### 13.1 Gate otomatis sebelum release

| Gate | Kriteria |
|---|---|
| Build exit code | 0 |
| Log bersih | Tidak ada `NEXT_STATIC_GEN_BAILOUT`, `Unable to load`, `ECONNREFUSED` |
| Halaman inti | `index.html`, `404.html`, `skema-sertifikasi/index.html`, `informasi/index.html` ada |
| Slug | Semua slug aktif punya halaman |
| Fallback | Tidak ada marker fallback |
| URL lokal | Tidak ada `127.0.0.1`/`localhost` |
| Aset | Semua `_next/static` yang direferensikan ada |
| Ukuran | 10–30 MB (sesuaikan) |
| Manifest | Ada dan cocok |
| Smoke | 5 URL utama 200 |
| Header | Header keamanan ada |
| 404 | Halaman kustom 200/404 benar |

### 13.2 Tabel pengujian manual

| ID | Area | Langkah | Hasil yang diharapkan |
|---|---|---|---|
| T01 | Beranda | Buka `/` | Hero, statistik, skema unggulan, review, mitra, footer tampil |
| T02 | Beranda | Klik menu dan carousel | Navigasi, keyboard, reduced motion bekerja |
| T03 | Tentang Kami | Buka `/tentang-kami` | Profil, visi/misi, sertifikat, struktur tampil |
| T04 | Struktur | Buka `/tentang-kami/struktur-organisasi` | Hierarki benar; noindex |
| T05 | Skema | Buka `/skema-sertifikasi` | Daftar skema tampil |
| T06 | Skema | Cari/filter kategori/metode/level | Hasil berubah; URL query tetap |
| T07 | Skema | Buka detail dari hasil filter | Detail tampil; back-link mempertahankan filter |
| T08 | Skema | Buka slug tidak ada | 404 kustom, bukan error mentah |
| T09 | Skema | Cek unit, harga, persyaratan, tautan | Semua data sesuai CMS |
| T10 | Informasi | Buka `/informasi` | Direktori TUK/asesor, peta, alur tampil |
| T11 | Informasi | Cari/filter TUK/asesor | Hasil benar; peta menampilkan marker |
| T12 | Informasi | Pilih TUK tanpa koordinat | Tidak error; pesan/fallback sesuai |
| T13 | Alur | Buka tab/tahap alur | Diagram dan daftar tampil; keyboard |
| T14 | Galeri | Buka `/galeri` | Album/foto/video tampil |
| T15 | Galeri | Filter tahun, buka lightbox, Escape | Navigasi dan tutup bekerja |
| T16 | Mitra | Buka `/mitra` | Grid mitra tampil; tautan benar |
| T17 | Kontak | Buka `/kontak`, isi form | Draf email/WhatsApp terbentuk; tidak ada submit API |
| T18 | Kontak | Validasi field kosong/salah | Pesan validasi jelas |
| T19 | Admin preview | Buka `/admin-preview/organization` | Shell memuat; menerima postMessage |
| T20 | Admin preview | Ulangi `process`, `tuks` | Data preview tampil; origin benar |
| T21 | Signed preview | Buka URL signed valid | Alur lengkap termasuk konten nonaktif |
| T22 | Signed preview | Buka URL kedaluwarsa/salah | Pesan `preview_unavailable` |
| T23 | Signed preview | Cek network | Fetch ke API, bukan `127.0.0.1` |
| T24 | 404 | Buka URL acak | Halaman 404 kustom |
| T25 | SEO | Cek `<title>`, description, canonical | Benar per halaman |
| T26 | SEO | Buka `/sitemap.xml`, `/robots.txt` | Valid; admin/preview dikecualikan |
| T27 | Header | Cek response headers | `nosniff`, referrer, permissions, CSP |
| T28 | Cache | Reload halaman setelah publish | HTML baru; aset ber-hash cache |
| T29 | Mobile | Uji 320/375/768/1440 | Tidak overflow; navigasi bekerja |
| T30 | A11y | Tab, Enter, Escape, focus visible | Fokus terlihat; urutan logis |
| T31 | Gambar | Cek gambar lokal/remote | Tidak ada broken image; alt benar |
| T32 | Video | Putar video profil | Play/pause/seek; fallback jika gagal |
| T33 | Pipeline | Trigger build dari Filament | Status pending lalu success |
| T34 | Pipeline | Trigger dua kali bersamaan | Hanya satu build |
| T35 | Pipeline | Matikan API saat build | Build gagal; situs lama tetap |
| T36 | Pipeline | Rusak satu halaman | Validator gagal; tidak switch |
| T37 | Pipeline | Rollback | Situs kembali ke release sebelumnya |
| T38 | Pipeline | Disk penuh simulasi | Build gagal dengan pesan jelas |
| T39 | Pipeline | Cron tidak jalan | Status pending; alert |
| T40 | Pipeline | Build sukses | Manifest cocok; smoke lulus |

### 13.3 Acceptance criteria

1. **Tidak ada regresi fitur publik.** Semua route dan interaksi di tabel T01–T32 lulus.
2. **Preview dipertahankan.** Signed preview valid, kedaluwarsa, dan salah signature berperilaku benar.
3. **Static murni.** Tidak ada proses Node yang melayani request; tidak ada `127.0.0.1` di artifact.
4. **Build ketat.** API mati atau data kosong menggagalkan build; tidak ada fallback yang diterbitkan.
5. **Release aman.** Build gagal tidak mengubah situs live; rollback < 2 menit.
6. **Konkurensi.** Hanya satu build pada satu waktu; trigger berulang digabung.
7. **Observability.** Status build, log, manifest, dan smoke result tersedia.
8. **SEO.** Sitemap, robots, canonical, 404, dan metadata benar.
9. **Header.** Header keamanan dan cache sesuai.
10. **Dokumentasi.** Runbook, path aktual, dan hasil verifikasi provider tercatat.

### 13.4 Yang tidak boleh dianggap lulus

- Build exit 0 tanpa memeriksa isi halaman.
- Halaman 200 tetapi berisi fallback.
- Preview tampil tetapi signature tidak divalidasi.
- Situs tampil tetapi cron build tidak pernah diuji.
- Rollback hanya di atas kertas.
- cPanel capability hanya dari feature flag.

---

## 14. Risiko, asumsi, dan pertanyaan provider

### 14.1 Register risiko

| Risiko | Peluang | Dampak | Mitigasi |
|---|---|---|---|
| Build sukses tetapi konten kosong | Tinggi | Tinggi | `BUILD_STRICT=1` + validator + marker check |
| API tidak tersedia saat build | Sedang | Tinggi | Build gagal, release lama tetap; retry |
| Konten telat tampil | Tinggi | Rendah/Sedang | Build otomatis + status di Filament |
| Preview CORS gagal | Sedang | Sedang | Uji CORS; allowlist; fallback pesan |
| Symlink docroot tidak didukung | Sedang | Tinggi | Fallback rsync; minta provider |
| Cron tidak bisa Node/npm | Sedang | Tinggi | Verifikasi; minta provider; alternatif build manual |
| Batas durasi cron | Sedang | Sedang | `*/5`, cache node_modules, build cepat |
| Disk/inode penuh | Sedang | Tinggi | Retensi, monitoring, quota |
| `next/font` butuh network | Sedang | Sedang | Font lokal |
| `npm ci` butuh registry | Sedang | Tinggi | Cache/offline; minta provider |
| Header `.htaccess` tidak berlaku | Rendah | Sedang | Uji; fallback server config |
| Origin admin berubah | Rendah | Sedang | Build ulang; env |
| Signed URL bocor | Rendah | Sedang | Expiry 10 menit, noindex, no-referrer |
| Halaman slug lama tetap live | Sedang | Rendah | Build setelah unpublish; purge |
| Rollback tidak diuji | Sedang | Tinggi | Drill rollback |

### 14.2 Asumsi

- Backend, database, dan media tetap di cPanel.
- Frontend static ditempatkan di `beta.lspglobal.id`.
- API dapat diakses publik dari server build.
- Node 20.20.2 tetap tersedia.
- cPanel mengizinkan cron menjalankan PHP CLI.
- Admin Filament tetap di `apibeta.lspglobal.id`.
- Tidak ada kebutuhan request-time lain selain preview.
- Tidak ada analytics/server-side tracking yang membutuhkan Node.
- Frekuensi publish cukup rendah sehingga build penuh dapat diterima.

Jika salah satu asumsi tidak berlaku, desain perlu ditinjau.

### 14.3 Pertanyaan ke provider (wajib sebelum implementasi)

**Prioritas 1 — blocker pipeline:**

1. Apakah cron job dapat menjalankan PHP CLI dan Node/npm? Berapa batas durasi dan CPU/memory?
2. Apakah `proc_open`/`exec` diizinkan untuk user?
3. Apakah Git tersedia dan dapat melakukan `fetch` ke GitHub?
4. Apakah server dapat mengakses `registry.npmjs.org` dan `fonts.googleapis.com`?
5. Apakah document root boleh berupa symlink? Apakah `mv -T`/atomic rename diizinkan?
6. Apakah cron dapat menulis ke docroot `beta.lspglobal.id`?
7. Berapa kuota disk/inode? Apakah 1–2 GB untuk build aman?
8. Apakah `.htaccess` mengizinkan `Header`, `Expires`, `ErrorDocument`, dan `Require all denied`?

**Prioritas 2 — operasional:**

9. Apakah cron mengirim email output?
10. Apakah ada batas jumlah cron?
11. Apakah `flock` tersedia?
12. Apakah `npm ci` dapat menggunakan cache lokal?
13. Apakah LiteSpeed mengikuti `index.html` di subdirektori dan `ErrorDocument`?
14. Apakah ada WAF yang memblokir `curl` smoke test?
15. Apakah Docroot berada di dalam `public_html` domain utama? Jika ya, bagaimana mencegah akses ganda?

**Prioritas 3 — keamanan/observability:**

16. Apakah header HSTS sudah ditambahkan server? Jangan duplikasi.
17. Apakah ada logrotate untuk log build?
18. Apakah admin bisa mengakses log build tanpa membuka filesystem?
19. Apakah CORS boleh dibatasi ke `beta.lspglobal.id`?

### 14.4 Perintah verifikasi read-only yang disarankan

```bash
id -un; echo "$HOME"; pwd
/opt/alt/alt-nodejs20/root/usr/bin/node -v
/opt/alt/alt-nodejs20/root/usr/bin/npm -v
php -v
php -r 'var_dump(function_exists("proc_open"));'
git --version || true
flock -n /tmp/lsp-build-test.lock true && echo flock-ok
df -h "$HOME"
quota -s 2>/dev/null || true
command -v php; command -v node; command -v npm; command -v git
curl -sSI https://registry.npmjs.org | head -5
curl -sSI https://fonts.googleapis.com | head -5
```

Jangan menjalankan perintah yang mengubah konfigurasi produksi.

### 14.5 Keputusan yang masih terbuka

1. Apakah build dipicu otomatis setiap save atau hanya lewat tombol "Bangun situs"? Rekomendasi: otomatis dengan debounce/coalescing, plus tombol manual.
2. Apakah preview memakai route shell baru atau mempertahankan bentuk URL lama? Rekomendasi: shell baru + ubah generator tautan.
3. Apakah `basePath` kosong atau subpath? Rekomendasi: kosong di root `beta`.
4. Apakah source memakai Git atau upload? Rekomendasi: Git jika tersedia; upload sebagai fallback.
5. Apakah release memakai symlink atau rsync? Rekomendasi: symlink jika didukung; rsync sebagai fallback.

---

## 15. Rencana implementasi dan rekomendasi

### 15.1 Fase

| Fase | Pekerjaan | Output | Estimasi |
|---|---|---|---|
| 0. Verifikasi | Konfirmasi provider + uji cron/Git/symlink/Node | Checklist kapabilitas | 0,5–1 hari |
| 1. Refactor frontend | Hapus `connection`/`no-store`, `searchParams`, `force-dynamic`, config export, gambar, SEO | Build export sukses | 2–3 hari |
| 2. Preview | Shell client + signed API + CORS + noindex | Preview berfungsi | 1–1,5 hari |
| 3. Pipeline | Tabel/command/cron/lock/validator/release/rollback | Pipeline cPanel-only | 2–3 hari |
| 4. Cutover | Uji manual, smoke, rollback drill, dokumentasi | Go-live | 1–1,5 hari |

**Total:** sekitar 6–9 hari kerja, tergantung konfirmasi provider dan hasil uji.

### 15.2 Urutan yang disarankan

1. **Jangan ubah produksi dulu.** Verifikasi provider.
2. Refactor frontend di branch terpisah; jalankan `npm run build` dengan `output: export` di lokal.
3. Tambahkan strict build + validator; uji API mati.
4. Implementasikan preview shell.
5. Implementasikan pipeline di backend.
6. Deploy ke subdomain uji atau release non-aktif.
7. Uji manual T01–T40.
8. Cutover `beta`.
9. Pantau build pertama dan rollback drill.

### 15.3 Pembagian kerja untuk agen

| Agen | Fokus | Deliverable |
|---|---|---|
| **OpenCode** | Refactor frontend Next.js | `next.config.ts`, modul data, halaman skema, admin preview, sitemap/robots/404, preview shell, `.htaccess` |
| **Codex** | Backend Laravel/Filament + pipeline | tabel build, command `frontend:build`, observer/action, cron script, validator integration, status UI |
| **CommandCode** | Verifikasi dan pengujian | spike export, strict-build test, validator test, rollback drill, manual checklist, evidence |

Prompt rinci untuk Claude ada di `docs/claude-technical-planning-prompt.md`.

### 15.4 Go/no-go checklist

**Go jika:**

- Semua pertanyaan prioritas 1 terjawab.
- Build export sukses dengan API live.
- Build gagal saat API mati (strict).
- Preview signed lulus uji valid/expired/salah.
- Pipeline bisa build, switch, smoke, rollback.
- Uji manual kritis lulus.
- Tidak ada perubahan pada backend/database/media selain penambahan fitur build.

**No-go jika:**

- Cron tidak bisa Node/npm dan tidak ada jalur build lain di cPanel.
- Symlink/rsync tidak bisa menulis docroot.
- API tidak bisa diakses dari server build.
- Preview tidak bisa dipertahankan tanpa server Node.
- Strict build tidak bisa dijamin.
- Provider tidak mengizinkan `.htaccess` yang dibutuhkan.

### 15.5 Rekomendasi akhir

**Lanjutkan static export dengan pipeline cPanel-only, tetapi lakukan sebagai proyek refactor kecil yang terukur, bukan sebagai perubahan satu baris konfigurasi.**

Alasan:

- Hosting tidak bisa menyajikan Node.
- Situs publik adalah kandidat kuat static export.
- Backend tetap stabil di cPanel.
- Preview masih bisa dipertahankan dengan shell client.
- Risiko utama bukan build, melainkan **menerbitkan konten fallback**; strict build dan validator wajib.

Jika provider tidak dapat memenuhi kebutuhan cron/Node/symlink, jangan memaksakan pipeline di cPanel. Pilihan saat itu:

1. build static di workstation lalu upload artifact secara manual/semi-otomatis (masih cPanel-only untuk serving, tetapi build tidak otomatis);
2. minta provider menyediakan kemampuan yang diperlukan;
3. tinjau ulang constraint eksternal.

**Jangan** kembali ke rencana menjalankan Next.js server di akun ini tanpa bukti baru bahwa Passenger/LiteSpeed Node benar-benar berfungsi.

---

## Lampiran: bukti spike (ringkas)

### A. Build dengan `output: "export"` dan API mati

- Exit code: **0**
- Halaman: 14 (spike awal, tanpa data)
- `out/index.html`: memuat `defaultLandingContent`
- `out/skema-sertifikasi/dummy/index.html`: "Skema sementara tidak tersedia"
- Log: `NEXT_STATIC_GEN_BAILOUT` untuk banyak route, tetapi tidak menggagalkan build

**Kesimpulan:** build sukses semu; strict build wajib.

### B. Build dengan API live setelah refactor minimum

- Exit code: **0**
- Halaman: **52**
- `out/`: sekitar **13 MB**, **348 file**
- `out/index.html`: 143.285 byte, title `LSP TIK Global`
- `out/skema-sertifikasi/advance-office-operator/index.html`: 42.230 byte
- `out/tentang-kami/index.html`: 57.236 byte
- `out/informasi/index.html`: 99.854 byte
- Tidak ada marker fallback pada halaman inti

**Kesimpulan:** static export layak secara teknis setelah blocker dihapus.

### C. Error yang muncul saat spike

```text
Page "/informasi/alur-asesmen/[slug]/preview" is missing "generateStaticParams()"
```

```text
Route /_not-found with `dynamic = "error"` couldn't be rendered statically because it used `connection()`
```

```text
Route /skema-sertifikasi/[slug] with `dynamic = "error"` couldn't be rendered statically
because it used `await searchParams`
```

```text
Specified "headers" will not automatically work with "output: export".
```

**Kesimpulan:** empat blocker utama terkonfirmasi, bukan asumsi.

### D. Catatan spike

- Spike dilakukan di `/tmp/opencode/static-spike`, bukan source repository.
- Route preview dikeluarkan dari spike untuk mengisolasi blocker publik.
- `searchParams` dihapus di spike untuk membuktikan sisa build; solusi final harus mempertahankan filter lewat client component.
- Tidak ada perubahan pada produksi, database, atau DNS.
