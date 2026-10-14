# Tahap 6: Produksi Editor dan Review Content Planner — Implementasi Selesai

Diperbarui: 13 Oktober 2026

## Yang Diimplementasikan

### 1. Editor Production Updates
**Controller:** `MyTasksController` ditambahkan 3 metode baru:
- `edit()`: form edit produksi, hanya On Progress/Revision
- `update()`: simpan asset link, tanggal syuting, catatan produksi
- `submitReview()`: transisi On Progress/Revision → For Review dengan validasi asset link

**Request:** `UpdateProductionRequest`
- Validasi URL asset link
- Validasi tanggal syuting
- Max length catatan produksi 5000 karakter

**Views:**
- `my-tasks/edit.blade.php`: form update produksi dengan revision notes alert
- `my-tasks/show.blade.php`: ditambah tombol Edit Produksi dan Kirim ke Review, tampilan asset link dan revision notes

**Aturan Bisnis:**
- Editor hanya dapat edit konten miliknya sendiri
- Edit hanya diizinkan pada status On Progress atau Revision
- Submit review memerlukan asset link valid (URL check)
- Notifikasi otomatis ke Content Planner saat submit

### 2. Content Planner Review
**Controller:** `ContentPlanningController` ditambahkan 3 metode baru:
- `review()`: list konten For Review/Revision milik Content Planner
- `reviewShow()`: detail konten untuk review
- `reviewDecision()`: approve atau request revision

**Request:** `ReviewContentRequest`
- Validasi decision: approve atau revise
- Revision notes wajib jika decision = revise
- Max length 5000 karakter

**Views:**
- `content-planning/review.blade.php`: daftar konten untuk review
- `content-planning/review-detail.blade.php`: detail konten dengan form keputusan review, JavaScript toggle catatan revisi

**Aturan Bisnis:**
- Content Planner hanya review konten miliknya
- Hanya status For Review yang dapat direview
- Approve: For Review → Approved, revision_notes dihapus
- Revise: For Review → Revision, revision_notes wajib diisi
- Notifikasi otomatis ke Editor yang ditugaskan

### 3. Database
**Migration:** `2026_10_13_091424_add_revision_notes_to_contents_table.php`
- Tambah field `revision_notes` (text, nullable)
- Posisi setelah `production_notes`

**Model:** `Content.php`
- Tambah `revision_notes` ke fillable array

### 4. Routes
**Editor routes:**
- `GET /workspace/editor/my-tasks/{content}/edit` → `my-tasks.edit`
- `PATCH /workspace/editor/my-tasks/{content}` → `my-tasks.update`
- `POST /workspace/editor/my-tasks/{content}/submit-review` → `my-tasks.submit-review`

**Content Planner routes:**
- `GET /workspace/content-planner/review` → `content-planning.review`
- `GET /workspace/content-planner/review/{content}` → `content-planning.review.show`
- `POST /workspace/content-planner/review/{content}` → `content-planning.review.decision`

### 5. Testing
**EditorProductionTest (7 tests):**
1. Editor dapat update data produksi konten sendiri
2. Editor tidak dapat update konten Editor lain
3. Edit hanya diizinkan pada On Progress/Revision
4. Submit review berhasil dengan asset link valid
5. Submit review ditolak tanpa asset link valid
6. Resubmit setelah revision
7. Validasi URL asset link

**ContentReviewTest (7 tests):**
1. Content Planner dapat approve konten
2. Content Planner dapat request revision
3. Revision notes wajib saat request revision
4. Content Planner tidak dapat review konten milik Content Planner lain
5. Hanya For Review yang dapat direview
6. Review list menampilkan hanya konten sendiri dengan status For Review/Revision
7. Editor tidak dapat akses endpoint review

**Total: 52 tests** (38 existing + 14 new tahap 6)

## File yang Diubah

**Created:**
- `database/migrations/2026_10_13_091424_add_revision_notes_to_contents_table.php`
- `app/Http/Requests/UpdateProductionRequest.php`
- `app/Http/Requests/ReviewContentRequest.php`
- `app/Notifications/ContentSubmittedForReview.php`
- `app/Notifications/ContentApproved.php`
- `app/Notifications/ContentRevisionRequested.php`
- `resources/views/my-tasks/edit.blade.php`
- `resources/views/content-planning/review.blade.php`
- `resources/views/content-planning/review-detail.blade.php`
- `tests/Feature/EditorProductionTest.php`
- `tests/Feature/ContentReviewTest.php`

**Modified:**
- `app/Http/Controllers/MyTasksController.php`
- `app/Http/Controllers/ContentPlanningController.php`
- `app/Models/Content.php`
- `routes/web.php`
- `resources/views/my-tasks/show.blade.php`
- `README.md`
- `docs/PROGRESS.md`

## Validasi

- [x] PHP syntax check: semua file lulus
- [x] Pint formatter: 8 files fixed (3 notification classes + 2 controllers + 3 dari tahap sebelumnya)
- [x] Migration syntax valid
- [x] Routes registered
- [x] Request validation rules complete
- [x] PHPUnit: **52 tests passed, 274 assertions** (SQLite in-memory)
- [x] Notification classes: bug fixed, DatabaseNotification diganti dengan proper notification classes
- [ ] Migration execution: **memerlukan PostgreSQL password** — user harus jalankan `php artisan migrate`
- [ ] Browser test: **memerlukan database aktif** — session storage gagal tanpa PostgreSQL connection

## Keamanan

- Ownership check via `owns()` method di setiap controller action
- Status validation sebelum setiap transisi
- Asset link URL validation sebelum submit review
- Revision notes required validation
- Isolasi data: Editor hanya lihat konten sendiri, Content Planner hanya lihat/review konten sendiri
- Notifikasi hanya dikirim ke user yang tepat (planner atau editor terkait)

## Workflow Status

```
Filmed → [assign] → On Progress
                        ↓ [Editor: submit review]
                    For Review
                        ↓ [CP: approve]          ↓ [CP: revise]
                    Approved                   Revision
                                                  ↓ [Editor: resubmit]
                                              For Review
```

## Next Steps (Tahap 7)

1. PDF brief generator untuk Content Planner
2. Task Force workflow (claim Approved → Done)
3. Admin Social Media publikasi (Done → Scheduled/Uploaded)
4. Asset Library dan Publish Calendar

## Notes

- Database migration perlu dijalankan user: `php artisan migrate` (memerlukan PostgreSQL password di .env)
- Test suite lulus: 52 tests, 274 assertions dengan SQLite in-memory
- Bug notification fixed: `DatabaseNotification` diganti dengan proper notification classes (ContentSubmittedForReview, ContentApproved, ContentRevisionRequested)
- Review page tidak ditambahkan ke sidebar (sesuai instruksi)
- JavaScript inline untuk toggle revision notes field
- Browser check memerlukan database aktif (session storage gagal tanpa PostgreSQL connection)
