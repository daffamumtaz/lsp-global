# Checklist pengujian manual LSP TIK Global

Status awal 19 November 2026: seluruh kotak di bawah **belum diuji manual**. Catat hasil, tanggal, peramban, akun/role, data uji dan bukti untuk setiap kasus. Gunakan lingkungan lokal dan data uji; jangan menghapus atau mengubah data nyata. Skenario pengiriman eksternal berhenti sebelum tombol kirim pada aplikasi email/WhatsApp.

## Persiapan

- [ ] Jalankan backend dan frontend mengikuti README masing-masing; pastikan API terhubung dan data uji tersedia.
- [ ] Siapkan akun admin berwenang dan akun tanpa hak admin; uji desktop dan ponsel, keyboard dan reduced motion.
- [ ] Catat versi browser, ukuran layar, waktu pengujian dan konfigurasi lingkungan.

## Situs publik

- [ ] Beranda: buka halaman, periksa konten, gambar, tautan, carousel, video, navigasi dan footer; coba konten kosong atau API tidak tersedia.
- [ ] Header: buka setiap menu desktop dan mobile, tutup kembali, gunakan keyboard, pencarian skema, hasil dan kondisi tanpa hasil.
- [ ] Tentang Kami: periksa profil, video, konten panjang/kosong dan struktur organisasi; verifikasi hierarki dan tampilan mobile.
- [ ] Skema: cari, filter kategori/metode/tingkat, gabungkan filter, urutkan, pindah halaman, reset, tanpa hasil, dan refresh/tautan langsung.
- [ ] Detail skema: buka beberapa skema, ganti tab, periksa unit, biaya dan tautan pendaftaran; uji slug tidak ada dan data kosong.
- [ ] Mitra: cari dan periksa detail/tautan; uji tanpa hasil dan nama panjang.
- [ ] Informasi: uji direktori asesor dan TUK, pencarian, filter, urutan dan halaman; pilih TUK pada peta, periksa koordinat kosong serta tampilan mobile.
- [ ] Alur sertifikasi/asesmen: pilih tahapan, navigasikan diagram, periksa cabang dan informasi, keyboard, layar sempit dan keadaan kosong.
- [ ] Galeri: filter/cari, buka gambar/video, navigasi antar-item, tutup dengan tombol dan Escape; uji media kosong atau gagal.
- [ ] Kontak: validasi bidang kosong, email salah, nomor wajib sesuai preferensi, batas pesan, dan periksa draf email/WhatsApp tanpa mengirim; uji peringatan perubahan belum disimpan.
- [ ] Uji halaman tidak ditemukan, refresh dan tautan langsung, kembali/maju browser, ukuran teks 200%, fokus yang terlihat, gambar alternatif, serta tidak ada overflow pada layar sempit.

## Panel administrasi

- [ ] Login dengan kredensial benar/salah; logout, sesi berakhir, akses tanpa login dan akses akun tanpa hak admin; uji MFA jika diaktifkan.
- [ ] Dashboard: periksa statistik, aksi cepat, pesan dan riwayat sesuai data aktual.
- [ ] Akun admin: buat, ubah, cari/filter dan nonaktifkan akun uji; verifikasi pembatasan hak dan perlindungan akun sendiri.
- [ ] Identitas, judul bagian, landing page dan Tentang Kami: ubah data uji, simpan, refresh, periksa situs publik, validasi input dan batal tanpa menyimpan.
- [ ] Struktur organisasi: tambah/ubah/nonaktifkan jabatan dan anggota, atur hierarki, uji parent tidak sah/siklus dan preview sebelum/sesudah simpan.
- [ ] Skema sertifikasi dan kategori: tambah/ubah/hapus data uji, kategori, unit dan harga; uji kolom wajib, duplikasi, filter, ekspor dan perubahan pada situs.
- [ ] Asesor: tambah/ubah/nonaktifkan data uji, nomor dan masa berlaku sertifikat; uji duplikasi, tanggal batas, pencarian dan ekspor.
- [ ] Mitra/TUK: tambah/ubah/nonaktifkan data uji, koordinat valid/tidak valid/kosong, preview, pencarian dan tampilan peta publik.
- [ ] Galeri: tambah/ubah/nonaktifkan gambar dan video uji, format/ukuran tidak valid, urutan, preview dan tampilan publik.
- [ ] Alur asesmen: tambah/ubah alur, aktor, tahap, langkah dan koneksi; urutkan, preview, publikasi/nonaktifkan; uji relasi tidak valid dan data kosong.
- [ ] Pesan masuk: periksa daftar, baca/status, filter dan aksi yang tersedia menggunakan data uji.
- [ ] Riwayat aktivitas dan ekspor: verifikasi perubahan tercatat, filter dan file ekspor sesuai hak akses.
- [ ] Untuk semua formulir: simpan nilai valid, coba nilai kosong/panjang/tidak valid, batal, konfirmasi aksi penghapusan, refresh dan periksa persistensi; pastikan pesan kesalahan dapat dipahami.

## Pencatatan hasil

Untuk setiap kegagalan catat ID skenario, langkah reproduksi, hasil yang diharapkan dan aktual, akun/role, waktu, browser, screenshot dan apakah terjadi lagi setelah refresh. Tandai Lulus, Gagal, Diblokir atau Tidak berlaku; jangan menandai lulus hanya karena tes otomatis lulus.

## Hasil pengujian mandiri 19 November 2026

Lingkungan: backend Laravel dengan SQLite terpisah di `/tmp`, frontend lokal dan Chromium headless. Data dibuat khusus untuk pengujian. Ini belum merupakan pengujian menyeluruh.

- **Lulus:** API landing merespons 200; situs beranda dan halaman kontak dibuka. Formulir kontak dengan data valid menghasilkan status draf siap tanpa mengirim pesan.
- **Lulus:** pencarian TUK dengan kata kunci yang tidak cocok menampilkan kondisi tanpa hasil; memilih tahap Verifikasi Administrasi membuka isi tahap yang sesuai.
- **Lulus:** akun admin uji dapat masuk dan melihat dashboard. Menambahkan TUK uji menampilkan notifikasi berhasil, baris baru di admin dan nama yang sama di halaman informasi publik.
- **Lulus (otomatis):** tes browser peta TUK dan mitra pada lebar 320, 390, 768, 1440 dan 1920 piksel, termasuk filter, keyboard, zoom, data tanpa lokasi dan kondisi kegagalan yang disimulasikan.
- **Belum dapat disimpulkan:** tes browser beranda mengharapkan tepat delapan ulasan, sedangkan fixture database uji menghasilkan tiga atau sepuluh; tidak ada bukti bahwa perbedaan jumlah ini merupakan cacat produk. Tes belum menyelesaikan semua asersinya.
- **Belum diuji:** sebagian besar CRUD admin, hak akses negatif, MFA, media, detail skema dengan data, preview admin, seluruh alur keyboard dan audit UX visual menyeluruh. Semua kotak di atas tetap terbuka untuk pengujian lengkap.

### Perluasan pengujian browser

- **Lulus:** admin mengubah data skema dan format harga, pilihan KKNI, preview media galeri, bagian mitra dan layout editor pada layar kecil. Ekspektasi tes untuk teks bantuan unggahan video diperbarui sesuai batas yang sekarang berlaku; tes kemudian lulus.
- **Lulus:** kategori skema dibuat, diubah dan dihapus pada database uji; data publik serta persyaratan dasar dan administrasi diperiksa pada desktop dan mobile.
- **Lulus:** preview Filament untuk data TUK tersimpan dan draf, pembatalan, reload, serta draf alur asesmen tanpa penulisan ke database. Tes terpisah memeriksa origin dan sumber pesan, revisi kedaluwarsa dan validasi data.
- **Lulus:** galeri foto/video pada 375 dan 1440 piksel; video profil pada 390 dan 1440 piksel, termasuk play/pause/seek dan pesan saat media gagal.
- **Lulus:** stepper sertifikasi, navigasi keyboard dan overflow pada 320, 375, 768, 1024, 1440 dan 1920 piksel. Pengujian tipografi dan reduced motion lulus pada 375, 768, 1024 dan 1440 piksel menggunakan skema uji.
- **Pengaturan pengujian:** `ADMIN_PREVIEW_ORIGIN` harus sesuai saat build frontend karena CSP `frame-ancestors` disusun saat build. Tes preview yang pertama kali gagal lulus setelah build menggunakan origin yang sama dengan admin uji.
- **Batas:** hasil ini belum membuktikan seluruh kombinasi data, browser, operasi CRUD, peran, MFA, integrasi eksternal, atau aksesibilitas WCAG. Checklist tetap harus dijalankan; audit visual hanya mencakup pemeriksaan awal beranda mobile, bukan seluruh layar.

### Audit QA lanjutan

Lihat [laporan audit](testing-audit-report.md) untuk inventaris, bukti dan status lengkap sementara. Regresi terbaru: 71 tes frontend lulus, 240 tes backend lulus dan lima PostgreSQL/concurrency dilewati. Axe otomatis pada sembilan route publik dengan reduced motion tidak melaporkan violations, tetapi beberapa pemeriksaan memerlukan tinjauan manual; ini bukan sertifikasi WCAG. Checklist tetap terbuka sampai setiap alur dan kondisi yang tercantum benar-benar diverifikasi.

- Agent Browser: asesor uji berhasil dibuat, diubah dan tampil di situs publik, lalu dihapus dengan konfirmasi pada SQLite terisolasi. Ringkasan jumlah terbukti diperbarui pada polling lima detik; pemeriksaan sebelumnya menggunakan pencocokan teks yang keliru. Jangan tandai seluruh modul asesor selesai.
