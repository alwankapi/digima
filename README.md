# DIGIMA — Fondasi Desain dan Autentikasi

Paket tahap 1–7A untuk proyek Laravel existing. Laravel 13.35, PostgreSQL sebagai target database, Blade, Vite, dan tema Royal Blue dari referensi proyek. PHP minimal 8.3; dependency development tertentu dapat memerlukan versi lebih tinggi sesuai hasil `composer check-platform-reqs`.

## Sudah berfungsi

- Login email/password, logout dengan konfirmasi, validasi berbahasa Indonesia, throttle per email/IP, dan session regeneration.
- Lima role: Super Admin, Content Planner, Editor, Admin Social Media, Task Force.
- Menu berbeda per role serta pemeriksaan akses URL di server. Role tidak dipilih lewat halaman login.
- Penolakan login akun nonaktif atau belum mempunyai role; sesi akun yang dinonaktifkan juga ditolak pada request berikutnya.
- Sidebar, header, dropdown profil, navigasi mobile, logo asli, dan font Open Sans yang dibundel lokal.
- Edit nama/email sendiri; role, kampus, status aktif, affiliation dan password tidak dapat diubah melalui request profil.
- Aktivitas login berhasil/gagal untuk Super Admin, disimpan di database dan dipaginasi.
- User Management untuk Super Admin: daftar, pencarian, filter role/kampus/afiliasi, detail, tambah, edit, aktif/nonaktif, akses kampus Admin Social Media, serta audit perubahan.
- Master Data untuk Super Admin: Jenis Konten, Content Pillar, Talent per kampus, dan Platform; tersedia pencarian, tambah, edit, hapus, validasi duplikat, serta audit perubahan.
- Content Planning untuk Content Planner: daftar dan filter konten sendiri, buat/edit/detail konten, platform multi-pilih, master data, link referensi, priority To Do, dan audit perubahan.
- Assignment Editor: Content Planner dapat assign/reassign Editor pada konten Filmed atau On Progress; status otomatis berubah dari Filmed ke On Progress saat pertama kali assign; validasi role Editor aktif; audit activity tersimpan.
- Tugas Saya untuk Editor: daftar konten yang di-assign ke Editor login, filter status, detail tugas dengan informasi produksi; isolasi data per Editor dengan pengecekan kepemilikan di server.
- Produksi Editor: Editor dapat memperbarui link asset Google Drive, tanggal syuting, dan catatan produksi pada konten miliknya dengan status On Progress atau Revision; validasi link asset sebelum submit review; transisi On Progress/Revision → For Review dengan notifikasi database ke Content Planner.
- Review Content Planner: halaman review untuk konten status For Review/Revision milik Content Planner; keputusan setujui (For Review → Approved) atau minta revisi (For Review → Revision dengan catatan wajib); notifikasi database ke Editor; isolasi data per Content Planner.
- Panel notifikasi menggunakan tabel Laravel notifications; filter, tandai dibaca, dan hapus notifikasi dibaca milik sendiri. Notifikasi workflow produksi dan review aktif menggunakan notification classes.
- Brief PDF: Content Planner pemilik dan Editor yang ditugaskan dapat mengunduh brief konten dalam format PDF dengan branding Royal Blue DIGIMA; tombol unduh tersedia di halaman detail konten; hak akses divalidasi di backend; PDF memuat data lengkap konten termasuk informasi produksi, jadwal, brief, referensi, dan catatan.
- Task Force: kirim konten jadi dengan link asset, kampus, platform, dan tanggal publikasi; bagian otomatis "Task Force"; status langsung Done; content code TF-YYYYMM-####; isolasi data per Task Force; daftar, form, dan detail konten jadi tersedia.
- Admin Social Media: kelola publikasi konten dengan akses terbatas per kampus yang ditugaskan; manage Link Upload untuk setiap platform (create/update/delete); status transition Done→Scheduled→Uploaded; indikator konten yang belum upload; konfirmasi sebelum hapus link; status revert otomatis bila link terakhir dihapus; notifikasi ke Content Planner untuk status transitions.
- Seeder kampus dan akun development; seeder tidak mereset password atau data akun yang sudah ada.

## Batas tahap ini

Dashboard operasional, Marcom workflow, Publish Calendar, dan Asset Library belum diimplementasikan. Menu yang belum selesai menampilkan pemberitahuan jujur bahwa fitur belum tersedia. Tidak ada KPI atau record konten palsu.

Hak akses dalam paket ini mencakup autentikasi, route role, profil, notifikasi, User Management, Master Data, Content Planning, assignment Editor, produksi Editor, review Content Planner, brief PDF, Task Force workflow, dan Admin Social Media publication management. Publish Calendar tersedia di menu tetapi belum functional.

## Menggunakan hasil ini

Ekstrak ke folder terpisah terlebih dahulu dan bandingkan dengan proyek Anda. ZIP tidak membawa `.env`, database, `vendor`, `node_modules`, session, atau log. Simpan `.env` lama Anda; jangan menimpanya. Aset frontend hasil build disertakan, sehingga halaman dapat dibuka setelah setup PHP/database tanpa menjalankan Vite development server.

Dari root proyek:

```bash
composer install
```

Jika folder hasil ekstraksi belum memiliki `.env`:

```bash
cp .env.example .env
php artisan key:generate
```

Jika menggunakan `.env` existing, pertahankan `APP_KEY` yang sudah ada. Sesuaikan konfigurasi berikut dengan database lokal Anda. Database `digima` harus sudah dibuat melalui PostgreSQL/DBeaver.

```dotenv
APP_NAME=DIGIMA
APP_ENV=local
APP_URL=http://127.0.0.1:8000
APP_LOCALE=id
APP_FALLBACK_LOCALE=id

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=digima
DB_USERNAME=postgres
DB_PASSWORD="isi_password_postgresql_Anda"

SESSION_DRIVER=database
CACHE_STORE=database
DIGIMA_DEVELOPMENT_PASSWORD="tentukan_password_testing_minimal_12_karakter"
```

`DB_PASSWORD` dan password akun DIGIMA berbeda fungsi. Jangan memakai teks contoh tersebut sebagai password sebenarnya. Pengaturan SQLite dari ZIP awal tidak otomatis terhubung ke server PostgreSQL Anda.

Aktifkan ekstensi PHP `pdo_pgsql`. Kemudian:

```bash
php artisan config:clear
php artisan migrate
php artisan db:seed
php artisan db:seed --class=DevelopmentUserSeeder
php artisan serve
```

Migration tambahan bersifat incremental; tidak memakai `migrate:fresh`. Pengguna lama memperoleh status tidak aktif dan role kosong sampai ditetapkan secara eksplisit; akun lama tidak otomatis diberikan izin operasional. Sebelum menjalankan migration pada database yang berisi data penting, simpan backup.

Buka **http://127.0.0.1:8000/login**. Password semua akun development di bawah mengikuti `DIGIMA_DEVELOPMENT_PASSWORD` yang Anda tentukan saat pertama dibuat.

| Role | Email |
|---|---|
| Super Admin | `super-admin@digima.test` |
| Content Planner | `content-planner@digima.test` |
| Editor | `editor@digima.test` |
| Admin Social Media | `admin-social-media@digima.test` |
| Task Force | `task-force@digima.test` |

Akun Admin Social Media development ditugaskan ke UBSI. Seeder hanya berjalan pada lingkungan local/testing, memerlukan password minimal 12 karakter, dan tidak mengubah akun yang sudah ada. `db:seed` biasa hanya menyiapkan kampus. Jangan gunakan akun development untuk deployment produksi.

## Pengembangan frontend

Build sudah disertakan. Saat mengubah CSS/JavaScript:

```bash
npm ci --ignore-scripts
npm run build
```

Atau jalankan `npm run dev` di terminal lain saat `php artisan serve` berjalan. Node harus memenuhi batas versi package Vite dalam lockfile. `resources/css/login.css` mempertahankan CSS login referensi; `app.css` memakai token master untuk shell aplikasi. Font dibundel lokal beserta lisensinya di `resources/fonts/OFL.txt`.

## Tahap 9A: Publish Calendar dan Marcom

Calendar memakai scope role/ownership/kampus, detail Super Admin read-only, link event overflow, dan validasi filter server. Reschedule bersama edit konten mencatat tanggal lama/baru; tanggal sama tidak memicu log reschedule/notifikasi; tanggal tersimpan tidak boleh dihapus.

Marcom wajib brief dan link asset valid, tanpa Editor/produksi/review. Tanpa tanggal berstatus Done; dengan tanggal Scheduled. Penjadwalan pertama lewat edit mengubah Done ke Scheduled; perubahan tanggal berikutnya menjaga status. Link Upload tetap campus-scoped.

Audit penggunaan 9A: navigasi operasional diperbaiki, kalender kosong dijelaskan berdasarkan scope/data actual, detail Super Admin dirapikan. Browser desktop/mobile lima role sudah dicek untuk navigasi dan halaman baca; browser mutasi workflow masih pending, sehingga Tahap 9A belum ditutup penuh. Dashboard dan Asset Library di luar scope; Tahap 9B belum dimulai. Kandidat debug tidak dihapus. Detail: `docs/TAHAP9A_USABILITY.md`.

## Pengujian

```bash
php artisan test --compact
```

Pengujian otomatis memakai SQLite in-memory seperti konfigurasi PHPUnit bawaan, bukan database PostgreSQL pengguna. PHP memerlukan `pdo_sqlite` untuk test suite tersebut. 113 tes / 587 assertion lulus pada verifikasi penggunaan Tahap 9A tanggal 13 Oktober 2026. Database aplikasi diperiksa read-only dan browser memakai akun existing; feature tests tetap terisolasi.

## File penting

- `routes/web.php`: endpoint login, role workspace, profil, notifikasi, content planning, dan my-tasks.
- `app/UserRole.php`: lima role, nama menu, dan penjelasan akses.
- `app/Http/Middleware`: pemeriksaan akun aktif dan role route.
- `app/Http/Requests/Auth/LoginRequest.php`: autentikasi dan throttle.
- `app/Http/Controllers/ContentPlanningController.php`: CRUD konten dan assignment Editor.
- `app/Http/Controllers/MyTasksController.php`: daftar dan detail tugas Editor.
- `database/migrations`: data akun, kampus, akses kampus, login activity, notifications, contents, dan index editor.
- `database/seeders`: kampus serta akun development.
- `resources/views/layouts/app.blade.php`: shell bersama.
- `resources/views/auth/login.blade.php`: tampilan login referensi.
- `resources/views/content-planning`: view Content Planner dengan assignment form.
- `resources/views/my-tasks`: view Editor untuk tugas yang di-assign.
- `docs/PROGRESS.md`: status tahap dan langkah berikutnya.
- `docs/design-reference`: referensi asli yang sudah ada dalam ZIP pengguna.

Laravel Boost sudah dipasang sebagai dependency development. Resolusi dependency dikunci dengan platform PHP 8.3 agar tidak menaikkan kebutuhan PHP aplikasi secara tidak sengaja. `AGENTS.md` asli dipertahankan; guideline hasil Boost tercatat pada `CLAUDE.md` sesuai deteksi installer.
