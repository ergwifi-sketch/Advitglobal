# Advit Core (`advit-education-management`)

Custom WordPress plugin powering the business logic, database schema, RBAC permission matrix, hash-chained audit logs, public inquiry storage, custom post types, and the **Website Content Manager** for **ADVIT Global Education** (`https://www.advitglobaleducation.com`).

## Requirements
- WordPress 6.4+
- PHP 8.2+
- MySQL 5.7+ / MariaDB 10.4+

## Installation
1. In WordPress, upload the `advit-core-<version>.zip` file from **Plugins → Add New → Upload Plugin**. WordPress extracts the plugin folder automatically.
2. Activate **Advit Core** in WordPress Admin (`Plugins`).
3. On activation:
   - Custom tables for student, staff, public/reception inquiry and follow-up, Reception daily registers and private messages, staff attendance, payroll, batch, finance, study-abroad universities/applications/private documents/counselling, learning-task, test, task-progress, calendar, and staff-calendar assignment records are created via `dbDelta`.
   - Custom roles (`advit_super_admin`, `advit_finance_admin`, `advit_staff_admin`, `advit_teacher`, `advit_student`) and capabilities (`advit_website_view`, `advit_website_edit`) are registered.
   - Any existing legacy theme Customizer settings (`advit_*`) are migrated once into `advit_site_settings`.
4. Optional: open **ADVIT EMS → Demo Import** and run **Import demo pages and content**. The importer adds missing starter pages and sample content without replacing existing page content, settings, or menu items.

Demo testimonials, staff profiles, student records, test results, and class schedules are examples only. Replace them with verified information and obtain consent before publishing real testimonials. The importer does not fabricate income or expense transactions.

## Portal and Registration Notes
- Student registration sends an email activation link; verified students can sign in to a status-only dashboard while awaiting approval. An authorized reviewer can approve or reject the request, and approval assigns a generated student code.
- The public event calendar lets any visitor request a published, non-demo date without creating an account. Selecting an available date opens its event category, fee, and remaining-seat details with a **Book Now** option; visitors submit their name, email, and phone. Staff can schedule PTE Academic, IELTS, and Duolingo mock tests, as well as free demo classes. Paid mock tests require a positive fee and open capacity.
- Booking requests are saved as pending until staff confirms availability. Paid mock tests receive a payment link after staff approval; free demo requests can be confirmed without payment. Reception and Super Admin dashboards show booking details and daily/pending counts. Alerts are emailed to the site administrator, configured Reception account emails, and the visitor; ensure WordPress mail delivery and a valid Reception email address are configured.
- The Reception dashboard includes public consultation and official exam-date assistance requests with the visitor's name, email, phone, requested date/time, and status. New public requests and mock-test bookings also create unread Super Admin dashboard notifications that link directly to the matching request list.
- **ADVIT EMS → Booking Requests** controls homepage appointment slots. PTE, IELTS, and Duolingo can use recurring weekdays or a specific-date calendar; in specific-date mode, only selected dates are bookable and the same configured hours and slot length apply to each date.
- The homepage also accepts IELTS and Duolingo official-date assistance requests. These are sent to staff for follow-up and are not confirmed exam reservations; official slots remain subject to provider availability and confirmation.
- The demo-imported calendar entries remain non-bookable previews. In **ADVIT EMS → Event Schedule**, select **Demo class** and set its fee to `0` for a free session; staff can then confirm requests without sending a payment link. Select multiple dates to create matching schedules in one save, or create a reusable custom event type; each selected date becomes its own bookable entry with the same title, time, fee, and capacity. Use a separate save when dates need different details. The schedule list defaults to upcoming dates and includes search, date/type/status filters, a past-dates view, and 20-entry pagination. The public calendar's category filter updates dates and event cards in place without a full-page reload.
- Student portal views are limited to the signed-in student's own record and batch assignments. Teachers are limited to their assigned batches; staff/admin access is controlled by the permission matrix.
- Reception and Super Admin can review student class attendance separately from staff clock-in records, filtering by batch, student name/code, date range, and status.
- Account Management can assign a combined Staff + Teacher role. Only accounts with both roles can switch dashboards; single-role Staff and Teacher accounts stay in their corresponding workspace.
- Staff, Teacher, Super Admin, and Reception dashboards provide plus/minus controls to expand and collapse section cards; the student-goals and Accounts overview panels start collapsed.
- Role dashboards provide responsive section navigation, profile-photo upload beneath the sidebar avatar, persistent image display, and capability-appropriate links to relevant admin screens.
- My Profile lets staff and students update their name, phone, and address; email is read-only. Staff can opt into device-specific browser alerts for calendar assignments and reminders from the Staff Calendar panel.
- Browser push requires HTTPS, PHP cURL/OpenSSL/mbstring, and the bundled Web Push library. Native notifications can arrive while a browser is closed, subject to browser/OS support and notification settings. Dashboard sounds can be enabled, disabled, changed among four built-in tones, or set to a custom audio file under **ADVIT EMS → Notification Sound**. Browsers may require a dashboard click before allowing audio; websites cannot force sound while the browser is closed.
- Reception can add and manage student inquiries, filter them by inquiry date, and record dated follow-up notes in the Reception dashboard. Archive is reversible, with restore reserved for Super Admin.
- The Reception dashboard includes an admission CRM overview: lead-source breakdown, New → Contacted → Application submitted → Interview → Enrolled/Closed pipeline, and a visual application tracker. Reception can schedule dated lead calls, messages, document collection, and meetings, then mark reminders complete; the CRM uses saved inquiry records.
- Reception also has a daily register for student visits and inquiries, with searchable date/type/outcome filters, remarks, live counts, editing, and print-ready reports. New inquiries add an in-dashboard notification for Super Admin (no email is sent).
- Reception and Super Admin can exchange private dashboard messages in shared conversation threads; Super Admin can reply from the dashboard inbox.
- Each portal dashboard includes a role-specific quick-start guide to help new staff learn the available sections and workflows.
- Set a default social-share preview image under **ADVIT EMS → Website → Brand & Design**; page banners and post featured images take priority for link previews.
- Customize the Contact Us map/video card titles and desktop/mobile spacing under **ADVIT EMS → Website → Contact & Social**.
- Reception records staff attendance by date and status, with optional check-in/out; the dashboard shows all recorded statuses and can download a full-month CSV report. Reception and Super Admin can filter the follow-up schedule by date range and export it to Excel-compatible CSV or print/save it as PDF.
- Staff salary and payroll details are available only to Super Admin/WordPress administrators. Recurring monthly salary schedules, month-specific salary records, due dates, allowances, employee expenses, deductions, payments, balances, and monthly totals are kept separate from general finance views.
- WordPress Administrators and ADVIT Super Admin can enter **wp-admin**. The separate ADVIT Admin role uses its frontend role dashboard and does not receive WordPress admin access.
- The Accounts dashboard summarizes verified student payments and approved office expenses for the current year, outstanding paid-course balances, pending QR payment reviews, and finance reports. Charts use saved records; the dashboard does not invent cash/bank balances, vendor payables, or general-ledger data that ADVIT does not track.
- Non-student ADVIT-managed accounts (Staff, Accounts, Reception, Teacher, and ADVIT Admin) can change their own password from **Settings → Password & security**. Authorized administrators can remove these accounts; their email can later be reused with the previous username when no other account owns it. When a student account is closed, its login stays closed and its records are preserved while its email can be used for a separate managed account with a unique username.
- Admins set a course end date when approving a student and can change or extend it under **ADVIT EMS → Student Accounts**. Access remains available through the end date, then course/dashboard features are blocked and the student sees a contact-admin message. Existing student records without an end date remain accessible until an admin sets one.
- The approved student portal includes study-abroad application trackers with counsellor-managed milestones, an administrator-maintained university shortlist, counselling requests, upcoming published mock-test/demo-session events, and private application documents. The counsellor workspace uses a full-width responsive university form above separate shortlist and application-progress panels. Documents are stored in the database, not public media; PDF/JPG/PNG uploads are limited to 4 MB each and 12 documents per application, with downloads restricted to the student and authorized administrators.
- Batch learning tasks track per-student completion. Teachers can assign files (PDF, Word/Office, image, or video) and resource links to a whole batch or one linked student; batch materials appear to the batch, while individual assignments are visible only to the selected student. Students can preview supported files and securely download them from their dashboard. For assigned videos, teachers can upload a thumbnail or capture a frame from the local preview; thumbnails stay in private storage and use the same access checks as the video. Teachers can schedule class/mock-test events with optional meeting URLs that students can join from the dashboard, and view group progress. Super Admin can schedule meetings, staff tasks, and other events for one or more named staff members; each assignee sees the schedule on their dashboard and receives email notifications and scheduled reminders.
- For paid enrollments, students can expand the **Pay now** section to view the QR code and submit a transaction reference. Upload/enable the QR image and payment instructions under **ADVIT EMS → Student QR Payments**. Staff verification records the payment; the due amount and access lock disappear after the full fee is verified.
- Add public class cards under **ADVIT EMS → Online Classes**. Set a Featured image for the thumbnail, add a daily or weekday schedule and optional dates/times, then place `[advit_online_classes]` on any public page. Demo import adds an **Online Classes** page with this shortcode.
- Scheduled email reminders rely on working WordPress mail delivery and WP-Cron. Direct WordPress uploads may be publicly reachable; use private file delivery for confidential materials.
- Finance summaries and charts use entered database records; they do not represent real accounting advice or seed fake transactions.
- The included admissions, attendance, assessment, and payment components are a starter EMS foundation, not a complete production LMS or accounting package. Review workflows and privacy requirements before using them with real student data.

## Where Each Website Setting Lives (`ADVIT EMS > Website`)
- **Tab 1 — Announcements:** Scheduled announcement strip (`Asia/Kathmandu` start/end date-times), color preset, icon, optional CTA link, order, and active toggle.
- **Tab 2 — Hero & Destinations:** Hero headline, paragraph, CTA buttons, origin city (`Kathmandu` default), destination-chip visibility toggle (hidden by default), 3D scene enable/disable toggle, trail toggle, speed (`slow`/`normal`), study destinations repeater, campaign end time/countdown, and configurable scrolling message.
- **Tab 3 — Homepage Sections:** Show/hide, up/down reorder, editable public section titles and optional admin-list names, per-section heading style/icon/font/size/height/color/border settings, optional soft 3D title text, card counts/columns, editable classroom/online cards, and a custom-card repeater with image or video, a separately uploaded or frame-captured video thumbnail, label, title, text, normal links, or WhatsApp booking buttons. Custom homepage cards also support adjustable spacing, minimum height, image height/fit (including full-width original proportions), individual field visibility, and six card designs. WhatsApp custom-card buttons use the course/package WhatsApp number, falling back to the first Contact & Social number. Automatic heading icons match teachers, classes, and materials to relevant symbols. PTE package count/layout/headings/design are independent of program-card settings; practice-material cards are WordPress posts in PTE categories.
- **Tab 10 — Template Text:** Add exact source/replacement pairs for translated theme/plugin strings through WordPress gettext. Page and post content remains editable in the WordPress editor; unlocalized hard-coded template text must be moved into a content setting or localized before this override tab can change it.
- **Tab 4 — Pages:** Page title, intro, banner image/video with a selected or frame-captured thumbnail, custom content blocks, and SEO metadata for all 16 public pages. PTE and IELTS pages also have independent countdown visibility, title, Nepal-time start, colors, and card radius settings. The About Us achievement gallery supports the same video-thumbnail workflow.
- **Tab 5 — Contact & Social:** Phone, email, address, WhatsApp, social links, a Google Maps location/share or Embed URL, and opening hours. Admins can also select a location video and upload a thumbnail or capture a frame from its preview for the Contact Us page; its video bytes load only after a visitor presses play. Upload size remains subject to the hosting server's limits.
- **Tab 6 — Brand & Design:** Logo, favicon, navy/accent colours, font stack, button style, header style, footer text, and bottom bar links.
- **Tab 7 — Menus & Footer:** Direct link to `Appearance > Menus` plus 3 editable footer columns.
- **Tab 9 — Testimonials, Teachers & Stories:** Direct management of `advit_teacher`, `advit_testimonial`, and `advit_story` custom post types. PTE Wall of Fame records have a separate admin list and public section; verified PTE score-card uploads are displayed only when the record is published, verified, and has public consent.
- **Course Packages:** Edit package title, description, image, fees, schedule, features, button, and per-card share visibility at **ADVIT EMS → Course Packages**. Share icons are enabled by default.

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
php advit-education-management/tests/test-event-booking-calendar.php
php advit-education-management/tests/test-website-manager.php
php advit-education-management/tests/test-plugin-cleanup.php
php advit-education-management/tests/test-staff-payroll-privacy.php
php advit-education-management/tests/test-dashboard-management-authorization.php
php advit-education-management/tests/test-staff-calendar-authorization.php
php advit-education-management/tests/test-finance-dashboard-charts.php
php advit-education-management/tests/test-student-abroad-access.php
php advit-education-management/tests/test-reception-crm.php
php advit-education-management/tests/test-reception-workspace.php
php advit-education-management/tests/test-learning-material-access.php
php advit-education-management/tests/test-teacher-dashboard-overview.php
php advit-education-management/tests/test-attendance-report.php
php advit-education-management/tests/test-account-management.php
php advit-education-management/tests/test-portal-dashboard-routes.php
```
