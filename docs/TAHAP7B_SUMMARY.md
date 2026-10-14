# DIGIMA — Tahap 7B: Task Force & Admin Social Media

Selesai 13 Oktober 2026. Implementasi workflow Task Force (konten jadi eksternal) dan Admin Social Media (publikasi dengan Link Upload).

## Scope

Berdasarkan PRD v3 Section 6, 11.2, 11.3, 13:

**Task Force:**
- Submit konten jadi (finished content) dengan asset link, kampus, platform, tanggal publikasi
- Bagian otomatis "Task Force"
- Status langsung Done (bypass produksi internal)
- Content forwarded ke Admin Social Media untuk scheduling

**Admin Social Media:**
- Akses konten Done/Scheduled/Uploaded (campus-scoped via campus_user)
- Manage Link Upload: multiple platform links, editable
- Status transition: Done → Scheduled (saat publication_date set) → Uploaded (saat Link Upload saved)
- Reminder untuk missing Link Upload
- Filter: Periode, Kampus, Bagian, Status

## Database Changes

### Migration: `2026_10_13_101800_add_task_force_id_to_contents_table`
```php
$table->foreignId('task_force_id')->nullable()->after('editor_id')->constrained('users')->nullOnDelete();
$table->index('task_force_id');
```

### Migration: `2026_10_13_101759_create_link_uploads_table`
```sql
- id
- content_id (foreign key → contents, cascade on delete)
- platform_id (foreign key → platforms)
- link (string)
- uploaded_by (foreign key → users)
- timestamps
- unique constraint: (content_id, platform_id)
```

**Status sudah tersedia:** `Scheduled`, `Uploaded` sudah ada di `ContentStatus` enum dari tahap sebelumnya.

## Models

### Content Model
**Added:**
- `task_force_id` ke fillable
- `taskForce()` BelongsTo relation
- `linkUploads()` HasMany relation

### LinkUpload Model (new)
**Relations:**
- `content()` BelongsTo
- `platform()` BelongsTo
- `uploader()` BelongsTo (user)

**Fillable:** `content_id`, `platform_id`, `link`, `uploaded_by`

## Controllers

### TaskForceController
**Methods:**
- `index()`: list konten Task Force milik user (filter: campus, status)
- `create()`: form submit konten jadi
- `store()`: validate & create content dengan section="Task Force", status=Done, task_force_id=user
- `show()`: detail konten dengan ownership check

**Content Code:** `TF-YYYYMM-####` (auto-generated)

**Validation:**
- title, campus_id, content_pillar_id, content_type_id, asset_link (required|url), publication_date, platforms (array min:1)
- brief optional

**Business Rules:**
- Bagian auto "Task Force"
- Status auto Done
- planner_id = task_force_id (Task Force acts as planner for their content)
- draft_date & production_deadline auto now()
- Activity log: "Task Force submitted finished content"

### AdminSocialMediaController
**Methods:**
- `index()`: list konten Done/Scheduled/Uploaded, campus-scoped
- `show()`: detail konten dengan campus authorization check

**Authorization:**
```php
$authorizedCampusIds = $user->campuses()->pluck('campuses.id');
abort_unless($authorizedCampusIds->contains($content->campus_id), 403);
```

**Filters:**
- search (title)
- campus (authorized only)
- section (DIGIMA/Task Force/Marcom)
- pillar, type, status
- missing_upload (boolean: konten Scheduled tanpa linkUploads)

**Dashboard Metrics:**
- Status counts (Done/Scheduled/Uploaded) per authorized campus
- Missing upload count

### LinkUploadController
**Methods:**
- `store()`: create/update link upload, trigger status transitions
- `update()`: update existing link
- `destroy()`: delete link, revert status jika tidak ada link tersisa

**Status Transition Logic:**
```
Done + publication_date → Scheduled (on first link setup)
Done/Scheduled → Uploaded (on first link save)
Uploaded → Scheduled/Done (on last link delete, check publication_date)
```

**Activity Log Actions:**
- `scheduled`: Content scheduled for publication
- `uploaded`: Upload link added for platform
- `link_added`: Additional upload link added
- `link_updated`: Upload link updated
- `link_removed`: Upload link removed
- `status_reverted`: Status reverted - no upload links remaining

**Validation:**
- platform_id (required|exists)
- link (required|url)

**Authorization:** Campus-scoped via `authorizeAdminSocialMedia()`

## Notifications

### ContentScheduled
**Trigger:** Done → Scheduled transition (saat publication_date set dan link upload pertama)

**Recipients:** Content Planner

**Payload:**
```php
[
    'type' => 'content_scheduled',
    'content_id', 'content_code', 'title',
    'publication_date', 'campus'
]
```

### ContentUploaded
**Trigger:** Scheduled → Uploaded transition (saat link upload pertama disave)

**Recipients:** Content Planner

**Payload:**
```php
[
    'type' => 'content_uploaded',
    'content_id', 'content_code', 'title',
    'campus', 'platform_count'
]
```

## Routes

### Task Force (`/workspace/task-force` with `role:task-force` middleware)
```php
GET  /finished-content          → task-force.index
GET  /finished-content/create   → task-force.create
POST /finished-content          → task-force.store
GET  /finished-content/{content} → task-force.show
```

### Admin Social Media (`/workspace/admin-social-media` with `role:admin-social-media` middleware)
```php
GET    /publication              → admin-social-media.index
GET    /publication/{content}    → admin-social-media.show
POST   /publication/{content}/link-upload                  → link-upload.store
PATCH  /publication/{content}/link-upload/{linkUpload}     → link-upload.update
DELETE /publication/{content}/link-upload/{linkUpload}     → link-upload.destroy
```

## Security & Authorization

**Task Force:**
- Ownership check: `abort_unless($content->task_force_id === $request->user()->id, 403)`
- Konten Task Force hanya visible untuk creator dan Admin SM (via campus scope)

**Admin Social Media:**
- Campus-scoped access: `$user->campuses()->pluck('campuses.id')`
- Authorization check setiap request content
- Filter campus hanya authorized campuses
- Status filter: hanya Done/Scheduled/Uploaded

**Link Upload:**
- Campus authorization check sebelum CRUD
- Platform unique per content (unique constraint)
- uploaded_by tracking untuk audit

## PRD Compliance

✅ **Section 11.2 Task Force:**
- Konten Jadi menu implemented
- Fields: Link Content/Asset, Kampus, Platform, Tanggal Publikasi
- Bagian auto "Task Force"
- Bypass internal production workflow
- Content forwarded ke Admin Social Media

✅ **Section 13 Publication & Link Upload:**
- Multiple links per content (one per platform)
- Links editable
- Admin Social Media sees active Link Asset
- Scheduled → Uploaded transition on link save
- Missing upload reminder (via filter)

✅ **Section 6 Workflow:**
- Status Scheduled & Uploaded integrated
- Done automatic after Approved (existing)
- Status transition logic sesuai PRD

✅ **Section 7 Role Permissions:**
- Task Force: own submitted content only
- Admin Social Media: campus-scoped access
- Authorization enforcement di controller level

## Files Created/Modified

**New Files:**
- `database/migrations/2026_10_13_101759_create_link_uploads_table.php`
- `database/migrations/2026_10_13_101800_add_task_force_id_to_contents_table.php`
- `app/Models/LinkUpload.php`
- `app/Http/Controllers/TaskForceController.php`
- `app/Http/Controllers/AdminSocialMediaController.php`
- `app/Http/Controllers/LinkUploadController.php`
- `app/Notifications/ContentScheduled.php`
- `app/Notifications/ContentUploaded.php`

**Modified Files:**
- `app/Models/Content.php`: added task_force_id, taskForce(), linkUploads()
- `routes/web.php`: added task-force, admin-social-media, link-upload routes

**Verification:**
- ✅ Migration executed successfully
- ✅ No syntax errors (php -l)
- ✅ Routes registered (php artisan route:list)
- ✅ Models relations loaded
- ✅ Authorization logic implemented
- ⏳ Views not created yet (frontend implementation next)

## Next Steps (Tahap 8)

1. **Frontend Views:** Task Force (index, create, show), Admin Social Media (index, show dengan Link Upload form)
2. **Publish Calendar:** Calendar view, event display, filter by role, reschedule action
3. **Marcom Workflow:** CP create Marcom content, forward to Admin SM
4. **Dashboard Enhancement:** Admin SM & Task Force dashboard metrics

## Summary

Tahap 7B menyelesaikan backend logic untuk Task Force workflow dan Admin Social Media publication management sesuai PRD v3. Status transitions, campus-scoped authorization, Link Upload CRUD, notifications, dan activity logging fully implemented. Frontend views dan automated tests akan dikerjakan tahap berikutnya.

