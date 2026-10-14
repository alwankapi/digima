# DIGIMA - Content Planning & Management System

> Product Requirements Document - Final Development Baseline v3

## Scope

Dokumen ini adalah sumber requirement produk sebelum pembangunan website. Dokumen mencakup role, navigasi, data konten, workflow, dashboard, business rules, dan acceptance criteria. Pilihan implementasi teknis ditentukan pada technical design.

This PRD is the product source of truth before website construction. It defines roles, navigation, content data, workflow,
dashboards, business rules, and acceptance criteria. Technical implementation choices are intentionally left to the
technical design phase.
Deployment: local / local network environment. Primary experience: desktop/laptop, with responsive behavior on smaller
screens.

## 1. Document Control

Item                                                          Definition
DIGIMA Product Requirements Document - Final
Document
Development Baseline v3
Product                                                       DIGIMA Content Planning & Management System
Deployment                                                    Local / local network environment
Status                                                        FINAL REQUIREMENT / PRD
Source of truth before UI implementation and website
Purpose
development
Supersedes                                                    Earlier PRD/requirement versions when a conflict exists
Framework, database engine, API implementation,
Out of scope                                                  infrastructure, detailed security architecture, and code
structure
Priority rule
When an older document conflicts with this PRD, this v3 baseline wins. UI should not introduce fields, menus, roles, or
workflow steps that are absent from this document.

## 2. Product Overview

DIGIMA is an internal web application for managing campus content from planning through production, review, approval,
scheduling, and publication. The system replaces fragmented spreadsheet-based work with one centralized workspace
while keeping large video/assets in Google Drive rather than storing them directly on the application server.

### 2.1 Product Goals

- Memusatkan data content dan mengurangi input berulang.
- Menjaga pembagian tanggung jawab dan hak akses tiap role.
- Memberi Content Planner kontrol atas planning, assignment, review, approval, dan monitoring.
- Memberi Editor akses terfokus pada content yang ditugaskan.
- Memberi Admin Social Media workspace khusus untuk scheduling dan publication link.
- Memberi Task Force jalur sederhana untuk memasukkan content jadi dari pihak eksternal.
- Memberi Super Admin monitoring dan reporting menyeluruh tanpa mengambil alih pekerjaan operasional content.
- Menggunakan Google Drive sebagai storage/link reference untuk asset besar.

### 2.2 Campus Scope

Tiga kampus tetap: UBSI, UNM, dan CU. Content Planner mengelola seluruh kampus. Editor mengakses content yang
ditugaskan. Admin Social Media hanya mengakses campus yang menjadi tanggung jawabnya. Task Force memilih kampus
saat mengirim content jadi.

## 3. Roles & Responsibilities

Role                           Fokus                          Sidebar                            Key capabilities
Monitoring, reporting,                                            Monitoring seluruh content;
Dashboard; User
administrasi sistem                                               preview; review/masukan;
Super Admin                                                   Management; Master Data;
user management; master
Activity History
data; login activity
Create; planning;
Dashboard; Content                 assign/reassign Editor;
Operasional content end-to-
Content Planner                                               Planning; Publish Calendar;        review; revision request;
end
Asset Library                      approve; schedule; priority;
cancel
Editor                         Produksi content yang          Dashboard; Tugas Saya              Edit production; Link Asset;
Role                            Fokus                          Sidebar                            Key capabilities
ditugaskan                                                        submit review; revision
Scheduling & publication       Dashboard; Publish Calendar        View approved/scheduled;
Admin Social Media                                                                                schedule; Link Upload;
publication monitoring
Submit finished content;
External finished-content      Dashboard; Konten Jadi;
Task Force                                                                                        choose
contribution                   Publish Calendar
campus/platform/date
Rankpillar
Rankpillar bukan role baru. Rankpillar adalah affiliation label yang dapat melekat pada user/content ketika user berada
pada role Content Planner atau Editor. Permission tetap mengikuti role dasarnya.

## 4. Navigation & Shared UI

### 4.1 Global Header

- Notification: icon bell di kanan atas; membuka Notification Center/Panel. Tidak ada menu Notification di sidebar.
- Profile: avatar + nama user di kanan atas; dropdown berisi Edit Profile dan Logout. Tidak ada menu Profile di sidebar.
- Header menggunakan design system yang sama pada seluruh role.

### 4.2 Final Sidebar by Role

Role                                                           Sidebar final
Super Admin                                                    Dashboard; User Management; Master Data; Activity History
Content Planner                                                Dashboard; Content Planning; Publish Calendar; Asset Library
Editor                                                         Dashboard; Tugas Saya
Admin Social Media                                             Dashboard; Publish Calendar
Task Force                                                     Dashboard; Konten Jadi; Publish Calendar
Forbidden navigation
Tidak ada menu generik "Content". Tidak ada menu "Review Konten" di sidebar. Review berada sebagai tab di Content
Detail. Notification/Profile selalu berada di header.

## 5. Content Data Model

Field                                                        Requirement
Content ID                                                   Automatic, unique, permanent; suggested format KAMPUS-
MMYY-SEQ. Not visually prominent and not a main table
column unless explicitly needed.
Tema Konten                                                  Required. Single internal content title. No separate Title field.
Kampus                                                       Required. UBSI / UNM / CU. One campus per content.
Bagian                                                       Required source: DIGIMA / Task Force / Marcom.
Required. One value per content. Configurable by Super
Jenis Konten
Admin.
Required. One value per content. Configurable by Super
Content Pillar
Admin.
Talent                                                       Optional, campus-specific, can be multiple. Not a system user.
Optional, multi-select, configurable. Used in
Platform
content/publication, not dashboard filtering.
Required for internal planning. Automatically set to the
Content Planner
logged-in Content Planner when creating internal content.
One active Editor. Not required at To Do/Filmed; required
Editor
when content becomes On Progress.
Tanggal Draft Konten                                         Editable date.
Production deadline; basis dashboard monitoring and
Deadline Produksi
deadline notifications.
Tanggal Publikasi                                            Target publication date; used by Publish Calendar.
Highlight/marker used by Content Planner to indicate what
Priority
should be handled first. Not a workflow status.
System-generated condition when deadline is passed and
Overdue
content is not completed; not a workflow status.
Status                                                       Workflow status as defined in section 6.

### 5.1 Production Data

Field                                                        Requirement
One flexible field. Used as the main production/script brief.
Brief                                                        Do not split into separate Hook/Scene/CTA fields unless later
approved.
Link Reference                                               Multiple links allowed.
One active Google Drive link for the production asset.
Link Asset                                                   Revisions replace the file at the same Drive location; link
remains the same.
Tanggal Syuting                                              Optional.
Catatan Produksi                                             Optional.
Clean printable document containing only Tema Konten,
PDF Production Brief                                         Kampus, Content Pillar, Talent, Tanggal Syuting, Brief, and
Catatan Produksi.

## 6. Workflow & Status

Main workflow
To Do -> Filmed -> On Progress -> For Review -> Revision -> For Review -> Approved -> Done -> Scheduled -> Uploaded
Status                                  Meaning                                       Key actor / rule
Content idea/brief exists and work has
To Do                                                                                 Content Planner
not started.
Shooting is complete; this status records
Recorded in DIGIMA; shooting itself
Filmed                                  an external/physical production
occurs outside the website.
condition.
Status                                     Meaning                                         Key actor / rule
Assignment by Content Planner moves
Editor is assigned and
On Progress                                                                                first-time Filmed content into On
production/editing is in progress.
Progress.
Editor has submitted production result
For Review                                                                                 Editor action.
for review.
Content Planner requests changes with           Content Planner only for workflow
Revision
feedback.                                       revision decision.
Content has been approved for                   Content Planner only. Super Admin
Approved
publication.                                    does not approve.
Internal content process is complete
Done                                                                                       Automatic system state after Approved.
after approval.
Admin Social Media / relevant
Scheduled                                  Publication schedule exists.
scheduling flow.
Automatic transition after Link Upload is
Uploaded                                   Publication link has been recorded.
saved.
Content is canceled without deleting its        Content Planner uses Cancel action with
Canceled
record.                                         confirmation.

### 6.1 Special Rules

- Canceled is a special status, not part of the normal sequence.
- Overdue is a visual/system condition and does not replace the workflow status.
- There is no Approved -> Revision path. Revision only follows a negative review decision and returns to For Review.
- Reschedule is an action on an existing schedule, not a separate status.
- Done is automatic; users do not manually select Done.
- Content Planner can reassign Editor; status remains unchanged when an active Editor is replaced.
- Super Admin cannot approve, cancel, assign Editor, or otherwise operate the content workflow.

## 7. Role Permissions

Capability            SA                   CP                     Editor                   Admin SM              Task Force
Own submitted /
authorized
View all content      Yes                  Yes                    Assigned only            Campus only
publication
context
Create internal
No                   Yes                    No                       No                    No
content
Assign / reassign
No                   Yes                    No                       No                    No
Editor
Edit planning         No                   Yes                    No                       No                    No
Edit production       No                   Yes                    Assigned only            No                    No
Assigned review
Review / comment      Yes, feedback only   Yes                                             No                    No
context
Request Revision      No                   Yes                    No                       No                    No
Approve               No                   Yes                    No                       No                    No
Cancel content        No                   Yes                    No                       No                    No
Yes where                                                             Set publication
Schedule /                                 authorized;                                                           info for own
No                                          No                       Yes
reschedule                                 publication                                                           external
calendar                                                              submissions
Manage Link
No                   No                     No                       Yes                   No
Upload
User Management       Yes                  No                     No                       No                    No
Master Data           Yes                  No                     No                       No                    No
View Login Activity   Yes                  No                     No                       No                    No

## 8. Content Detail

Content Detail is the single-content workspace. It is not a top-level sidebar menu. It is opened from Content Planning,
Publish Calendar, Task Force workspace, or authorized dashboard monitoring.

### 8.1 Final Tabs

Tab                                                           Purpose
Informasi Utama                                               Single source of truth for planning + production information.
Video review and feedback workspace. Always enabled and
Review
clickable; shows an empty state when no video exists.
Activity History                                              Chronological record of important content/system actions.

### 8.2 Informasi Utama Sections

Section                                                       Fields
Tema Konten; Kampus; Bagian; Content Pillar; Jenis Konten;
Perencanaan Konten                                            Platform; Talent; Content Planner; Editor; Tanggal Draft
Konten; Deadline Produksi; Tanggal Publikasi; Priority.
Brief; Link Reference; Link Asset (one Google Drive); Tanggal
Produksi
Syuting; Catatan Produksi.

### 8.3 Review Behavior

- The Review tab always exists and remains enabled.
- When no production video is available, show: "Belum ada video untuk direview."
- When a video exists, show the review workspace, comments, and allowed actions.
- Content Planner can request Revision or Approve. Revision requires feedback.
- Editor can see feedback and resubmit after revision.
- Super Admin may provide feedback/masukan from monitoring preview but cannot Approve or trigger workflow
Revision.

### 8.4 PDF Print

The Content Detail page includes "Cetak PDF". The output is a clean production brief, not a screenshot and not a workflow
report. It contains only: Tema Konten, Kampus, Content Pillar, Talent, Tanggal Syuting, Brief, and Catatan Produksi.

## 9. Dashboards

### 9.1 Global Dashboard Filter Policy

All dashboards support period filtering. Period options: Mingguan, Bulanan, Tahunan, Custom. Additional filters are role-
appropriate. Platform is intentionally excluded from dashboard filtering.
Dashboard                               Required filters                              Main content
Reporting KPIs; charts; content
Periode; Kampus; Bagian; Content Pillar;
Super Admin                                                                           monitoring; editor
Jenis Konten; Status
workload/distribution; preview entry.
Workflow counts only; Editor
Periode; Kampus; Bagian; Content Pillar;      assignment monitoring; Konten Saya;
Content Planner
Jenis Konten; Status                          upcoming production deadlines;
Priority; Overdue.
My assigned work; status counts;
Periode; Bagian; Content Pillar; Jenis
Editor                                                                                deadlines; Overdue; quick access to
Konten; Status
Tugas Saya.
Publication counts; scheduled queue;
Admin Social Media                      Periode; Kampus; Bagian; Status
upload reminder; upcoming publication.
Own submitted content; scheduled vs
Task Force                              Periode; Kampus; Status
unscheduled; quick access to Konten
Dashboard                                 Required filters                              Main content
Jadi.

### 9.2 Super Admin Dashboard

- Show numeric KPIs and charts for system monitoring and reporting.
- Include Monitoring Konten table/list with preview action.
- Content preview is read-only for operational data, but Super Admin may submit review/feedback.
- Do not show Recent Users or Recent Activities cards. Activity History is a separate page.
- Login activity is accessed through Activity History, not a dashboard recent-activity widget.

### 9.3 Content Planner Dashboard

- Status workflow is shown as clean numeric cards only; no charts or extra bar graphs.
- Include Editor assignment monitoring: Editor, number of assigned content, status distribution.
- Include Konten Saya and Deadline Produksi Mendatang with pagination.
- Default dashboard period is current month; user can change the period filter.
- Create Content button belongs to Content Planning, not Dashboard.

## 10. Content Planning Page

- Content Planning is the main list/overview for operational content management.
- Primary action: "+ Buat Konten" at the top-right of the page header.
- Search and filters are available; results respect user visibility permissions.
- Use pagination, sorting, sticky table header where useful, and horizontal scroll on smaller screens.
- Priority indicator and Overdue indicator are visually distinct from workflow status.
- CANCELED content remains searchable/filterable and is not deleted.
Column                                                          Notes
Thumbnail                                                       Optional visual indicator.
Tema Konten                                                     Main title.
Kampus                                                          Campus badge/label.
Bagian                                                          DIGIMA / Task Force / Marcom.
Content Pillar                                                  Pillar label.
Jenis Konten                                                    Type label.
Platform                                                        May display multiple platforms.
Content Planner                                                 Planner name.
Editor                                                          Active Editor when assigned.
Deadline Produksi                                               Date + Overdue indicator when applicable.
Status                                                          Workflow status.
Priority                                                        Highlight marker.
Action                                                          Open Content Detail; actions only if permitted.

## 11. Create Content & Special Sources

### 11.1 Internal DIGIMA

1.    Content Planner clicks + Buat Konten.
2.    Bagian = DIGIMA.
3.    Content Planner automatically recorded from current logged-in user.
4.    Enter planning + production information.
5.    Editor may be assigned later; first active assignment moves appropriate content to On Progress.
6.    Content follows normal DIGIMA workflow.

### 11.2 Task Force

7.    Task Force opens Konten Jadi.
8.     Enter Link Content/Asset, Kampus, Platform, and Tanggal Publikasi.
9.     Bagian is automatically Task Force; user does not choose it.
10. Content is placed into the publication context/Publish Calendar according to authorization.
11. Task Force does not enter the internal production/review/approval workflow.

### 11.3 Marcom

12. Content Planner starts content from the Marcom source mode inside Content Planning.
13. Bagian = Marcom.
14. Content Planner enters Link Content/Asset, Kampus, Platform, and Tanggal Publikasi.
15. Editor is not assigned.
16. The content is forwarded/made available to Admin Social Media for scheduling.
17. Marcom bypasses the internal production workflow.

## 12. Publish Calendar

- Publish Calendar is a top-level menu for Content Planner, Admin Social Media, and Task Force.
- Content Planner sees global calendar according to permissions; Admin Social Media sees only authorized campus
content; Task Force sees its own relevant publication entries.
- Use campus logos/badges rather than platform logos as the primary event marker.
- Month/Week/Day views may be provided; Month is the default presentation view.
- When many content items share a date, avoid stacking too many cards. Show a limited number plus "+N lainnya" and
open a date detail panel for the complete list.
- Clicking a content item opens the relevant Content Detail or publication detail view.
- Reschedule is an action that changes the active publication date; it is not a status.

## 13. Publication & Link Upload

Area                                                            Rule
Available to the publication workflow once
Approved content
approved/scheduled as appropriate.
Admin Social Media sees the one active Google Drive Link
Asset                                                           Asset. No video preview is required on the publication detail
page.
Multiple links allowed, typically one per selected publication
Link Upload
platform. Each link is editable.
If required publication link is missing, Admin Social Media
Reminder                                                        receives a reminder and sees an upload warning in the
dashboard/calendar context.
Saving Link Upload triggers the Scheduled -> Uploaded state
Uploaded status                                                 according to the publication link rule; additional platform links
may still be added/edited.
Show only information needed for publication: content
Publication detail                                              information, campus, pillar, type, platform, publication date,
Link Asset, Link Upload.

## 14. Notification & Activity History

### 14.1 Notification

Notification is accessed from the header bell and is event-based. It is not a sidebar menu.
Event                                                            Recipient
Editor assigned                                                  Newly assigned Editor
Editor changed                                                   Old Editor + New Editor
Submitted for Review                                             Content Planner
Revision requested                                               Assigned Editor
Assigned Editor + authorized Admin Social Media for the
Approved
campus
Deadline H-1                                                     Editor + Content Planner
Deadline today                                                   Editor + Content Planner
First Overdue                                                    Editor + Content Planner
Scheduled                                                        Content Planner + Admin Social Media for the campus
Rescheduled                                                      Content Planner + Admin Social Media for the campus
Schedule canceled                                                Content Planner + Admin Social Media for the campus
Uploaded                                                         Content Planner
Missing Link Upload                                              Admin Social Media
A user does not receive a notification for an action they themselves performed. Notification state supports
All/Unread/Read and Clear All Read. Retention target: 30 days.

### 14.2 Activity History

- Record important content, user, scheduling, review, approval, and system activities.
- Newest activity first.
- Stores user, timestamp, activity, and before/after values where relevant.
- Activity History is distinct from Notification.
- Login activity is included here as a dedicated category for Super Admin.

### 14.3 Login Activity / Login Log

Super Admin can monitor user login activity through Activity History. This feature is intended to show who has logged into
the system and when.
Field                                                            Requirement
User                                                             User name
Role                                                             User role
Kampus                                                           Campus access/context when applicable
Waktu Login                                                      Date and time
Status                                                           Berhasil / Gagal

## 15. Asset Library, Master Data, User Management

### 15.1 Asset Library

- Asset Library is a gateway to Google Drive repositories for UBSI, UNM, and CU.
- It is not an internal file manager.
- DIGIMA stores references/links, not large video files.
- Content-specific Link Asset points to the active production asset.

### 15.2 Master Data

Data                                                             Rule
Configurable; active/inactive. Examples: Reels, Story, Carousel,
Jenis Konten
Feed, Flyer.
Data                                                              Rule
Configurable; active/inactive. Examples: Lifestyle, Education,
Content Pillar
Promotion, Inspiration.
Configurable; name, campus, optional gender badge. Not a
Talent
system user.
Platform                                                          Configurable; active/inactive. Multi-select at content level.
Kampus                                                            Fixed: UBSI, UNM, CU.
Fixed: Super Admin, Content Planner, Editor, Admin Social
Roles
Media, Task Force.
Only Super Admin manages Master Data. Historical content keeps its historical references when master data is
deactivated.

### 15.3 User Management

- Only Super Admin can create/edit/deactivate users.
- Each user has one role.
- Rankpillar is an affiliation label, not a role.
- Role, permission, and campus access are assigned by Super Admin.
- Users can edit their own profile but cannot change role/permission/campus access.

## 16. UI/UX Requirements

- Light mode is the primary visual mode.
- Desktop/laptop is the primary experience; responsive behavior is required on smaller screens.
- Use one shared design system across all roles.
- No role-specific visual language changes; differences are in menus, data visibility, and actions.
- Use clean tables, pagination, sorting, sticky header where appropriate, and role-based action visibility.
- Use modals for confirmations/simple actions, drawers for quick information, and full pages for major workspaces.
- States required: Loading, Empty, No Result, Success, Error.
- Status colors, campus labels, pillar labels, and role badges must use both color and text so they are not color-only
indicators.
- Use campus logos/badges in Publish Calendar.
- Keep dashboard Content Planner intentionally simple; no unnecessary charts.
- Keep Super Admin dashboard reporting-oriented with numbers and charts.

## 17. Business Rules & Exceptions

- Content ID is permanent and is never reused.
- Kampus is selected at creation and is not changed through ordinary edit.
- Editor is one active user per content; Content Planner can reassign it.
- Reassigning Editor does not reset workflow status.
- Content Planner automatically becomes the Content Planner field when creating internal content.
- Content Planner is the only operational approver in the workflow.
- Super Admin cannot approve or change workflow content status.
- Canceled does not delete the content record.
- Overdue never changes the underlying workflow status.
- Priority is not a status.
- Deadline notifications use Deadline Produksi as the basis.
- Platform can be multi-select on content but is excluded from dashboard filters.
- Task Force content gets Bagian=Task Force automatically.
- Marcom content does not use Editor assignment.
- All search/filter operations respect permission and visibility.
- Large assets/videos are not stored directly on the application server.
- No duplicate input: one field/data source should be reused across pages.

## 18. Non-Functional Product Requirements

- Runs on local/local-network environment.
- Multi-user access through one centralized application.
- Centralized content data; no separate user copies.
- Permission enforcement must exist in the application logic, not only via UI hiding.
- Desktop-first responsive web UI.
- Google Drive used for large asset/video storage/reference.
- Exact tech stack, database engine, deployment infrastructure, backup, authentication implementation, and security
architecture are determined in Technical Design.

## 19. Final Acceptance Criteria

18. Users can access only the pages/actions allowed by their role and campus visibility.
19. Super Admin can monitor/report globally, preview content, review/leave feedback, manage users/master data, and
view login activity; Super Admin cannot approve or operate the content workflow.
20. Content Planner can create/manage content, assign/reassign Editor, review, request Revision, approve, cancel,
prioritize, schedule as authorized, and monitor Editor workload.
21. Editor only accesses assigned content and can complete production, submit review, and respond to revision feedback.
22. Admin Social Media only accesses publication workflow for authorized campus content and can manage Link Upload
entries.
23. Task Force can submit finished content with automatic Bagian=Task Force and publication information, without
entering internal production workflow.
24. Marcom content can be created by Content Planner without Editor assignment and forwarded to Admin Social Media
for scheduling.
25. Content Detail has exactly three tabs: Informasi Utama, Review, Activity History.
26. Informasi Utama contains both Perencanaan Konten and Produksi sections.
27. Review tab remains available and shows an empty state when no video exists.
28. Workflow follows the approved sequence and Done is automatic after Approved.
29. Canceled is preserved as a record and Overdue is an indicator, not a status.
30. Dashboard filtering supports period modes and role-relevant filters; Platform is not a dashboard filter.
31. Content Planner dashboard uses status counts, assignment monitoring, content list, and deadline list without
unnecessary charts.
32. Super Admin dashboard provides numbers and charts for monitoring/reporting and a content monitoring/preview
entry point.
33. Production Brief PDF prints only the agreed brief fields and is clean documentation, not a screenshot.
34. Link Asset uses Google Drive references and large files are not stored directly on the application server.
35. Login activity is visible to Super Admin through Activity History.
36. UI remains visually consistent across roles and pages.

## 20. Requirement Traceability / Change Summary

Area                                                          Final decision reflected in v3
Super Admin monitoring/admin only; CP operational content;
Role separation
Editor production; Admin SM publishing; Task Force external.
No Content menu; no Review sidebar; Notification/Profile in
Navigation
header.
Only Informasi Utama, Review, Activity History.
Content Detail
Planning/Produksi are sections.
Review                                                        Always enabled; empty state when no video.
Area                                                          Final decision reflected in v3
PDF                                                           Production Brief only; seven fields.
Priority                                                      Highlight marker, not status.
Canceled                                                      Special status; no deletion.
Overdue                                                       System indicator, not status.
Period filters across dashboards; Platform excluded from
Dashboard
dashboard filters.
Editor monitoring                                             CP sees assigned editor counts and status distribution.
DIGIMA, Task Force, Marcom. Task Force auto-labeled;
Bagian
Marcom no Editor.
CP provides link + campus + platform + publication date;
Marcom
forwarded to Admin SM.
Login log                                                     Super Admin can see login activity in Activity History.
Publication                                                   Multiple editable Link Upload entries; Google Drive Link Asset.
Design consistency                                            Single shared UI system across all roles.

## 21. Status Dokumen

FINAL
FINAL REQUIREMENT / DEVELOPMENT BASELINE v3. This document is the source of truth for UI implementation and
website construction. Any future change should be documented as a requirement change before implementation.
Next phase: Technical Design, including system architecture, database design, API/integration design,
authentication/security design, technical UI specification, and development planning.
