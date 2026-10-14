# Tahap 9A — Audit penggunaan setelah hardening

Tanggal: 13 Oktober 2026. Tahap 9B tidak dimulai.

## Penyebab actual

Audit database aplikasi read-only; tidak membaca password/hash, tidak membuat konten debugging, tidak mengubah assignment/ownership.

- Admin Social Media `admin-social-media@digima.test` (ID 4) hanya ditugaskan kampus UBSI (ID 1). Konten CNT-20261013-0001 di UBSI bertanggal 21 Oktober 2026 masih `to-do`, tidak memenuhi aturan publikasi Done/Scheduled/Uploaded. Marcom CNT-20261013-0002 bertanggal 17 Oktober 2026 berstatus `scheduled`, tetapi kampus UNM (ID 2) di luar scope akun. Akun Admin Social Media ID 6 ditugaskan kampus ID 4, tanpa konten. Kandidat debug tetap dipertahankan.
- Task Force `task-force@digima.test` (ID 5): tidak ada konten milik akun; kedua record memiliki `task_force_id = null`. Query Konten Jadi dan kalender konsisten: ownership dan section Task Force wajib.
- Editor `editor@digima.test` (ID 3): kedua record memiliki `editor_id = null`. Konten DIGIMA belum ditugaskan; Marcom tidak menggunakan produksi Editor. Query tugas tidak memiliki bug status/ownership yang terbukti.
- Super Admin (ID 1): dua event Oktober muncul benar. Detail sebelumnya berupa daftar tanpa pola grid/data-row existing, tanpa riwayat aktivitas dan perlindungan layout teks panjang.
- URL/filter sesi browser pengguna sebelumnya tidak tersedia. Audit/browser sekarang memakai Oktober 2026 tanpa filter konten. Bukan bukti filter sesi sebelumnya.

## Perbaikan

- Tambahkan menu Publikasi dan Review. Link Dashboard, Tugas Saya, Konten Jadi, Review menggunakan route name operasional existing. Sidebar desktop dan drawer mobile memakai layout yang sama dan enum role database (`admin-social-media`, `task-force`, `editor`, `content-planner`, `super-admin`). Active state Publikasi/Review diperbaiki. Authorization endpoint tidak dilonggarkan.
- Empty state kampus belum ditugaskan dan periode kosong, tombol Bulan ini, reset filter termasuk campus_id, link Konten Jadi/Kirim Konten Jadi.
- Empty state Editor membedakan filter kosong, menjelaskan assignment; detail Content Planner menampilkan Editor ID/email dan alasan belum menjadi tugas. Assignment create/detail diuji tanpa mengubah data aplikasi.
- Detail Super Admin: panel/grid/data-row Royal Blue existing, tanggal/platform/tim/brief/asset, placeholder `—`, wrapping, riwayat kedua format subject_type. URL asset hanya menjadi link untuk HTTP/HTTPS. Tetap read-only. Detail Content Planner existing tidak memakai tab, sehingga tidak menambahkan pola tab baru.
- Bug tambahan ditemukan oleh test: Publikasi list/detail 500 untuk Done tanpa publication_date. Format tanggal sekarang null-safe dan menampilkan Belum dijadwalkan.
- Scope kalender tidak diubah: Admin Social Media kampus berizin dan status publikasi; Task Force milik sendiri; Content Planner milik sendiri; Super Admin semua.

## Menu final

- Admin Social Media: Dashboard, Publikasi, Publish Calendar.
- Task Force: Dashboard, Konten Jadi, Publish Calendar.
- Editor: Dashboard, Tugas Saya.
- Content Planner: Dashboard, Content Planning, Review, Publish Calendar, Asset Library existing (tetap di luar scope).
- Super Admin: Dashboard, User Management, Master Data, Publish Calendar, Activity History.

## Verifikasi teramati

- `php artisan test`: 113 tests passed, 587 assertions. SQLite in-memory terisolasi.
- Regression file Stage9AUsabilityTest: 6 tests, 87 assertions; suite existing mencakup assignment/review/reschedule/Marcom/Link Upload.
- `php vendor/bin/pint --format agent`: passed.
- `npm run build`: passed, Vite 8.3.4.
- `php artisan route:list --except-vendor`: 51 routes, bukan klaim lama 55.
- Chrome actual, login lima akun existing, viewport 1440x900 dan 390x900. Content Planning, Review, Publikasi, Konten Jadi, Tugas Saya dan kalender dibuka. Super Admin/Content Planner melihat dua event; Admin Social Media/Task Force nol sesuai data. Editor Calendar 403. Drawer mobile terbuka; tidak ada horizontal overflow pada halaman tersebut. Detail Super Admin diperiksa desktop/mobile dan screenshot, tanpa form perubahan tanggal.
- Artefak lokal: /tmp/digima-browser-qa.json, /tmp/digima-calendar-detail-1440.png, /tmp/digima-calendar-detail-390.png. Browser hanya membaca konten; login menulis session/login history melalui workflow auth normal.
- Browser belum menguji mutasi create/assignment/reschedule/review/Link Upload, overflow dengan banyak event, dan semua kombinasi filter. Mutasi/scope diuji feature tests. Tahap 9A belum ditutup penuh sebelum acceptance tersisa tersebut.

## Data yang perlu keputusan pengguna

- Selesaikan workflow konten UBSI agar masuk status publikasi; jangan ubah status hanya untuk mengisi kalender.
- Bila akun Admin Social Media memang bertanggung jawab UNM, Super Admin perlu menugaskan UNM melalui User Management. Tidak dilakukan otomatis.
- Task Force perlu mengirim konten jadi melalui halaman existing; ownership dicatat oleh workflow.
- Content Planner perlu memilih Editor saat create atau assign pada Filmed/On Progress. Tidak mengassign seluruh konten ke akun testing.
- Kandidat debug tidak dihapus; provenance belum terbukti.
