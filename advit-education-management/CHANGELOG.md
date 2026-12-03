# Changelog — ADVIT Education Management

## [1.9.5]
### Changed
- Countdown design settings now customize course-specific colors and card radius in Website Manager.
- Verified students can sign in to a status-only dashboard while awaiting approval; unverified and rejected registrations remain blocked.

## [1.9.4]
### Changed
- Profile-photo controls now sit beneath the dashboard sidebar avatar and upload immediately after selecting a valid image.

## [1.9.3]
### Added
- PTE and IELTS page settings for an optional upcoming-class countdown with an editable title and Nepal-local start date/time.

## [1.9.2]
### Changed
- Role dashboards use a responsive warm ivory, paper, leather, and brass visual system inspired by the supplied references.
- Profile-photo uploads report success only after the user profile image is saved.

## [1.9.1]
### Changed
- Website Manager defaults use three columns for teacher profiles and Wall of Fame cards, and two columns for homepage blog posts.
- Homepage card style settings accept standard, compact, featured, bordered, and gradient designs.
- Schema upgrade seeds clearly marked About Us demo team profiles and migrates legacy homepage column defaults.

## [1.9.0]
### Added
- Responsive role-based dashboard navigation and persistent profile photos in the dashboard sidebar.
### Fixed
- EMS parent navigation registers before its submenus, and the Permissions link is shown only to users with the required capability.

## [1.8.9]
### Fixed
- After Advit Core loads in the admin, older inactive copies of Advit Core / ADVIT Education Management are removed safely; active, current, and unrelated plugins are preserved.

## [1.8.8]
### Added
- A public Online Classes page and shortcode with featured-image cards and editable daily/weekday schedules.
### Fixed
- Calendar event forms no longer overflow their layout and provide clearer date/time validation.
- Batch schedule controls support Daily and restore saved values when editing an existing batch.
- Repeat demo imports add missing pages and shortcode content without replacing existing settings or menu entries.

## [1.8.7]
### Added
- Editable homepage card collections with images, text, buttons, card counts, and column layouts.
- Editable classroom/online cards and independent PTE package and practice-material settings.

## [1.8.6]
### Added
- Classroom and online batch date ranges, schedule modes, private meeting details, student requests, email notifications, and admin/reception approval.
- Student-dashboard access details are shown only after a class request is approved.
- Repeat-safe demo Wall of Fame results now include two explicitly fictional PTE sample scores, plus non-bookable sample class calendars.
- Database migration adds batch delivery details and class enrollment request records.

## [1.8.5]
### Added
- Editable, enabled-by-default homepage FAQs with ordered questions and answers.
- An optional WhatsApp profile URL field for the public social icon; existing contact numbers remain the fallback.
- Published mock-test and demo-session schedule management with student booking requests and staff review.

## [1.8.3]
### Added
- Restricted staff-account management for authorized administrators, password-setup invitations, admin mailbox notifications, and account activity in Audit Logs.
- Website Manager controls for homepage packages, bookings, teachers, Wall of Fame, highlights, campaign ticker, and hero imagery.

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
