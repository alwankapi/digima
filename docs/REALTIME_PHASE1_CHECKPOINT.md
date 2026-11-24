# Realtime Phase 1 Checkpoint

## Status: partial refresh terpasang; validasi browser lokal belum dijalankan

Tanggal verifikasi: 2026-11-24. Laravel terpasang: v13.35.0.

## Perubahan

- WorkspaceUpdated memakai ShouldDispatchAfterCommit; rollback membuang event.
- ContentObserver mengirim ke planner_id, editor baru, dan editor lama saat reassignment. Tidak perlu kolom created_by atau migrasi baru.
- Database NotificationSent mengirim event refresh ke channel privat penerima setelah commit.
- Channel user hanya mengizinkan ID sendiri, is_active, dan archived_at kosong.
- workspace.js mengambil HTML melalui URL halaman aktif, termasuk filter, pagination, dan tab; mengganti region bertanda data-workspace-region tanpa location.reload().
- Region daftar My Tasks, review queue, hitungan, planner list, dan detail diperbarui otomatis. Filter form tidak diganti.
- Input/change menandai form kotor sampai reset atau navigasi. Form kotor, fokus aktif, modal, dan popover terbuka menahan penggantian region; bagian baca-saja bertanda region tetap bisa diperbarui.
- Permintaan diserialkan; snapshot usang dilewati bila event baru tiba. Kegagalan jaringan mencoba ulang dengan backoff. Reconnect, tab aktif, dan online memicu sync. Polling terlihat setiap 15 detik sebagai pemulihan event terlewat.
- Notifikasi mengambil daftar server, menghitung ulang badge, mempertahankan dropdown dan filter tab, serta mengikat aksi item baru.
- Respons akses/status 401/403/404/419 atau redirect menonaktifkan submit tanpa menghapus isian.
- Modul notice my-tasks.js dan review-queue.js dihapus; perilaku terpusat pada workspace.js.

## Hasil terverifikasi

- php artisan test --compact tests/Feature/RealtimeWorkspaceTest.php tests/Feature/ProductionReviewWorkflowTest.php: 22 tes, 114 assertion lulus.
- Tes mencakup channel sendiri, lintas pengguna ditolak, guest ditolak, nonaktif/arsip ditolak, reassignment, rollback, notifikasi, serta workflow review.
- node tests/workspace-sync.mjs: lulus. Simulasi Node membuktikan URL filter/pagination dipertahankan, form kotor bertahan setelah blur, reset mengizinkan update. Bukan tes browser nyata.
- Node 22: syntax checks app.js, notifications.js, workspace.js lulus.
- vendor/bin/pint --dirty --format agent: selesai.
- npm run build dengan Node v22.22.3: lulus; bundle app 159.85 kB, gzip 45.05 kB.

## Batas dan pengujian berikutnya

- Belum menguji WebSocket end-to-end dengan dua sesi browser. Jangan menyatakan production-ready berdasarkan tes ini.
- Region yang mengandung isian kotor tidak diganti otomatis; isian tidak ditimpa. Reset/selesaikan form untuk menerapkan snapshot baru.
- Review detail atau edit yang tidak lagi boleh dibuka mendapat pesan status/akses dan submit dinonaktifkan; halaman tidak dialihkan otomatis agar isian bisa disalin.
- Polling mengambil HTML penuh; optimasi endpoint fragmen hanya bila beban membutuhkan.
- Publikasi realtime, kalender, konfigurasi produksi, audit dependensi, dan load testing bukan hasil verifikasi ini.

## Menjalankan lokal

Dari /home/awank/Projects/digima, terminal terpisah:

```sh
php artisan serve --host=127.0.0.1 --port=8000
php artisan reverb:start --host=127.0.0.1 --port=8080
php artisan queue:work
```

Pastikan .env lokal memakai BROADCAST_CONNECTION=reverb, REVERB_HOST=127.0.0.1, REVERB_PORT=8080, REVERB_SCHEME=http, kredensial Reverb cocok, dan VITE_REVERB_* cocok sebelum build. Nilai .env tidak diubah oleh kelanjutan ini.

```sh
export PATH=/home/awank/.nvm/versions/node/v22.22.3/bin:$PATH
npm run build
node tests/workspace-sync.mjs
```

Uji dua sesi terpisah planner/editor: assign, reassign, submit review, revisi, approve, reconnect, kembali ke tab, filter/pagination, scroll horizontal, modal terbuka, dan input yang telah blur. Tidak boleh ada reload otomatis atau kehilangan isian.
