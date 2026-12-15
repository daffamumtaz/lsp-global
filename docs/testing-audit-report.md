# Laporan audit pengujian sistem

Tanggal: 19 November 2026. Revisi dasar: `86f1e7f`; worktree mengandung perubahan tes dan dokumen yang disebut di bawah. Status: **BELUM SELESAI**. Status bukan sertifikasi keamanan atau kesesuaian WCAG.

## Ringkasan eksekutif

Inventarisasi menggunakan route Laravel, resource Filament, model, route Next.js, API dan daftar tes. Pengujian dilakukan pada SQLite terpisah dan data uji; tidak ada perubahan produksi. Regresi frontend 71/71 lulus; backend 240 lulus, 5 dilewati dari 245; lint dan build frontend lulus. Beberapa alur browser lulus sebagaimana dirinci di bawah. Belum semua operasi dan kondisi dieksekusi. Tidak ada klaim cakupan 100% atau klaim bahwa seluruh risiko keamanan telah diperiksa.

## Inventaris modul dan permukaan

| Permukaan | Fitur yang teridentifikasi | Status cakupan |
|---|---|---|
| Situs publik | Beranda, Tentang Kami, struktur organisasi, katalog/detail skema, informasi/TUK/asesor/alur, mitra, galeri, kontak, preview dan 404 | PARTIAL: ada tes unit dan browser; bukan semua kombinasi |
| Administrasi | Login, akun, MFA, dashboard, identitas, riwayat, pesan, landing, profil, judul section, struktur, alur/aktor/tahap/langkah/koneksi, skema/kategori, asesor, galeri, mitra/TUK, ekspor dan preview | PARTIAL: backend suite dan sebagian browser; tidak semua CRUD UI |
| API | GET landing-page, profile-page, information-page, organization, content-directory, processes, processes/{slug}, signed processes/{slug}/preview; media/profile-video | PARTIAL: kontrak dan sejumlah batas keamanan pada tes fitur; tidak setiap kombinasi metode/kondisi diuji mandiri |
| Data | users, site pages, schemes/categories, assessors, TUK, gallery/media, contact messages, organization, processes/stages/steps/actors/connections, activity dan dashboard | PARTIAL: migrasi SQLite dan tes integritas; konkurensi PostgreSQL belum berjalan |
| Integrasi | media lokal, peta/tile OpenStreetMap, Google Maps, tautan WhatsApp/email, video, preview iframe, impor/ekspor | PARTIAL: sebagian memakai fixture atau simulasi; layanan eksternal tidak ditransaksikan |
| CLI | grant admin, impor konten/aset/skema, rekonsiliasi skema, persiapan deployment | PARTIAL: tes fitur tersedia; tidak mengeksekusi terhadap produksi |
| Identitas/role | admin dengan `is_admin`, pengguna tanpa akses admin; login sesi, MFA dan recovery | PARTIAL: tes fitur keamanan; seluruh alur MFA di browser belum diuji |

Situs tidak menyediakan transaksi pendaftaran sertifikasi; formulir kontak menyiapkan draf pada aplikasi eksternal. Tidak ada endpoint refresh token atau alur registrasi publik yang diidentifikasi; status ini berdasarkan route dan implementasi yang diperiksa, bukan jaminan semua dependensi eksternal.

## Matriks hasil dan bukti

| Area/skenario | Status | Bukti / batas |
|---|---|---|
| Unit frontend dan logika filter, data, preview, validasi | PASS | `npm test`: 71 lulus |
| Backend feature/unit | PASS sebagian | `php artisan test --compact`: 240 lulus, 3602 assertions; lima SKIPPED |
| PostgreSQL deployment dan reorder konkuren | BLOCKED | Lima tes butuh database PostgreSQL disposable; tes konkurensi juga membutuhkan pcntl/posix |
| Lint/build | PASS | `npm run lint`; `npm run build` |
| Kategori skema dan penyimpanan persyaratan | PASS | `scheme-categories.browser.mjs`, desktop/mobile, fixture SQLite |
| Editor admin, harga, KKNI, media dan mitra | PASS | `admin-editing.browser.mjs` setelah koreksi ekspektasi teks lama |
| Preview Filament dan keamanan origin pesan | PASS | `filament-preview.browser.mjs` dan `admin-preview.browser.mjs`, build dengan origin admin yang cocok |
| Galeri dan video profil | PASS | `gallery-presentation.browser.mjs`, `profile-video.browser.mjs`; media gagal disimulasikan |
| Peta dan halaman mitra | PASS | `tuk-map.browser.mjs`, 320–1920 px, fixture dan tile disimulasikan |
| Stepper sertifikasi, keyboard dan overflow | PASS | `certification-stepper.browser.mjs`, 320–1920 px |
| Tipografi dan reduced motion | PASS | `typography-motion.browser.mjs`, 375–1440 px dengan skema fixture |
| Kontak, TUK dan login admin | PASS sebagian | Browser: draf kontak valid, hasil pencarian kosong, login, buat TUK dan terlihat di publik; tidak mencakup seluruh kasus |
| Tes beranda | BLOCKED / fixture | Tes mengharapkan delapan ulasan; fixture bersih memiliki tiga dan setelah seeder sepuluh. Tes berhenti pada asersi itu; tidak disimpulkan sebagai bug produk |
| CRUD seluruh modul dan seluruh kombinasi validasi | NOT TESTED | Sebagian telah diuji dalam backend suite dan browser; pemetaan setiap operasi ke bukti belum lengkap |
| Login negatif, sesi kedaluwarsa, MFA lengkap via UI | NOT TESTED | Tes backend membuktikan sebagian akses, pendaftaran MFA dan recovery; bukan keseluruhan lifecycle UI |
| Integrasi luar, timeout dan email/WhatsApp | PARTIAL | Link/draf dan beberapa kegagalan API/media diuji; pengiriman atau sistem pihak ketiga tidak diuji |
| Browser selain Chromium dan perangkat fisik | NOT TESTED | Belum dijalankan |

## Temuan dan perbaikan

- **Tes usang, diperbaiki:** `frontend/tests/admin-editing.browser.mjs:92` mengharapkan teks lama yang membatasi 20 video. Implementasi dan tes backend `MediaIntegrityTest` secara eksplisit menerima lebih dari 20 dan membatasi ukuran per file; ekspektasi diperbarui mengikuti teks aktual. Tes browser terkait lulus. Ini perbaikan tes, bukan perubahan produk.
- **Konfigurasi tes preview:** kegagalan awal iframe terjadi karena CSP `frame-ancestors` menggunakan origin ketika build, yang berbeda dari origin tes. Build dengan origin yang sama membuat kedua tes preview lulus. Tidak dianggap kerentanan atau perbaikan produk.
- Tidak ada bug produk yang dikonfirmasi pada pemeriksaan di atas. Tidak ada kesimpulan bahwa tidak ada bug kritis/high di area yang belum diaudit.

## Keamanan

Acuan: [OWASP Top 10 2025](https://owasp.org/Top10/2025/) dan [OWASP ASVS 5](https://asvs.owasp.org/). Bukti tes backend mencakup penolakan akses non-admin dan Livewire, pencabutan akses, perlindungan admin terakhir, mass assignment `is_admin`, kebijakan password, penyimpanan MFA/recovery, pembatasan API dan signature preview, batas MIME/ukuran media dan rollback. Kode menggunakan gate admin, sanitasi HTML/Markdown dan CSP frame ancestors. Ini bukti parsial, bukan pengujian semua persyaratan ASVS.

SQL injection, XSS tersimpan/refleksi/DOM, CSRF di browser, SSRF, IDOR, traversal, upload berbahaya, bypass rate limit, session fixation, CORS dan open redirect: **NOT TESTED secara menyeluruh**. Review dependensi dan pengujian dinamis keamanan menyeluruh belum dilaksanakan. Isolasi yang diwajibkan skill security-audit (filesystem read-only, environment minimal, pembatasan sumber daya, dan jaringan terisolasi untuk proses target) belum disiapkan secara lengkap untuk audit keamanan; jangan menyimpulkan tidak ada kerentanan.

## UI/UX dan aksesibilitas

Acuan [WCAG 2.2](https://www.w3.org/TR/WCAG22/). Axe-core pada Chromium 390×844 dengan reduced motion memeriksa sembilan route publik termasuk satu detail skema fixture: tidak melaporkan violations pada aturan tag WCAG 2/2.1/2.2 AA yang diaktifkan, tetapi menghasilkan 0–3 hasil `incomplete` per halaman. Hasil otomatis tidak membuktikan kesesuaian WCAG. Pemindaian tanpa reduced motion menandai banyak kontras ketika animasi masuk berlangsung; pemeriksaan reduced motion pada halaman yang sama tidak mereproduksi temuan tersebut, sehingga kandidat tersebut perlu diperiksa pada keadaan animasi stabil dan nyata. Screen reader, fokus seluruh komponen, seluruh modal, kontras manual dan admin belum diaudit lengkap. Beranda mobile diperiksa visual; seluruh halaman dan ukuran belum diaudit visual.

## Performa

Pengukuran lokal berurutan 10 permintaan, SQLite fixture, proses lokal: API landing min/median/max 14,9/15,7/25,5 ms; API directory 14,1/14,5/15,0 ms; HTML beranda 39,4/41,2/43,4 ms. Ukuran `frontend/.next/static` sekitar 1,4 MB pada disk, bukan ukuran transfer. Ini smoke measurement tanpa concurrency, bukan SLA atau load test; query profiling, web vitals, memory leak, beban dan kondisi jaringan nyata **NOT TESTED**.

## Coverage aktual dan batas

Jumlah assertion bukan ukuran cakupan fitur. Belum ada instrumentasi line/branch coverage atau pemetaan lengkap setiap use case, sehingga persentase coverage aktual tidak diketahui. Daftar fitur di atas merupakan inventaris awal, bukan bukti bahwa setiap komponen interaktif telah dicakup. Kegagalan/skip dan tes fixture tersebut tetap terbuka. Jangan gunakan laporan ini sebagai keputusan release tanpa menyelesaikan matriks dan validasi yang belum dijalankan.

## Lanjutan Agent Browser: asesor

Pada 19 November 2026, database SQLite baru dan akun admin uji digunakan untuk membuat asesor `Asesor Uji Lokal`, mengubahnya menjadi `Asesor Uji Diubah`, memverifikasi nama baru di `/informasi`, lalu menghapusnya melalui dialog konfirmasi. Notifikasi berhasil dan keadaan kosong setelah penghapusan terlihat. **PASS untuk langkah tersebut**, bukan untuk seluruh validasi/CRUD modul asesor.

**Kandidat keterlambatan polling ditutup:** reproduksi ulang dengan browser aktif dan pencatatan request menunjukkan `AssessorStats` mengirim `$refresh` setiap 5 detik dan menerima HTTP 200. Setelah penyimpanan selesai pada 03:06:30.468 UTC (waktu browser), polling berikutnya selesai pada 03:06:35.033 UTC dan angka berubah dari 0 menjadi 1 tanpa reload. Kegagalan pengamatan sebelumnya berasal dari pencocokan teks `Jumlah Asesor 1`: teks DOM sebenarnya memisahkan label dan angka dengan newline, meskipun snapshot aksesibilitas menggabungkannya dengan spasi. Perintah `wait --text` yang sama tetap timeout ketika angka 1 sudah terlihat. Tidak ditemukan bug polling pada reproduksi ini; tidak ada perubahan produk.
