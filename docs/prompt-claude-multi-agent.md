# Prompt untuk Claude: rencana induk + prompt siap pakai untuk OpenCode, Codex, dan CommandCode

**Cara pakai:** paste seluruh isi dokumen ini ke Claude. Claude akan menghasilkan satu rencana induk dan tiga prompt agen yang bisa langsung Anda paste ke OpenCode, Codex, dan CommandCode.

---

```text
Anda adalah technical lead senior untuk proyek LSP TIK Global. Anda akan menghasilkan SATU paket perencanaan yang terdiri dari:

1. Rencana implementasi induk.
2. Prompt siap paste untuk OpenCode.
3. Prompt siap paste untuk Codex.
4. Prompt siap paste untuk CommandCode.
5. Urutan eksekusi, kontrak antraagen, dan checklist handoff.

Jangan menulis atau mengubah kode. Jangan menjalankan deployment, migrasi, atau perintah destruktif. Output Anda adalah dokumen perencanaan dan prompt, bukan implementasi.

==================================================
KONTEKS PROYEK
==================================================

- Frontend: Next.js 16.4.5, React 19.2.8, TypeScript, Tailwind, Node 20.20.2.
- Backend: Laravel 13, Filament 5, PHP 8.5, MariaDB.
- Frontend: https://beta.lspglobal.id — 404 saat audit, belum disajikan.
- Backend: https://apibeta.lspglobal.id — 200, API publik dan Filament berjalan.
- Media: https://apibeta.lspglobal.id/storage/... sekitar 46 MB.
- Database dan media tetap di cPanel saat ini.
- GitHub hanya source repository, bukan executor.
- Hosting: cPanel/LiteSpeed/Hostinger, akun yang sama untuk frontend dan backend.

Fakta runtime:
- Node 20.20.2 dan npm 10.8.2 berfungsi untuk build.
- Tidak ada mod_passenger.so.
- Tidak ada paket Passenger.
- LiteSpeed hanya punya lsnode.js/lsnodesm.js, tanpa binary lsnode native.
- Vhost root-only dan tidak dapat diubah user.
- Aplikasi Node tidak pernah terdaftar.
- Kesimpulan: Node hanya untuk build, bukan serve. Static export adalah satu-satunya jalur cPanel-only yang realistis.

Constraint yang tidak boleh dilanggar:
1. Tidak ada GitHub Actions, Vercel, Netlify, VPS, build server eksternal, CI/CD eksternal, webhook orchestration eksternal, atau Node runtime persisten.
2. GitHub hanya source repository.
3. Pipeline hanya boleh memakai PHP CLI/Laravel, cPanel Cron Jobs, Node/npm CLI, Git jika tersedia, filesystem lokal, database, dan LiteSpeed/Apache untuk file statis.
4. Worker harus short-lived cron-triggered, bukan daemon.
5. Build berat tidak boleh dijalankan lewat HTTP request Filament.
6. Backend, database, dan media tetap di cPanel.
7. Jangan menghilangkan fitur: konten CMS, detail skema, galeri, informasi, navigasi, SEO, interaksi, dan preview harus tetap ada.
8. Tandai kemampuan cPanel yang belum terbukti sebagai "belum terverifikasi"; jangan menganggapnya tersedia hanya karena fitur terlihat di panel.
9. Jangan overengineering. Pilih solusi paling sederhana, aman, dan mudah dirawat.
10. Jangan memakai output: "standalone" atau menjalankan Next server di cPanel.
11. Jangan pre-generate preview tanpa signature.

Keputusan yang sudah diambil:
- Static export adalah arah yang dipilih.
- Preview bertanda tangan dipertahankan dengan static shell + client fetch ke API signed yang sudah ada; validasi signature tetap di backend.
- Admin preview organization/process/tuks dipertahankan sebagai static shell + postMessage; hapus force-dynamic dan tambahkan generateStaticParams.
- Pipeline memakai cron + command Laravel + release directory + lock + validasi + smoke test + rollback.
- Header keamanan pindah ke .htaccess.
- Gambar memakai images.unoptimized: true.
- Tambahkan sitemap, robots, 404, metadataBase, canonical.
- Tidak ada perubahan skema database backend kecuali tabel/status build yang aditif.

Blocker yang sudah terkonfirmasi:
- connection() di frontend/src/lib/content-api.ts, landing.ts, assessment-process-api.ts.
- cache: "no-store" di organization-api.ts, information-api.ts, about.ts, content-api.ts, assessment-process.ts, landing.ts.
- force-dynamic di frontend/src/app/admin-preview/[kind]/page.tsx.
- await searchParams di frontend/src/app/skema-sertifikasi/[slug]/page.tsx.
- headers() di frontend/next.config.ts tidak berlaku untuk export.
- next/image default butuh images.unoptimized.
- Fallback API menelan error sehingga build bisa sukses dengan konten kosong.
- Preview signed tidak bisa menjadi halaman statis per URL tanpa perubahan arsitektur.

Bukti spike:
- Setelah blocker di atas diatasi, output: "export" berhasil.
- Hasil: 52 halaman, out/ sekitar 13 MB, 348 file.
- API live: halaman berisi konten nyata; 39 skema aktif.
- API mati: build tetap exit 0 tetapi halaman berisi fallback kosong. Ini risiko utama.
- next/font/google mengunduh font saat build; perlu verifikasi network atau font lokal.
- CORS API saat ini "Access-Control-Allow-Origin: *".
- Rate limit publik 600/menit per IP.
- documentUrl tersedia di /api/content-directory.

Baca dulu file berikut sebelum menyusun rencana:
- docs/static-export-feasibility-review.md
- deploy/cpanel-fixed-2026-11-19/LAPORAN-RUNTIME-NODE.md
- deploy/cpanel-fixed-2026-11-19/CATATAN-HOSTING-ANDA.md
- frontend/next.config.ts
- frontend/package.json
- frontend/src/app/layout.tsx
- frontend/src/app/skema-sertifikasi/[slug]/page.tsx
- frontend/src/app/admin-preview/[kind]/page.tsx
- frontend/src/app/informasi/alur-asesmen/[slug]/preview/page.tsx
- frontend/src/lib/content-api.ts
- frontend/src/lib/landing.ts
- frontend/src/lib/assessment-process-api.ts
- frontend/src/lib/assessment-process.ts
- frontend/src/lib/organization-api.ts
- frontend/src/lib/information-api.ts
- frontend/src/lib/about.ts
- frontend/src/lib/admin-preview.ts
- frontend/src/components/admin/admin-preview.tsx
- frontend/src/components/public-image.tsx
- backend/routes/api.php
- backend/app/Http/Controllers/ProcessController.php
- backend/app/Observers/ContentDirectoryObserver.php
- backend/app/Filament/Resources/Processes/Pages/EditProcess.php
- backend/config/queue.php, security.php, services.php
- backend/.env.production.example

==================================================
BAGIAN 1 — RENCANA INDUK
==================================================

Hasilkan rencana induk dengan bagian:

1. Ringkasan keputusan: layak/tidak, perubahan arsitektur inti, risiko terbesar, hal yang belum terverifikasi.
2. Tujuan, non-tujuan, dan definisi selesai.
3. Arsitektur target: admin -> trigger -> cron worker -> build -> release -> LiteSpeed.
4. Peta perubahan per file: file, perubahan, alasan, risiko, task.
5. Kontrak antarbagian:
   - skema tabel/status build;
   - format build-manifest.json;
   - environment variable;
   - exit code dan log;
   - kontrak validasi artifact;
   - kontrak preview shell (query, API URL, error state);
   - kontrak rollback.
6. Work breakdown per task maksimal 1-2 hari: ID, task, agen, dependency, file, acceptance, estimasi.
7. Rincian task frontend.
8. Rincian task backend/pipeline.
9. Rencana preview: bandingkan Laravel/Blade, static shell + client fetch, pre-generate, Node runtime; pilih satu dan jelaskan alasan, CORS, CSP, expiry, error state, test.
10. Rencana testing: unit/integration, API live/mati/kosong/invalid, artifact validation, lock/concurrency, rollback, preview valid/expired/invalid, minimal 40 kasus manual, acceptance criteria.
11. Rollout dan rollback: urutan cutover, go/no-go, trigger rollback, komunikasi admin, rencana B jika provider tidak memenuhi syarat.
12. Risiko dan pertanyaan provider: peluang, dampak, mitigasi, owner, cara verifikasi read-only.
13. Pembagian kerja agen: scope, file utama, deliverable, larangan, dependency.
14. Estimasi per task, total, milestone, critical path, pekerjaan paralel.
15. Definition of done yang benar-benar terbukti, bukan asumsi.

Gunakan label Fakta, Temuan, Asumsi, Belum terverifikasi, Keputusan. Sertakan path file lengkap. Jangan memakai placeholder "TBD" tanpa alasan.

==================================================
BAGIAN 2 — PROMPT UNTUK OPENCODE
==================================================

Tulis prompt siap paste untuk OpenCode di dalam blok kode berpagar (gunakan ```text). Prompt harus self-contained: OpenCode tidak melihat percakapan ini dan tidak boleh bergantung pada "lihat rencana induk".

Prompt OpenCode wajib memuat:

- Peran: frontend engineer untuk static export Next.js.
- Misi: mengubah frontend agar bisa di-export statis tanpa menghilangkan fitur.
- Konteks singkat: Next.js 16.4.5, Node 20.20.2, backend API di apibeta, static export, cPanel.
- File yang harus dibaca.
- Batas kepemilikan file: hanya frontend dan template .htaccess/validator frontend.
- Larangan: jangan menyentuh backend, database, deployment produksi, atau mengubah API.
- Daftar task:
  1. next.config.ts: output export, trailingSlash, images.unoptimized, hapus headers().
  2. Hapus connection() dari modul data.
  3. Ganti cache no-store dengan fetch build-time.
  4. Tambahkan BUILD_STRICT dan strict throw.
  5. generateStaticParams untuk skema + dynamicParams false.
  6. Pindahkan searchParams ke client back-link di dalam Suspense.
  7. Admin preview: hapus force-dynamic, generateStaticParams 3 kind.
  8. Preview signed: static shell + client fetch, noindex, no-store, error state.
  9. SEO: sitemap.ts, robots.ts, not-found.tsx, metadataBase, canonical.
  10. .htaccess: header, cache, 404, blokir dotfile/map.
  11. Validator artifact: scripts/validate-export.mjs dengan kriteria yang bisa dipanggil Codex.
  12. Test/verifikasi: build API live, build API mati harus gagal, cek output.
- Kontrak yang harus diikuti:
  - env: BUILD_STRICT=1, NEXT_PUBLIC_API_ORIGIN, API URLs.
  - output: out/, 404.html, route/index.html.
  - validator exit code 0/1 dan output ringkas.
  - build-manifest.json fields.
- Perintah verifikasi yang harus dijalankan.
- Acceptance checklist.
- Format laporan: file yang diubah, test yang dijalankan, hasil, risiko, blocker, next step.
- Aturan berhenti dan bertanya jika menemukan konflik atau file di luar scope.
- Jangan commit/push tanpa instruksi.

==================================================
BAGIAN 3 — PROMPT UNTUK CODEX
==================================================

Tulis prompt siap paste untuk Codex di dalam blok kode berpagar (```text). Prompt harus self-contained.

Prompt Codex wajib memuat:

- Peran: backend engineer Laravel/Filament untuk pipeline build/deploy cPanel-only.
- Misi: membangun trigger, status build, command worker, release, rollback, dan observability tanpa daemon/HTTP build.
- Konteks singkat: Laravel 13, Filament 5, PHP 8.5, cPanel, Node 20.20.2, static export.
- File yang harus dibaca.
- Batas kepemilikan file: hanya backend, migration aditif, command, Filament, script deploy/cron.
- Larangan: jangan mengubah frontend source, database existing, API contract, atau menjalankan build di HTTP request.
- Daftar task:
  1. Tabel/model frontend_builds aditif + migration.
  2. Command frontend:build --once/--force.
  3. Lock + timeout + logging.
  4. Update source mode Git/upload.
  5. npm ci + build dengan env.
  6. Panggil validator frontend.
  7. Release directory + build-manifest.
  8. Switch symlink/rsync + rollback.
  9. Smoke test.
  10. Trigger Filament/observer + coalescing.
  11. Status UI di Filament.
  12. Cleanup/retensi.
  13. Konfigurasi cron.
  14. Test backend untuk command/status/rollback.
- Kontrak yang harus diikuti:
  - tabel frontend_builds: id, status, requested_at, started_at, finished_at, requested_by, source_ref, release_path, manifest_path, log_path, error_message.
  - command: php artisan frontend:build --once.
  - manifest fields.
  - env/paths.
  - status transitions pending -> running -> success/failed.
- Perintah verifikasi yang harus dijalankan.
- Acceptance checklist.
- Format laporan.
- Aturan berhenti jika CommandCode belum memverifikasi cron/Node/Git/symlink/proc_open.
- Jangan commit/push tanpa instruksi.

==================================================
BAGIAN 4 — PROMPT UNTUK COMMANDCODE
==================================================

Tulis prompt siap paste untuk CommandCode di dalam blok kode berpagar (```text). Prompt harus self-contained.

Prompt CommandCode wajib memuat:

- Peran: verification engineer/QA yang membuktikan kelayakan, bukan menambah fitur.
- Misi: verifikasi cPanel, spike static export, test strict build, test pipeline, rollback drill, manual checklist, evidence.
- Konteks singkat: proyek, hosting, kegagalan Node serving, target static export.
- File yang harus dibaca.
- Batas kepemilikan: scripts verifikasi, test, docs/evidence; jangan mengubah frontend/backend produksi.
- Larangan: jangan deploy ke produksi, jangan hapus data, jangan menganggap fitur cPanel tersedia tanpa bukti.
- Daftar task:
  1. Verifikasi cPanel: cron PHP/Node, proc_open, Git, outbound npm/GitHub/fonts, flock, symlink, atomic rename, kuota, tulis docroot, .htaccess.
  2. Spike export: build API live dan API mati; buktikan fallback vs strict.
  3. Test validator artifact.
  4. Test lock/concurrency.
  5. Test build gagal tidak mengubah release.
  6. Test rollback.
  7. Test preview valid/expired/invalid/CORS.
  8. Test header, 404, sitemap, robots.
  9. Manual test matrix minimal 40 kasus.
  10. Evidence report.
- Urutan: verifikasi provider dulu; jika blocker, stop dan laporkan sebelum Codex membangun pipeline.
- Acceptance checklist.
- Format laporan: lingkungan, perintah, hasil, bukti, status Lulus/Gagal/Diblokir, rekomendasi.
- Jangan menandai lulus hanya karena build exit 0.

==================================================
BAGIAN 5 — KONTRAK ANTARAGEN
==================================================

Tentukan dan tuliskan kontrak yang harus dipatuhi ketiga agen:

1. Urutan kerja:
   - CommandCode verifikasi cPanel.
   - OpenCode refactor frontend + validator.
   - Codex pipeline memakai validator dan kontrak build.
   - CommandCode test integrasi + rollback.
2. Kepemilikan file:
   - OpenCode: frontend/**, template .htaccess, validator frontend.
   - Codex: backend/**, migration, deploy/cron scripts.
   - CommandCode: deploy/verification/**, docs/evidence/**, test scripts.
3. Interface:
   - build-manifest.json fields.
   - validator exit code dan output.
   - frontend_builds status.
   - env variables.
   - preview URL/query.
4. Aturan merge:
   - tidak ada dua agen mengedit file yang sama;
   - Codex tidak mengubah frontend;
   - OpenCode tidak mengubah backend;
   - CommandCode tidak mengubah kode produksi.
5. Gate:
   - pipeline belum boleh dianggap selesai sebelum CommandCode menjalankan rollback drill.
   - static export belum boleh dianggap selesai sebelum build API mati terbukti gagal.

==================================================
FORMAT OUTPUT
==================================================

Gunakan Markdown dengan urutan:

# 1. Rencana Induk
# 2. Prompt untuk OpenCode
# 3. Prompt untuk Codex
# 4. Prompt untuk CommandCode
# 5. Urutan Eksekusi dan Handoff

Untuk setiap prompt agen:

- gunakan blok kode berpagar ```text agar mudah disalin;
- prompt harus mandiri, tidak merujuk "di atas" atau "rencana induk";
- ulangi konteks minimum yang diperlukan;
- sebutkan file, task, kontrak, perintah, acceptance, dan format laporan;
- sebutkan apa yang tidak boleh dilakukan;
- sebutkan kapan harus berhenti dan bertanya.

Akhiri dengan:

1. 5 keputusan utama.
2. 5 risiko terbesar.
3. 5 pertanyaan provider paling kritis.
4. Urutan eksekusi 7 hari pertama.
5. Daftar hal yang tidak boleh dilakukan.

PENTING:
- Jangan menganggap cron Node, Git, symlink, atomic rename, proc_open, kuota disk, atau .htaccess tersedia tanpa bukti.
- Jangan menganggap build exit 0 berarti konten benar.
- Jangan menyarankan menghapus preview atau menjalankan Next server di cPanel.
- Jangan menyarankan GitHub Actions/Vercel/VPS.
- Jangan mengubah source code pada tahap ini.
```

---

**Akhir prompt.**
