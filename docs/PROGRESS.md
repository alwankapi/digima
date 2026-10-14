# DIGIMA — Progres Implementasi

Diperbarui 13 Oktober 2026. Sumber requirement: Final PRD v3 dan rencana implementasi dari kajian folder Drive `digima website`.

## Status

| Tahap | Status |
|---|---|
| 0 Baseline dan inspeksi proyek | Selesai untuk fondasi; konflik PRD/desain tetap dicatat di bawah |
| 1 Design foundation | Login dan shell responsif selesai; komponen form/tabel/badge/modal awal tersedia. Komponen detail seperti multi-select/drawer/filter operasional dilengkapi bersama modul pemakainya |
| 2 Login dan akses | Selesai: autentikasi, lima role, akses route, profil, seeder development |
| 3 User Management/Master Data | Selesai: CRUD pengguna, akses kampus Admin Social Media, empat kategori master, audit perubahan, serta validasi server |
| 4 Content Planning dasar | Selesai: CRUD konten milik Content Planner, filter, master data, platform multi-pilih, priority To Do, audit, dan isolasi data per planner |
| 5 Assignment Editor dan Tugas Saya | Selesai: assign/reassign Editor pada konten Filmed/OnProgress, transisi status otomatis, validasi role Editor aktif, halaman Tugas Saya dengan isolasi data per Editor, pengecekan kepemilikan di server, dan audit activity |
| 6 Produksi Editor dan Review | Perbaikan 14 Oktober: satu Link Asset folder milik Planner, lokasi hasil + konfirmasi unggahan + catatan Editor, validasi submit, komentar/timestamp bersejarah di ActivityLog, approve kosong valid. 128 tests/699 assertions lulus, Pint/build berhasil. Acceptance browser produksi/review dan izin Drive belum diverifikasi; belum ditutup penuh |
| 7A Brief PDF | Selesai: PDF generator dengan DomPDF, hak akses Content Planner pemilik dan Editor yang ditugaskan, branding Royal Blue, data konten lengkap, tombol unduh di detail konten, validasi backend, 7 feature tests |
| 7B Task Force & Admin Social Media | Selesai: Task Force submit konten jadi (status Done), Admin Social Media manage Link Upload (campus-scoped), status transitions Done→Scheduled→Uploaded, notifications, activity log. Backend logic complete; frontend views complete (Tahap 8) |
| 8 Frontend Task Force & Admin SM | Selesai: 7 views (task-force index/create/show, admin-social-media index/show), 12 feature tests (41 assertions), ActivityLog schema fix, authorization enforcement. Task Force dan Admin Social Media fully functional |
| 9A Publish Calendar & Marcom | Hardening dan usability fixes lulus (113 tests, 587 assertions); browser navigasi/halaman baca lima role desktop/mobile lulus. Browser mutasi masih pending, belum ditutup penuh. Audit: `docs/TAHAP9A_USABILITY.md` |
| 9B Dashboard & Asset Library | Ditunda sampai perbaikan produksi Editor/review Planner selesai, termasuk acceptance browser |
| 10 Notifikasi/history | Fondasi notifikasi dan login log tersedia. Notifikasi workflow produksi, review, scheduled, uploaded aktif. Reminder belum dibuat |
| 11 QA keseluruhan/deployment | Baru verifikasi fondasi; bukan penerimaan aplikasi lengkap |

## Keputusan yang dipertahankan

- PRD v3 menentukan fungsi; master Royal Blue menentukan sistem visual.
- Referensi CP dashboard mempunyai grafik, tetapi baseline PRD melarang grafik CP. Implementasi dashboard operasional nanti mengikuti PRD kecuali ada perubahan requirement eksplisit.
- Hapus user dan aktivasi ulang Canceled di prototipe belum masuk baseline PRD.
- Priority hanya To Do, reminder lima menit, field wajib jalur eksternal, status awal jalur eksternal, serta syarat Link Upload menuju Uploaded masih perlu keputusan pada tahap modul terkait.
- Link Upload banyak sesuai PRD; tidak menyalin batas satu link dari prototipe.
- Form login memakai email karena model existing belum mempunyai username.
- Logo diambil dari byte gambar tertanam di HTML login, tanpa menggambar ulang. Font Open Sans dibundel agar UI tidak bergantung CDN saat dipakai di jaringan lokal.
- `.env` pengguna tidak diubah. `.env.example` memakai PostgreSQL dan locale Indonesia. Database uji terpisah dari database pengguna.

## Paket pengerjaan berikutnya

1. Tutup QA browser mutasi Tahap 9A (assignment/reschedule/review/Link Upload, banyak event/filter). Navigasi dan halaman baca lima role desktop/mobile sudah dicek, server lokal merespons.
2. Pertahankan kandidat debug user ID 6, campus ID 4, pivot ID 2 sampai provenance terbukti; tidak ada record dihapus.
3. Tahap 9B: Dashboard Admin Social Media & Task Force dan Asset Library, setelah penerimaan 9A.

Verifikasi 9A terbaru: `php artisan test` lulus 113 tests/587 assertions; Pint dan Vite build berhasil; route list 51 routes. Browser dan data actual tercatat pada `docs/TAHAP9A_USABILITY.md`; acceptance mutasi browser tersisa.

Jangan menjalankan reset database untuk melanjutkan tahap. Akun testing memakai Seeder yang sudah tersedia, bukan script provisioning tambahan.

## Bukti verifikasi fondasi

- PHPUnit: **71 tests passed, 346 assertions** (59 existing + 12 Tahap 8); mencakup seluruh role, autentikasi, throttle, penolakan akun nonaktif, profil, isolasi notifikasi, assignment Editor, isolasi tugas Editor, validasi role, update produksi Editor, submit review, Content Planner review (approve/revise), catatan revisi wajib, notifikasi workflow, isolasi data per Editor dan Content Planner, brief PDF (Content Planner pemilik, Editor assigned, 403 untuk user tanpa hak, PDF memuat content_code dan title, konten tanpa Editor, Super Admin ditolak), Task Force workflow (submit, isolation, section forge prevention), Admin Social Media (campus scope, link upload unique, status transitions, activity log, notifications 2x, authorization 403), dan seeder.
- Dependency: barryvdh/laravel-dompdf ^3.1 untuk PDF generation (pure PHP, no external dependencies).
- Migration: revision_notes field ditambahkan ke contents table; task_force_id dan link_uploads table ditambahkan tahap 7B (syntax valid, migration executed).
- Tahap 7B: Task Force workflow (submit konten jadi, status Done, content_code TF-YYYYMM-####), Admin Social Media (campus-scoped access, Link Upload CRUD, status transitions Done→Scheduled→Uploaded), notifications (ContentScheduled, ContentUploaded), activity logging. Backend complete; views complete Tahap 8.
- Tahap 8: 7 frontend views (task-force: index/create/show, admin-social-media: index/show), 12 feature tests (41 assertions), ActivityLog schema synchronization (actor_id, subject_type, subject_id, properties), authorization enforcement Task Force & Admin SM.
- Notification bug fixed: `DatabaseNotification` instantiation error diganti dengan proper notification classes.
- Vite production build berhasil (765ms); logo dan font lokal disertakan.
- PHP diformat memakai Pint (5 files fixed Tahap 8: whitespace, concat_space, fully_qualified_strict_types, ordered_imports).
- Test database: SQLite in-memory. Browser check memerlukan PostgreSQL connection aktif (session storage gagal tanpa database).
- Browser Chromium: login/logout, riwayat login, profil, navigasi mobile, serta dialog konfirmasi berhasil diuji pada viewport 1440×900 dan 390×844 di tahap sebelumnya. Tidak ada error JavaScript atau overflow horizontal pada halaman yang diuji.
- Route verification tahap 7B/8: 4 routes Task Force, 5 routes Admin Social Media + Link Upload, no syntax errors (php -l all controllers).
