# Advit Core (`advit-education-management`)

Custom WordPress plugin powering the business logic, database schema, RBAC permission matrix, hash-chained audit logs, public inquiry storage, custom post types, and the 8-tab **Website Content Manager** for **ADVIT Global Education** (`https://www.advitglobaleducation.com`).

## Requirements
- WordPress 6.4+
- PHP 8.2+
- MySQL 5.7+ / MariaDB 10.4+

## Installation
1. In WordPress, upload the `advit-core-<version>.zip` file from **Plugins → Add New → Upload Plugin**. WordPress extracts the plugin folder automatically.
2. Activate **Advit Core** in WordPress Admin (`Plugins`).
3. On activation:
   - Custom tables for student, staff, inquiry, batch, finance, attendance, test, learning-task, task-progress, and calendar records are created via `dbDelta`.
   - Custom roles (`advit_super_admin`, `advit_finance_admin`, `advit_staff_admin`, `advit_teacher`, `advit_student`) and capabilities (`advit_website_view`, `advit_website_edit`) are registered.
   - Any existing legacy theme Customizer settings (`advit_*`) are migrated once into `advit_site_settings`.
4. Optional: open **ADVIT EMS → Demo Import** and run **Import demo pages and content**. The importer adds missing starter pages and sample content without replacing existing page content, settings, or menu items.

Demo testimonials, staff profiles, student records, test results, and class schedules are examples only. Replace them with verified information and obtain consent before publishing real testimonials. The importer does not fabricate income or expense transactions.

## Portal and Registration Notes
- Student registration sends an email activation link; verified students can sign in to a status-only dashboard while awaiting approval. An authorized reviewer can approve or reject the request, and approval assigns a generated student code.
- Student portal views are limited to the signed-in student's own record and batch assignments. Teachers are limited to their assigned batches; staff/admin access is controlled by the permission matrix.
- Role dashboards provide responsive section navigation, profile-photo upload beneath the sidebar avatar, persistent image display, and capability-appropriate links to relevant admin screens.
- Batch learning tasks track per-student completion. Teachers can upload batch materials, schedule class/mock-test events, and view group progress. Batch class schedules and course start/end dates appear in the student calendar.
- Add public class cards under **ADVIT EMS → Online Classes**. Set a Featured image for the thumbnail, add a daily or weekday schedule and optional dates/times, then place `[advit_online_classes]` on any public page. Demo import adds an **Online Classes** page with this shortcode.
- Scheduled email reminders rely on working WordPress mail delivery and WP-Cron. Direct WordPress uploads may be publicly reachable; use private file delivery for confidential materials.
- Finance summaries and charts use entered database records; they do not represent real accounting advice or seed fake transactions.
- The included admissions, attendance, assessment, and payment components are a starter EMS foundation, not a complete production LMS or accounting package. Review workflows and privacy requirements before using them with real student data.

## Where Each Website Setting Lives (`ADVIT EMS > Website`)
- **Tab 1 — Announcements:** Scheduled announcement strip (`Asia/Kathmandu` start/end date-times), color preset, icon, optional CTA link, order, and active toggle.
- **Tab 2 — Hero & Destinations:** Hero headline, paragraph, CTA buttons, origin city (`Kathmandu` default), destination-chip visibility toggle (hidden by default), 3D scene enable/disable toggle, trail toggle, speed (`slow`/`normal`), study destinations repeater, campaign end time/countdown, and configurable scrolling message.
- **Tab 3 — Homepage Sections:** Show/hide, up/down reorder, section text, card counts/columns, editable classroom/online cards, and a custom-card repeater with image, label, title, text, and link controls. PTE package count/layout/headings are independent of program-card settings; practice-material cards are WordPress posts in PTE categories.
- **Tab 4 — Pages:** Page title, intro, banner image, custom content blocks, and SEO metadata for all 16 public pages. PTE and IELTS pages also have independent countdown visibility, title, Nepal-time start, colors, and card radius settings.
- **Tab 5 — Contact & Social:** Phone, email, address, WhatsApp, social links, Google Maps embed URL, opening hours.
- **Tab 6 — Brand & Design:** Logo, favicon, navy/accent colours, font stack, button style, header style, footer text, and bottom bar links.
- **Tab 7 — Menus & Footer:** Direct link to `Appearance > Menus` plus 3 editable footer columns.
- **Tab 8 — Testimonials, Teachers & Stories:** Direct management of `advit_teacher`, `advit_testimonial`, and `advit_story` custom post types. Verified Wall of Fame score-card uploads are displayed only when the testimonial is published, verified, and has public consent.

## How to Add a Destination
1. Open **ADVIT EMS → Website → 2. Hero & Destinations**.
2. Select a country from **Add from Country Preset** (e.g., Germany, Japan, Australia) and click **+ Add Destination** (or edit lat/lng directly).
3. Click **Save Changes**.

## How to Disable the 3D Hero
1. Open **ADVIT EMS → Website → 2. Hero & Destinations**.
2. Uncheck **Enable 3D Three.js Globe** and click **Save Changes**.
3. The front page immediately renders the static SVG globe illustration fallback.

## Running Unit Tests
```bash
php advit-education-management/tests/test-website-manager.php
php advit-education-management/tests/test-plugin-cleanup.php
```
