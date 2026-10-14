# DIGIMA — Tahap 8: Frontend Task Force, Admin Social Media & Tests

Selesai 13 Oktober 2026. Implementasi frontend views untuk Task Force dan Admin Social Media workflow, plus feature tests untuk Tahap 7B.

## Scope

Menyelesaikan frontend untuk backend Tahap 7B:

**Task Force Views:**
- index: daftar konten jadi milik Task Force, filter kampus/status, empty state
- create: form kirim konten jadi (asset link, kampus, platform multi-select, tanggal publikasi, brief opsional)
- show: detail konten dengan Link Upload readonly, riwayat aktivitas

**Admin Social Media Views:**
- index: daftar publikasi campus-scoped, filter lengkap, indikator missing upload
- show: detail publikasi + Link Upload CRUD form per platform, konfirmasi hapus

**Feature Tests (12 tests, 41 assertions):**
- Task Force ownership isolation
- Admin Social Media campus authorization
- Link Upload unique constraint
- Status transitions Done→Scheduled→Uploaded
- Status revert on last link delete
- Activity log & notifications
- 403 for unauthorized roles

## Implementation

### Task Force Views

**index.blade.php:**
- Summary cards: Total, Done, Scheduled, Uploaded
- Filter: search, kampus, status
- Table: kode, tema, kampus, platform, tanggal publikasi, status
- Empty state dengan CTA

**create.blade.php:**
- Field: Tema Konten, Link Content/Asset (URL), Kampus, Content Pillar, Jenis Konten, Platform (checkbox multi), Tanggal Publikasi, Brief (opsional)
- Bagian readonly "Task Force" (tidak bisa diubah user)
- Validation client-side (required, url, min platform 1)

**show.blade.php:**
- Detail konten: code, status badge, kampus, bagian, pillar, jenis, platform, tanggal, asset link, brief
- Link Upload section (readonly): list per platform dengan uploader name & timestamp
- Riwayat Aktivitas: action, description, timestamp, actor

### Admin Social Media Views

**index.blade.php:**
- Summary cards: Total, Done, Scheduled, Uploaded, Belum Upload (conditional)
- Filter: search, kampus, bagian (DIGIMA/Task Force/Marcom), pillar, jenis, status
- Table: kode, tema, kampus, bagian, pillar, jenis, platform, tanggal, status + badge "Perlu Upload"
- Button "Kelola" untuk detail

**show.blade.php:**
- Detail publikasi: include Content Planner, Editor, Task Force info
- Link Upload management per platform: badge status, form edit/delete/create
- Konfirmasi JS untuk hapus dengan warning status revert

### Feature Tests (TaskForceAndAdminSocialMediaTest.php)

**12 tests, 41 assertions:**
1. Task Force submit content: verify task_force_id, section, status Done, code TF-YYYYMM-####
2. Task Force isolation: only see own content, 403 for others
3. Section cannot be forged: forced to "Task Force"
4. Admin SM campus scope: only assigned campus visible
5. Admin SM cannot access other campus via URL
6. Link Upload unique per content-platform
7. Status transition Done→Uploaded with publication_date
8. Delete last link reverts to Scheduled
9. Activity log created with proper schema
10. Notifications sent (2x: Scheduled + Uploaded)
11. Unauthorized roles 403 on Task Force endpoints
12. Unauthorized roles 403 on Admin SM endpoints

## Schema Fix: ActivityLog

Migration pakai `actor_id`, `subject_type`, `subject_id`, `properties`. Controllers Tahap 7B pakai schema lama. Fixed semua references:
- TaskForceController::store, show
- LinkUploadController::store, update, destroy
- TaskForceController show view: `actor` relation, `properties['description']`

## Files Created (8)

**Views:**
- resources/views/task-force/index.blade.php
- resources/views/task-force/create.blade.php
- resources/views/task-force/show.blade.php
- resources/views/admin-social-media/index.blade.php
- resources/views/admin-social-media/show.blade.php

**Tests:**
- tests/Feature/TaskForceAndAdminSocialMediaTest.php

**Dirs:**
- resources/views/task-force/
- resources/views/admin-social-media/

## Files Modified (5)

- app/Http/Controllers/TaskForceController.php
- app/Http/Controllers/LinkUploadController.php
- app/Http/Controllers/AdminSocialMediaController.php
- routes/web.php
- tests/Feature/TaskForceAndAdminSocialMediaTest.php

## Verification

✅ **Pint:** 5 files fixed (whitespace, concat_space, imports)
✅ **npm build:** Vite 765ms, no errors
✅ **Tests:** 12/12 TaskForceAndAdminSocialMediaTest passed, 41 assertions

## PRD Compliance

✅ Section 11.2 Task Force: form fields, bagian auto, status Done
✅ Section 13 Link Upload: multiple per platform, editable, missing indicator
✅ Section 7 Authorization: Task Force own content, Admin SM campus-scoped

## Next Steps

1. Publish Calendar: month view, filter, reschedule
2. Marcom workflow: CP create without Editor
3. Dashboard: Admin SM & Task Force metrics
4. Asset Library: upload, organize, search

## Summary

Tahap 8 frontend Task Force dan Admin Social Media complete. 7 views, 12 tests (41 assertions), ActivityLog schema sync, authorization enforcement. Task Force submit konten jadi, Admin SM manage Link Upload campus-scoped, status transitions lengkap.

