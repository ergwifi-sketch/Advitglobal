# Changelog — ADVIT Education Management

## [1.8.2]
### Added
- A Website Manager toggle to show or hide homepage hero destination chips; hidden by default.

## [1.8.1]
### Added
- Course package settings include an editable inquiry-button color alongside its label and URL.

## [1.8.0]
### Added
- Separate portal and booking pages in the repeat-safe demo importer.
- Consent-based moderated testimonials, student account controls, QR payment review, booking requests, and voucher inventory/orders.
- Database migration support for payment, booking, and voucher workflows.

## [1.5.0]
### Added
- Per-student Free/Paid enrollment mode and a full-payment gate for the student dashboard; only recorded staff payments count toward unlocking access.
- Repeat-safe PTE demo lesson templates for Describe Image, Essay planning, and Summarize Spoken Text, with preview content and featured artwork.
- Database migration for the enrollment billing mode.

## [1.4.0]
### Added
- Batch-wide IELTS/PTE task assignment, module-level completion tracking, teacher-uploaded materials, class/course calendar items, and scheduled reminders.
- Separate role dashboards, learning permission defaults, Google/account activation support, and repeat-safe demo portal setup.
### Fixed
- Prevents unverified student registrations from being approved and removes stale demo success claims during import.
- Corrects permission-matrix iteration and restricts teacher learning actions to assigned batches.

## [1.2.1] - 2026-11-30
### Fixed
- Load portal styling on the separate administrator and staff sign-in pages.
- Refresh stale Website Manager caches when the settings schema changes, preserving saved copy while restoring missing default page content.

## [1.2.0] - 2026-11-30
### Added
- Repeat-safe demo importer for public pages, sample IELTS/PTE articles and artwork, learning materials, online-class schedules, stories, and portal dashboards.
- Role-specific student, staff, finance-admin, and super-admin portal views, with real database-backed finance summaries and income/expense entry.
- Student registration review queue with approve/reject actions and generated student codes.
- Mobile-responsive portal styling and reduced-motion support.
### Fixed
- Demo articles now import their full body text and correct featured artwork.
- Demo media failures are reported in the PHP error log rather than silently ignored.

## [1.0.0] - 2026-11-30
### Added
- Plugin bootstrap, safe `uninstall.php`, and `dbDelta` schema for `advit_students`, `advit_staff`, `advit_inquiries`, and `advit_audit_logs`.
- Custom RBAC system (`Advit_Roles`) with Super Admin, Finance Admin, Staff Admin, Teacher, and Student roles plus module-level View/Add/Edit/Delete/Approve/Export permission matrix and `advit_website_view` / `advit_website_edit` capabilities.
- SHA-256 hash-chained immutable audit logger (`Advit_Audit::log` / `advit_audit()`) with chain integrity verification viewer.
- Plugin-owned custom post types: `advit_teacher`, `advit_testimonial`, and `advit_story`.
- 8-tab **Website Content Manager** (`ADVIT EMS > Website`) with typed sanitisers, `Asia/Kathmandu` announcement scheduling, country coordinate presets, `wp.media` raster image validation (rejecting SVG), JSON export/import schema validation, section reset, unsaved-changes guard, and legacy Customizer migration.
- Standalone unit test suite (`tests/test-website-manager.php`).
