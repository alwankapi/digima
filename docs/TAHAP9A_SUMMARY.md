# Tahap 9A — Publish Calendar dan Marcom

Tanggal verifikasi: 13 Oktober 2026.

## Status

Backend dan automated suite lulus. Audit penggunaan terbaru dan browser navigasi/halaman baca lima role desktop/mobile selesai; lihat `docs/TAHAP9A_USABILITY.md`. QA browser mutasi/filter/overflow masih tersisa, sehingga Tahap 9A belum ditutup penuh. Dashboard dan Asset Library di luar scope; Tahap 9B belum dimulai.

## Publish Calendar

- Content Planner melihat konten sendiri; Task Force melihat konten sendiri; Admin Social Media hanya kampus yang ditugaskan; Super Admin melihat kalender dan detail read-only. Editor mendapat 403.
- Event memakai detail route sesuai role, termasuk event overflow melalui elemen `details`; bukan link `#`.
- Filter: tahun 2000–2100, bulan 1–12, status dan section yang didukung, kampus valid, pencarian maksimal 200 karakter. `campus_id` didukung bersama alias legacy `campus`. Filter kampus tanpa hak untuk Admin Social Media mendapat 403.
- Reschedule dan edit konten memakai `PublicationSchedule::change()`: transaksi, log tanggal lama/baru, tanpa log reschedule/notifikasi bila tanggal sama, status normal tetap.
- Tanggal publikasi tersimpan tidak boleh dihapus. Notifikasi reschedule hanya ke Content Planner, tidak ke actor sendiri.

## Marcom

- Link Content/Asset berupa URL valid dan brief wajib; Editor serta status tidak boleh dikirim sebagai input form Marcom.
- Marcom tidak mengikuti produksi Editor, submit review, review/approve/revise, assignment/reassignment. Endpoint menolak request; daftar tugas/review mengecualikan Marcom.
- Marcom tanpa tanggal mulai Done; dengan tanggal mulai Scheduled. Penjadwalan pertama melalui edit mengubah Done ke Scheduled dengan log status terpisah. Reschedule biasa mempertahankan status.
- Konversi konten reguler ke Marcom ditolak bila mempunyai Editor atau status workflow yang tidak kompatibel. Ownership controller tetap dipakai; tidak ada policy terpusat baru.
- Link Upload tetap mengikuti scope kampus dan status Done/Scheduled/Uploaded. Penghapusan link terakhir kembali ke Scheduled bila bertanggal, atau Done bila tanpa tanggal.

## Data debug

Tidak ada data dihapus. Kandidat dari pemeriksaan sebelumnya: user ID `6` (`nader.brooke@example.org`), campus ID `4` (`ksx`), pivot ID `2`; timestamp `2026-10-13 08:16:53 UTC`. Identitas sebagai data debug belum terbukti. Pemeriksaan tambahan sessions/password reset untuk user tersebut dan antrean jobs/failed_jobs menghasilkan nol, tetapi bukan bukti provenance. Jangan menghapus berdasarkan tebakan nama/email. Tidak menjalankan `migrate:fresh`.

## Verifikasi

- `php artisan test`: **113 tests passed, 587 assertions**; database test SQLite in-memory. Menggantikan klaim lama 107/496 yang outputnya tidak terverifikasi.
- `php vendor/bin/pint --format agent`: passed.
- `npm run build`: berhasil dengan Vite 8.3.4.
- `php artisan route:list --except-vendor`: 51 routes, bukan 55.
- Server `http://127.0.0.1:8000/login` merespons. Chrome login lima role dan halaman baca/navigasi desktop/mobile terverifikasi; detail batasan di `docs/TAHAP9A_USABILITY.md`.

## Sisa sebelum penerimaan

1. QA navigasi/halaman baca desktop/mobile lima role selesai; Editor Calendar 403 terverifikasi. Lanjutkan acceptance browser mutasi tanpa data dummy di database aplikasi.
2. Periksa event overflow, filter, dialog tanggal, feedback validasi, form Marcom, serta Link Upload lewat browser.
3. Bila provenance data debug tersedia, verifikasi ulang semua dependensi sebelum cleanup terbatas pada record terbukti.
4. Tandai Tahap 9A selesai hanya sesudah seluruh persyaratan diverifikasi.
