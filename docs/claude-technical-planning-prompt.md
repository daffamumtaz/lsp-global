# Prompt perencanaan teknis untuk Claude

**Cara pakai:** berikan seluruh isi dokumen ini kepada Claude sebagai prompt. Dokumen ini adalah instruksi, bukan rencana teknis final. Claude harus menghasilkan rencana implementasi yang dapat dieksekusi oleh Codex, OpenCode, dan CommandCode.

---

## 0. Peran dan tujuan

Anda adalah **technical lead** yang menyusun rencana implementasi untuk migrasi frontend Next.js LSP TIK Global menjadi **static export** dan pipeline build/deploy yang **sepenuhnya berjalan di akun cPanel yang sama**.

Tugas Anda:

1. Membaca konteks dan dokumen audit yang diberikan.
2. Memvalidasi apakah rencana yang diusulkan konsisten dengan constraint.
3. Menghasilkan **technical implementation plan** yang rinci, berurutan, dapat dieksekusi, dan dapat diuji.
4. Memecah pekerjaan menjadi task untuk tiga agen: **Codex**, **OpenCode**, dan **CommandCode**.
5. Menandai dengan jelas apa yang masih **belum terverifikasi** di cPanel.
6. Tidak menulis kode produksi pada tahap ini. Output Anda adalah dokumen rencana.

**Jangan** langsung mengubah file. **Jangan** menjalankan deployment, migrasi, atau perintah destruktif. **Jangan** menganggap kemampuan cPanel tersedia hanya karena fitur terlihat di panel.

---

## 1. Konteks proyek

### 1.1 Sistem

- Frontend: Next.js 16.4.5, React 19.2.8, TypeScript, Tailwind, Node 20.20.2.
- Backend: Laravel 13, Filament 5, PHP 8.5, MariaDB.
- Frontend saat ini: `https://beta.lspglobal.id` — pada 20 November 2026 mengembalikan **404**; belum disajikan.
- Backend: `https://apibeta.lspglobal.id` — 200; Filament dan API publik berjalan.
- Media: `https://apibeta.lspglobal.id/storage/...`, sekitar 46 MB.
- Repositori: GitHub hanya sebagai source; tidak boleh menjadi executor.
- Hosting: cPanel/LiteSpeed/Hostinger, akun yang sama untuk frontend dan backend.

### 1.2 Mengapa migrasi ini ada

Audit runtime sebelumnya membuktikan:

- Node 20.20.2 dan npm 10.8.2 **berfungsi untuk build**.
- Tidak ada `mod_passenger.so`.
- Tidak ada paket Passenger.
- LiteSpeed hanya memiliki `lsnode.js`/`lsnodesm.js`, tanpa binary `lsnode` native.
- Vhost LiteSpeed root-only dan tidak dapat diubah user.
- Aplikasi Node tidak pernah terdaftar.

**Kesimpulan:** Node hanya bisa dipakai untuk build, bukan untuk serve. Satu-satunya jalur cPanel-only yang realistis adalah **static export**.

### 1.3 Blocker static export yang sudah terkonfirmasi

| Blocker | Lokasi | Dampak |
|---|---|---|
| `connection()` | `frontend/src/lib/content-api.ts`, `landing.ts`, `assessment-process-api.ts` | Memaksa dynamic rendering |
| `cache: "no-store"` | `organization-api.ts`, `information-api.ts`, `about.ts`, `content-api.ts`, `assessment-process.ts`, `landing.ts` | Fetch tidak statis; memicu bailout |
| `force-dynamic` | `frontend/src/app/admin-preview/[kind]/page.tsx` | Build export gagal |
| `searchParams` | `frontend/src/app/skema-sertifikasi/[slug]/page.tsx` | Build export gagal |
| `headers()` | `frontend/next.config.ts` | Header tidak berlaku di export |
| `next/image` default | `frontend/src/components/public-image.tsx` | Butuh `images.unoptimized: true` |
| Preview signed | `frontend/src/app/informasi/alur-asesmen/[slug]/preview/page.tsx` + `backend/routes/api.php` | Tidak bisa statis per URL |
| Fallback menelan error | semua modul data | Build sukses tetapi konten kosong |
| SEO belum lengkap | `frontend/src/app/` | Belum ada sitemap/robots/404/metadataBase |

### 1.4 Bukti spike lokal

Spike di `/tmp/opencode/static-spike` (bukan source repo):

- Setelah `connection()`, `no-store`, `force-dynamic`, dan `searchParams` diatasi, `output: "export"` berhasil.
- Hasil: **52 halaman**, `out/` sekitar **13 MB**, **348 file**.
- Dengan API live: halaman berisi konten nyata; 39 skema aktif.
- Dengan API mati: build **tetap exit 0** tetapi halaman berisi fallback kosong. Ini risiko utama.
- Error `headers()` hanya warning; header harus pindah ke `.htaccess`.
- `searchParams` menghasilkan error prerender yang eksplisit.
- `_not-found` ikut gagal karena layout memakai `connection()`.

### 1.5 Data live saat audit

- 39 skema aktif.
- 44 TUK.
- 82 asesor.
- Galeri dapat berubah.
- CORS API saat ini `Access-Control-Allow-Origin: *`.
- Rate limit publik 600/menit per IP.
- `documentUrl` tersedia di `/api/content-directory` saat audit.

Angka ini hanya baseline; rencana harus memvalidasi dari API saat build, bukan hard-code.

---

## 2. Constraint yang tidak boleh dilanggar

1. **Tidak ada GitHub Actions, Vercel, Netlify, VPS, build server eksternal, CI/CD eksternal, webhook orchestration eksternal, atau Node runtime persisten.**
2. GitHub hanya source repository.
3. Pipeline hanya boleh memakai:
   - PHP CLI/Laravel,
   - cPanel Cron Jobs,
   - Node/npm CLI,
   - Git jika tersedia,
   - filesystem lokal,
   - database,
   - LiteSpeed/Apache untuk file statis.
4. Worker harus **short-lived cron-triggered**, bukan daemon.
5. Build berat **tidak boleh** dijalankan lewat HTTP request Filament.
6. Backend Laravel, database, dan media tetap di cPanel saat ini, kecuali ada alasan teknis kuat.
7. **Jangan menghilangkan fitur** demi meloloskan build. Konten CMS, detail skema, galeri, informasi, navigasi, SEO, interaksi, dan preview harus tetap ada.
8. Jangan mengubah source code, konfigurasi produksi, database, DNS, atau menjalankan deployment/migrasi/perintah destruktif pada tahap perencanaan.
9. Tandai kemampuan cPanel yang belum terbukti sebagai **belum terverifikasi**; jangan menganggapnya tersedia.
10. Jangan overengineering. Prioritaskan solusi paling sederhana, aman, dan mudah dirawat.
11. Jangan memakai `output: "standalone"` atau menjalankan Next server di cPanel.
12. Jangan menggunakan pre-generate preview tanpa signature; itu membocorkan konten nonaktif.

---

## 3. Keputusan yang sudah diambil

Anggap keputusan berikut sebagai default. Anda boleh menantangnya hanya jika menemukan bukti teknis kuat, dan harus menjelaskan alasannya.

1. **Static export** adalah arah yang dipilih.
2. **Preview bertanda tangan** dipertahankan dengan **static shell + client fetch** ke API signed yang sudah ada; validasi signature tetap di backend.
3. **Admin preview** `organization`/`process`/`tuks` dipertahankan sebagai static shell + `postMessage`; cukup hapus `force-dynamic` dan tambahkan `generateStaticParams`.
4. **Build pipeline** memakai cron + command Laravel + release directory + lock + validasi + smoke test + rollback.
5. **Strict build** wajib; fallback API tidak boleh diterbitkan saat build produksi.
6. **Header keamanan** pindah ke `.htaccess`.
7. **Gambar** memakai `images.unoptimized: true`.
8. **SEO** ditambahkan: sitemap, robots, 404, metadataBase, canonical.
9. **Tidak ada perubahan** pada skema database backend kecuali tabel/status build yang baru dan aditif.
10. **Tidak ada penghapusan** route atau fitur publik.

---

## 4. Dokumen dan file wajib dibaca

Sebelum menyusun rencana, baca minimal:

**Dokumen:**

- `docs/static-export-feasibility-review.md` — sumber fakta utama.
- `deploy/cpanel-fixed-2026-11-19/LAPORAN-RUNTIME-NODE.md` — bukti runtime.
- `deploy/cpanel-fixed-2026-11-19/CATATAN-HOSTING-ANDA.md` — kondisi hosting.
- `frontend/docs/guidebook-codebase.md` — gambaran arsitektur.

**Frontend:**

- `frontend/next.config.ts`
- `frontend/package.json`
- `frontend/src/app/layout.tsx`
- `frontend/src/app/page.tsx`
- `frontend/src/app/skema-sertifikasi/page.tsx`
- `frontend/src/app/skema-sertifikasi/[slug]/page.tsx`
- `frontend/src/app/informasi/page.tsx`
- `frontend/src/app/informasi/alur-asesmen/[slug]/preview/page.tsx`
- `frontend/src/app/galeri/page.tsx`
- `frontend/src/app/mitra/page.tsx`
- `frontend/src/app/kontak/page.tsx`
- `frontend/src/app/admin-preview/[kind]/page.tsx`
- `frontend/src/lib/content-api.ts`
- `frontend/src/lib/landing.ts`
- `frontend/src/lib/assessment-process-api.ts`
- `frontend/src/lib/assessment-process.ts`
- `frontend/src/lib/organization-api.ts`
- `frontend/src/lib/information-api.ts`
- `frontend/src/lib/about.ts`
- `frontend/src/lib/admin-preview.ts`
- `frontend/src/components/admin/admin-preview.tsx`
- `frontend/src/components/public-image.tsx`
- `frontend/src/lib/deployment-paths.ts`

**Backend:**

- `backend/routes/api.php`
- `backend/routes/web.php`
- `backend/bootstrap/app.php`
- `backend/app/Http/Controllers/ContentDirectoryController.php`
- `backend/app/Http/Controllers/ProcessController.php`
- `backend/app/Http/Resources/ProcessResource.php`
- `backend/app/Http/Resources/LandingPageContentResource.php`
- `backend/app/Observers/ContentDirectoryObserver.php`
- `backend/app/Providers/AppServiceProvider.php`
- `backend/app/Filament/Concerns/HasAdminPreview.php`
- `backend/app/Filament/Resources/Processes/Pages/EditProcess.php`
- `backend/config/queue.php`
- `backend/config/security.php`
- `backend/config/services.php`
- `backend/.env.production.example`

Jangan membaca atau menyalin isi `.env` produksi. Jangan menaruh secret di dokumen.

---

## 5. Output yang harus Anda hasilkan

Hasilkan satu dokumen Markdown dengan struktur berikut.

### 5.1 Ringkasan keputusan

- Apakah rencana layak?
- Apa perubahan arsitektur inti?
- Apa risiko terbesar?
- Apa yang masih harus dikonfirmasi provider?

### 5.2 Tujuan dan non-tujuan

- Tujuan terukur.
- Non-tujuan eksplisit.
- Definisi "selesai".

### 5.3 Arsitektur target

- Diagram teks: admin → trigger → cron worker → build → release → LiteSpeed.
- Data flow build-time.
- Preview flow.
- Batas trust dan security boundary.
- Di mana source, artifact, release, docroot, log, dan lock berada.

### 5.4 Peta perubahan per file

Tabel:

| File | Perubahan | Alasan | Risiko | Task |
|---|---|---|---|---|

Harus mencakup frontend, backend, script, `.htaccess`, test, dan dokumentasi.

### 5.5 Kontrak antarbagian

Definisikan:

- Format `frontend_builds` atau state build.
- Format `build-manifest.json`.
- Format status API/UI.
- Environment variable build.
- Exit code dan log.
- Kontrak validasi artifact.
- Kontrak preview shell (query params, API URL, error state).
- Kontrak rollback.

### 5.6 Work breakdown

Pecah menjadi task kecil (maksimal 1–2 hari per task) dengan kolom:

| ID | Task | Agen | Depends on | File | Acceptance | Estimate |
|---|---|---|---|---|---|---|

Kelompokkan:

1. Verifikasi cPanel.
2. Refactor frontend.
3. Preview.
4. Pipeline backend.
5. Validasi dan testing.
6. Cutover dan rollback.
7. Dokumentasi.

### 5.7 Rincian task frontend

Untuk setiap task, jelaskan:

- File yang disentuh.
- Perubahan yang diinginkan.
- Cara memverifikasi.
- Test yang harus ditambahkan/dijalankan.
- Risiko regresi.

Wajib mencakup:

- `output: "export"`, `trailingSlash`, `images.unoptimized`.
- Hapus `connection()` dan `no-store`.
- Strict build.
- `generateStaticParams` skema.
- `searchParams` → client back-link.
- Admin preview static.
- Preview shell signed.
- `sitemap.ts`, `robots.ts`, `not-found.tsx`, `metadataBase`.
- `.htaccess`.
- Validator artifact.

### 5.8 Rincian task backend/pipeline

Wajib mencakup:

- Tabel/status build (aditif).
- Command `frontend:build --once`.
- Trigger dari Filament dan/atau observer.
- Coalescing.
- Lock.
- Update source (Git/upload).
- `npm ci` dan build.
- Validasi artifact.
- Release directory.
- Switch symlink/rsync.
- Smoke test.
- Rollback.
- Retensi/cleanup.
- Logging/notifikasi.
- Status UI di Filament.

Jelaskan juga bagaimana menghindari build ganda, build saat API mati, dan build saat disk penuh.

### 5.9 Rencana preview

Bandingkan minimal:

- Laravel/Blade.
- Static shell + client fetch.
- Pre-generate per slug.
- Node runtime.

Pilih satu, jelaskan alasan, dan rinci:

- URL yang dipakai.
- Perubahan generator tautan Filament.
- CORS.
- CSP/Referrer-Policy.
- Expiry/signature.
- Error state.
- Test.

### 5.10 Rencana testing

- Unit/integration test yang perlu ditambah.
- Build test dengan API live, API mati, data kosong, dan data invalid.
- Artifact validation test.
- Pipeline test: lock, concurrency, failure, rollback.
- Preview test: valid, expired, invalid signature, CORS.
- Manual test matrix minimal 40 kasus.
- Acceptance criteria yang tidak bisa ditawar.

### 5.11 Rollout dan rollback

- Urutan cutover.
- Kriteria go/no-go.
- Rollback trigger dan langkah.
- Komunikasi ke admin.
- Rencana jika provider tidak memenuhi syarat.

### 5.12 Risiko dan pertanyaan terbuka

Tabel risiko:

| Risiko | Peluang | Dampak | Mitigasi | Owner |
|---|---|---|---|---|

Pertanyaan provider dengan prioritas, alasan, dan cara verifikasi read-only.

### 5.13 Pembagian kerja agen

Tabel:

| Agen | Scope | File utama | Deliverable | Tidak boleh |
|---|---|---|---|---|

Aturan:

- **OpenCode**: refactor Next.js, preview shell, SEO, `.htaccess`, validator frontend.
- **Codex**: Laravel/Filament, command build, cron, release/rollback, status UI.
- **CommandCode**: spike, test, evidence, manual checklist, rollback drill, verifikasi provider.

Jelaskan dependency dan urutan merge agar tidak bentrok.

### 5.14 Estimasi dan milestone

- Estimasi per task dan total.
- Milestone yang bisa didemokan.
- Critical path.
- Hal yang bisa paralel.

### 5.15 Definition of done

Checklist yang harus benar-benar terbukti, bukan asumsi.

---

## 6. Aturan analisis

1. **Bedakan** fakta, temuan, asumsi, dan pertanyaan provider.
2. **Jangan** mengklaim cPanel mendukung cron Node, Git, symlink, atau atomic rename tanpa bukti.
3. **Jangan** menganggap `beta.lspglobal.id` sudah siap; saat audit masih 404.
4. **Jangan** menganggap API selalu tersedia.
5. **Jangan** menganggap build exit 0 berarti konten benar.
6. **Jangan** menyarankan menghapus preview.
7. **Jangan** menyarankan menjalankan Next server di cPanel.
8. **Jangan** menyarankan GitHub Actions/Vercel/VPS.
9. **Jangan** menambah dependency baru tanpa alasan kuat.
10. **Jangan** mengubah skema database yang ada; tabel build harus aditif.
11. **Jangan** memakai `npm install --production` untuk build.
12. **Jangan** menaruh source, `.env`, `node_modules`, atau log di docroot.
13. **Jangan** mengandalkan `MAIL_MAILER=log` untuk notifikasi.
14. **Jangan** membuat daemon, queue worker permanen, atau `npm start &`.
15. **Jangan** menganggap `searchParams` bisa dipakai di static export.

---

## 7. Pertanyaan yang harus dijawab rencana

1. Bagaimana memastikan build gagal jika API mengembalikan fallback/kosong?
2. Bagaimana memastikan hanya satu build berjalan?
3. Bagaimana build baru tidak merusak situs lama jika gagal?
4. Bagaimana rollback tanpa build ulang?
5. Bagaimana preview signed tetap aman dan berfungsi?
6. Bagaimana admin preview tetap bekerja?
7. Bagaimana SEO (sitemap, canonical, 404) dihasilkan?
8. Bagaimana header keamanan dan cache diterapkan?
9. Bagaimana menangani perubahan konten saat build sedang berjalan?
10. Bagaimana menangani slug baru/terhapus?
11. Bagaimana menangani API mati, disk penuh, dan cron tidak jalan?
12. Bagaimana memberi tahu admin bahwa build gagal?
13. Bagaimana membuktikan bahwa semua fitur publik tidak hilang?
14. Bagaimana membuktikan bahwa cPanel benar-benar mendukung pipeline?
15. Bagaimana rencana B jika symlink/atomic rename tidak didukung?

---

## 8. Format jawaban

Gunakan Markdown yang rapi. Wajib:

- heading bernomor;
- tabel untuk task, risiko, dan acceptance;
- checklist untuk go/no-go;
- path file lengkap;
- estimasi hari;
- label **Fakta**, **Temuan**, **Asumsi**, **Belum terverifikasi**, **Keputusan**;
- daftar pertanyaan provider;
- tidak ada placeholder seperti "TBD" tanpa alasan.

Akhiri dengan:

1. **Ringkasan 5 keputusan utama.**
2. **5 risiko terbesar.**
3. **5 pertanyaan provider paling kritis.**
4. **Urutan eksekusi 7 hari pertama.**
5. **Daftar hal yang tidak boleh dilakukan.**

---

## 9. Gaya kerja

- Berpikir seperti engineer yang akan merawat situs ini 12 bulan ke depan.
- Utamakan solusi yang bisa dijelaskan ke admin non-teknis.
- Hindari arsitektur yang membutuhkan server baru.
- Hindari abstraksi berlebihan.
- Jika ragu, pilih langkah yang paling mudah diuji dan di-rollback.
- Jika ada konflik antara "cepat" dan "aman", pilih aman untuk produksi.
- Jangan mengorbankan fitur untuk kenyamanan build.

---

## 10. Konteks tambahan yang harus diingat

- Frontend tidak punya API routes, middleware, Server Actions, `cookies()`, atau `draftMode()`.
- `useSearchParams` sudah dibungkus `<Suspense>` di halaman skema dan galeri.
- Form kontak hanya membuat draf `mailto:`/WhatsApp; tidak submit API.
- `next/font/google` mengunduh Figtree saat build; perlu verifikasi network atau font lokal.
- `documentUrl` ada di `/api/content-directory`.
- CORS `*`; rate limit 600/menit.
- Signed preview berlaku 10 menit dan memakai `signed:relative`.
- Admin preview memakai `postMessage` dan memeriksa origin/source.
- Build artifact saat spike: 52 halaman, 13 MB, 348 file.
- `beta.lspglobal.id` 404 saat audit; `apibeta` 200.
- Tidak ada perubahan produksi yang boleh dilakukan dalam tahap ini.

---

**Akhir prompt.** Hasilkan rencana teknis sekarang.
