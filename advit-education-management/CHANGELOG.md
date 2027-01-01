# Changelog — ADVIT Education Management

## [1.9.126]
### Added
- Support optional payment screenshot uploads (`JPG`/`PNG`/`WebP`, max 5 MB) in Student QR Payments with private authenticated viewing (`advit_view_payment_proof`) and an extensible `advit_verify_payment_proof` hook for real OCR/gateway verification (no fake auto-approvals; unverified screenshots prompt students to contact ADVIT admin for full access approval).
- Add admin **Approve download / Lock to view only** controls per study material (`advit_learning_toggle_material_download`).
- Display course + section labels, access status badge, and **Received date** on every study material card.

### Fixed
- Move `.advit-student-material-library` modal initialization outside `[data-advit-print].forEach()` in `portal.js` so clicking PDF, image, video, audio, and linked/blog materials opens properly inside the Student Portal viewer.
- Enforce `_advit_material_download_allowed` server-side (view-only by default until explicitly approved by admin).
- Harden protected material and linked-document previews against right-click, copy, selection, drag, `Ctrl+P/S/C/U/A/X`, print CSS, and `PrintScreen`/tab-blur deterrence.

### Changed
- Tighten typography hierarchy and spacing in `portal.css` for cleaner, more compact dashboards across all roles.

## [1.9.125]
### Added
- Enable the collapsible **`+` / `−`** toggle button on every Student Portal card, including all Study Abroad / Consultation sections (`My applications`, `Universities`, `Documents`, `Book counselling`, `Upcoming events`, `Services for your journey`), while keeping eyebrow labels visible above collapsed headings.
- Add a dynamic course/class catalog (`advit_course_catalog`) in `Advit_Students` with defaults for **IELTS Academic**, **IELTS General**, **PTE Academic**, **PTE Core**, **Duolingo English Test**, **TOEFL iBT**, **English Foundation**, **Spoken English**, legacy slugs, and an inline **+ Add class / course** form in the **Classes & Batches** panel so future classes and batches can be added without code changes.

### Changed
- Reorder Student Portal sections and sidebar menu to match 1:1 from top to bottom: Education / IELTS / PTE / Classes, Leave, and Payments first; Consultation / Study Abroad sections last; Utility (`Notifications`, `Dashboard guide`, `My profile`, `Settings`) at the bottom.

## [1.9.124]
### Added
- Show Fee, Paid, and Due balances directly in the **Payment access** column of **ADVIT EMS → Student Accounts**.
- Add a direct **+ Record payment** inline form (pre-filled with the exact remaining due balance) using the real `Advit_Payments::add_payment()` ledger so manual cash, bank, eSewa, Khalti, Card, Cheque, or QR payments are verified and immediately unlock **Full access**.
- Add a direct **Pending QR → Approve** banner and per-student link whenever website QR submissions are awaiting verification.
- Add an inline **Edit fee / mode** form in **Student Accounts** to update course fees or switch between Paid and Free access.

## [1.9.123]
### Fixed
- Move the Student QR Payment URL input inside `.advit-payment-qr-upload` and persist `qr_image_id` alongside `qr_image_url` so uploaded QR images stay saved and visible as thumbnails after reload.
- Update admin media picker JavaScript to enable/disable the Remove button cleanly and update QR thumbnail previews when entering a URL directly.
- Enforce master QR ON/OFF and per-area visibility toggles on Booking Payments and Voucher Orders (previously Booking Payments ignored the `enabled` toggle).

### Added
- Granular admin ON/OFF switches in **Student QR Payments** for Student Fee Payments, Voucher Orders, and Booking Payments, plus audit logging on settings save.

## [1.9.122]
### Added
- Allow students to sign in using their Student ID/code (e.g., `ADV-2026-0003`) in addition to email or username.
- Add **Reactivate** action for closed student accounts (with safe restoration of archived email addresses when still available).
- Add **Delete account** action in **ADVIT EMS → Student Accounts** to delete student login accounts while archiving and preserving student and payment records.

### Fixed
- Allow student logins submitted from the Student Portal login page to open the Student Dashboard instead of being blocked by the generic `wp-login.php` restriction, and show clear error notices for closed, suspended, or pending student accounts.
- Select `id`, `total_fee`, and `total_paid` in **Student Accounts** so payment-access badges calculate accurately without PHP warnings.

## [1.9.121]
### Changed
- Student sign-in icon layout moved beside the access title.

## [1.9.120]
### Changed
- Student sign-in access icon and blue-gold card styling updated.

## [1.9.119]
### Changed
- Selected dashboard section borders now combine the ADVIT blue and gold brand colors for clearer active-section visibility.

## [1.9.118]
### Added
- Course and module grouped student material library with portal preview modal.

### Changed
- Student materials open inside the dashboard and no longer expose direct download actions.
- Copy, print, right-click, drag, and keyboard save shortcuts are blocked in material preview.

## [1.9.117]
### Fixed
- Remove duplicate Leave calendar entry from Super Admin menu.

### Changed
- Student leave requests are automatically approved.
- Student leave creates dashboard notifications for the assigned batch teacher and Reception.
- Leave calendar displays the number of people on approved leave today.

## [1.9.116]
### Added
- Student Accounts now shows Payment access: Full access, Partial access, or Payment due.
- Student payment lock explicitly identifies partial access.

### Changed
- Learning-related student dashboard cards open by default so PTE materials, tasks, and templates are visible.

## [1.9.115]
### Changed
- Student role sign-in card styling now matches the dedicated portal access presentation.

## [1.9.114]
### Added
- Shared leave calendar for students, teachers, staff, reception, accounts, and administrators.
- Student, batch, fee, paid, due, and payment status details in the hand-cash record dropdown.

### Changed
- Record verified income supports multiple installments and full portal access unlock after full fee payment.
- Student dashboard menu cards use expandable open/close controls and role-aware gold active highlighting.
- Payment save confirmation remains visible for one second and redirects use explicit success notices.
- Login audit processing is deferred until after the response.

## [1.9.95]
### Added
- Allow free Demo class dates and confirm their booking requests without a payment link.

## [1.9.91]
### Added
- Show the account's role and assigned portal after a successful login attempt through the wrong portal, with a direct sign-in link.
- Route Staff-only, Teacher-only, and Staff + Teacher accounts to the Teacher & Staff Portal.

## [1.9.90]
### Added
- Add clear-all notifications and include Super Admin, ADVIT Admin, and Reception in the role permission matrix.
- Restrict standard WordPress login for portal accounts and route wrong-portal attempts to the portal selection page.

## [1.9.89]
### Added
- Add shared/unassigned Reception inquiries with claim and reassignment workflows for Reception and Super Admin accounts.
- Add Reception inquiry CSV export and receptionist-wise ownership visibility.
- Add manual front-desk payment fields, student ledger linking, and CSV booking export.
- Link verified website booking payments to matching active student ledgers automatically.
### Changed
- Separate inquiry creation ownership from current assignment ownership.

## [1.9.88]
### Added
- Allow Super Admins to permanently delete archived Reception inquiries together with their dated notes and scheduled follow-up tasks.
- Sync dashboard sidebar selection with the matching section and highlight it across staff, teacher, account, student, reception, and admin dashboards.
- Highlight the daily-entry disclosure and add an expandable, highlighted title for daily-register filters.
### Changed
- Clarify daily contact-note fields and move My Profile above Teacher workspace actions.

## [1.9.87]
### Added
- Add per-package controls for showing or hiding the public share button; sharing is enabled by default for existing packages.
- Support document attachments in Super Admin messages and replies.

## [1.9.86]
### Added
- Add date-filtered Reception follow-up reports with Excel-compatible CSV export and browser print/PDF support.
- Show all recorded staff-attendance statuses and allow full-month CSV reports.

## [1.9.85]
### Added
- Add a weekly repeat option for PTE and IELTS course-page start countdowns.

## [1.9.84]
### Fixed
- Purge website, WordPress object, and supported page/CDN caches whenever Website Manager settings or public posts are saved.

## [1.9.83]
### Added
- Add a Reception student class-attendance report with batch, student, date, and status filters plus pagination.
- Allow managed accounts to receive both Staff and Teacher roles and switch workspaces from the dashboard.
### Fixed
- Restrict dashboard switching to dual-role accounts and keep single-role accounts in their assigned workspace.
- Explain the exact reason a class date is rejected and treat legacy zero dates as unset batch boundaries.

## [1.9.82]
### Fixed
- Show the specific attendance validation error in dashboards and explain the allowed batch dates and class days beside the attendance form.

## [1.9.81]
### Added
- Add video thumbnail upload and current-frame capture across Website Manager videos and private teacher-assigned video materials.
- Add video media and poster support to custom homepage cards; preserve poster images for PTE promotional videos.
### Fixed
- Render selected Contact Us video thumbnails reliably, including when a generated image size is unavailable.

## [1.9.80]
### Added
- Add editable Contact Us location-card titles and configurable card spacing.

## [1.9.79]
### Added
- Add a configurable default social-sharing preview image for website links.

## [1.9.78]
### Added
- Add Contact Us location video and admin-selected thumbnail settings with lazy-on-play delivery.

## [1.9.77]
### Changed
- Make custom homepage-card images fill the card width at their original proportions by default and migrate the previous contain default.

## [1.9.76]
### Added
- Add custom homepage-card controls for spacing, minimum height, image sizing/fitting, field visibility, and a sixth glass design.

## [1.9.75]
### Added
- Allow teachers to share files and resource links with a whole batch or one linked student; show targeted resources only to that student and keep file downloads protected.
- Add plus/minus expand and collapse controls to staff and teacher dashboard sections.
### Fixed
- Match attendance weekdays using the batch date in the WordPress timezone, independent of the site's translated weekday names.
- Show the server's validation message when a dashboard form submission is rejected instead of hiding it behind a generic error.

## [1.9.74]
### Added
- Add central exact-text overrides for translated theme/plugin strings and optional custom names for homepage section controls.
- Add a separate PTE Wall of Fame admin list, keeping verified PTE results and Wall of Fame demos apart from regular testimonials.
- Add a WhatsApp booking destination for custom homepage card buttons.

## [1.9.73]
### Added
- Add configurable dashboard notification sounds with four built-in tones, global on/off, and custom audio upload from the ADVIT EMS admin screen.

## [1.9.72]
### Fixed
- Show live unread-message badges in the Reception/Super Admin sidebar and notification bell without automatically opening a new conversation.

## [1.9.71]
### Fixed
- Keep the recurring missing-base-salary reminder visible in Payroll without turning it into a toast on every dashboard load.

## [1.9.70]
### Fixed
- Submit message deletion and conversation clearing as normal confirmed forms so the generic AJAX handler cannot show a false failure after a successful delete.

## [1.9.69]
### Improved
- Collapse the conversation preview and new-message form while a thread is open, leaving one active chat history and reply composer.
- Align sent and received messages as separate chat bubbles.

## [1.9.68]
### Added
- Display each user's saved address beneath their name in the shared dashboard sidebar, including student-record addresses.

## [1.9.67]
### Fixed
- Require an explicit saved-message status and thread ID before showing a successful message-send confirmation.
- Show Reception’s latest conversation by default and open newly received message threads from live dashboard updates.
- Keep custom-role `admin-post.php` submissions working by sanitizing the script basename rather than the full path, so profile and message handlers execute.

## [1.9.66]
### Fixed
- Removed the duplicate Reception/Super Admin profile accordion toggle so the profile panel opens and closes consistently.
- Verify student address writes against the saved student record before reporting a successful profile update.
- Allow secure image/video message attachments for authorized Reception and Super Admin accounts without requiring the separate Media Library upload capability; clean up files when a message cannot be saved.

## [1.9.65]
### Fixed
- Fixed profile address and photo saves across student and staff dashboards; added a Media Library photo selector for authorized users.
- Restored the active dashboard section and expanded payroll details after form submissions across all dashboards.

## [1.9.64]
### Added
- Added PTE Preparation Packages to homepage section visibility and up/down ordering controls.

## [1.9.63]
### Added
- Added dashboard notifications for student class meeting links and staff calendar events, with optional meeting URLs in staff meetings.
- Added expense edit and soft-delete actions with Super Admin dashboard and email summaries.
- Added profile phone verification requests and clearer dashboard action feedback.
- Improved inquiry and Reception messaging notifications, history, and attachment handling.

## [1.9.62]
### Added
- Added a separate dashboard-configurable WhatsApp number for course/package cards while preserving the floating WhatsApp contact list.
- Added editable homepage statistics with live enrolled-student totals and a manual count option.
### Fixed
- Corrected the default admin notification email spelling and normalize known legacy misspellings.

## [1.9.61]
### Added
- Added an editable About Us achievement gallery with image/video cards, grid or slider layouts, per-card visibility, and customizable styling.
- Added three clearly labeled demo gallery photos and safe gallery settings migration defaults.

## [1.9.60]
### Added
- Added responsive header and navigation appearance controls to Website → Brand & Design, including per-item colours, sizing, spacing, dropdown styling, and mobile menu panel settings.

## [1.9.59]
### Fixed
- Finance dashboard no longer shows a QR payment review link to custom roles that are redirected away from WordPress admin.

## [1.9.58]
### Fixed
- Removed the Staff dashboard link that redirected custom staff accounts back to the frontend because WordPress admin is restricted to administrators and Super Admins.

## [1.9.57]
### Added
- Reception dashboard visitor-booking rows now include a permission-checked delete/cancel action; unpaid requests can be permanently deleted, while paid records remain for audit.

## [1.9.56]
### Fixed
- Constrain expanded dashboard section wrappers and their contents to the available column width, preventing desktop and mobile clipping across dashboards.

## [1.9.55]
### Fixed
- Dashboard grids adapt to their available content width, keeping Reception and other role dashboards responsive without clipping wide tables.
- Dashboard section links open collapsed targets before scrolling, and form submissions keep the active section in view.
- The staff-workspace link opens in a new tab so the current dashboard remains in place.

## [1.9.54]
### Added
- Homepage Wall of Fame results automatically rotate at an admin-configurable interval, with an option to disable rotation.

## [1.9.53]
### Fixed
- Account creation verifies and recovers a user persisted before a registration-hook exception, while mail, password-link, and audit failures become explicit partial-status results instead of a generic critical-error page.

## [1.9.52]
### Added
- Reception and Super Admin dashboard sections can be expanded or collapsed, with pending request and unread message counts in navigation.
- Reception messages and replies report successful delivery, keep the selected conversation open, and alert the other side of the conversation.
- Attendance saves confirm success, show the present/late staff for the selected date, and let Super Admin review the detailed log.
### Fixed
- Account role changes show the updated account's current role with a checkmark.
- Website requests notify both Reception and Super Admin accounts.
- Reception attendance entries cannot overwrite a saved staff/date record; Super Admin and WordPress administrators can correct records.

## [1.9.51]
### Changed
- Homepage section settings are collapsible, section labels are emphasized, and move controls are larger.

## [1.9.50]
### Changed
- Class countdown defaults now use red timer numbers, and existing default colors migrate safely.

## [1.9.49]
### Added
- Website Manager controls for PTE promotion slides, package/resource card visibility, blog thumbnails/excerpts, and Wall of Fame pagination.
- Homepage section order remains fully adjustable in Website customization.

## [1.9.48]
### Added
- Teacher dashboard overview with assigned-batch and learner metrics, real task-completion progress, upcoming classes and events, and quick links to existing teaching tools.
- Teacher-specific sidebar links for classes, students, tasks, materials, attendance, and the learning calendar.

## [1.9.47]
### Added
- Destination presets for 211 countries and territories, including Nepal with Kathmandu coordinates.
- Clear approval and rejection badges across student, class, booking, payment, study-abroad, and voucher review screens.
- Recent student payment and voucher order history with visible reviewed statuses.
- Audit-log pagination with 50 rows per page and selected-entry archiving that preserves the hash chain.
### Fixed
- Homepage advertisement images fall back to their original attachment URL when a large image size is unavailable.

## [1.9.46]
### Added
- Separate admin-configurable booking schedules for each service, with a maximum 180-day booking horizon and service-aware rescheduling.
- Teacher workspace for assigned class batches, including schedule/live status, attendance, tasks, batch announcements, and study materials with previews.
- Staff accounts assigned as batch teachers can switch between their Staff and Teacher workspaces.
- Public mock-test calendars can filter by test type and show all scheduled events when a visitor selects a date.

## [1.9.45]
### Added
- Admins can configure one notification/contact email used for admin alerts and the public Contact Us page.
- Booking, class, account, and student notifications use the configured ADVIT email address.

## [1.9.44]
### Added
- Booking admins can review a month-by-month appointment calendar with pending requests, occupied slots, and same-time conflict warnings before approval.
- Portal access requests send a staff email notification and provide call, WhatsApp, and email links in the inquiries dashboard.
- Booking date management controls are available in admin appointment and event request tables.
- Published event booking types all require an admin-set fee and display the fee before booking.
### Fixed
- Restored booking payment and management handlers as class methods and aligned the delete form with its accepted action.

## [1.9.43]
### Added
- Approved date bookings can collect QR/manual payments through a secure email link, with staff payment verification and student portal reminders for linked accounts.
- Booking payment confirmation emails include the booked date, WhatsApp support link, and ADVIT Global Education Team signature.
### Fixed
- Matched the event booking insert format list to its stored fields.

## [1.9.42]
### Changed
- Booking timezones default to Nepal, timezone labels show their UTC offset, and time options show only AM/PM time.

## [1.9.41]
### Added
- Public appointment and event booking forms can display booking times in a visitor-selected timezone, default to the browser timezone, and identify times with AM/PM.
- Booking requests retain the visitor timezone and include both visitor-local and ADVIT schedule times in staff notifications.
- Appointment requests include a calendar that marks dates with at least one open slot and prevents selecting fully booked dates.

## [1.9.40]
### Added
- Super Admin can collapse or expand the student-goals and accounts-overview panels to save dashboard space.
### Fixed
- Closed student accounts retain their student/payment history while their email can be reused for a separate managed account.

## [1.9.39]
### Fixed
- Kept a single Sign out action in the site header and removed the duplicate from dashboard sidebars.

## [1.9.38]
### Fixed
- WordPress Administrators and ADVIT Super Admin can enter wp-admin after login; ADVIT Admin remains limited to the separate portal dashboard.

## [1.9.36]
### Changed
- Renamed the homepage booking section to **English Test Dates & Class Requests** and updated its description to cover PTE, IELTS, and Duolingo.
- Existing saved PTE-only default copy migrates safely while custom website text is preserved.

## [1.9.35]
### Added
- Reception dashboard now lists public appointment and official exam-date assistance requests with visitor contact details and request status.
- New public and event-date bookings create unread Super Admin dashboard notifications linking to their respective request lists.

## [1.9.34]
### Added
- PTE, IELTS, and Duolingo categories for staff-scheduled mock-test dates, shown in public calendars and Reception booking records.
- Separate IELTS and Duolingo official-date assistance cards; these collect requests for staff follow-up and do not claim provider-confirmed reservations.
### Changed
- The public mock-test calendar and booking instructions now cover PTE, IELTS, and Duolingo practice dates.

## [1.9.33]
### Changed
- Calendar date selection now opens the event details with available seats, fee, and a clear Book Now option.
- Visitors can submit booking requests without creating an account; name and contact details are saved for Reception review.

## [1.9.32]
### Added
- Student-account-gated event booking with clickable available calendar dates, server-verified student identity, and a Reception/Super Admin booking-request panel.
- Booking notifications to site administrators, Reception user accounts, and the requesting student.
### Changed
- Booking records now retain the associated WordPress student account; existing records migrate with no linked account.

## [1.9.31]
### Changed
- Reorganized the counsellor university form into a full-width responsive panel, with the shortlist and application progress in balanced cards below.
- Improved empty-state guidance and reduced wasted desktop space in the study-abroad workspace.

## [1.9.30]
### Added
- Reception daily register with date, type, outcome, and name filters, editable remarks, summary counts, and print-ready reports.
- Reception-to-Super-Admin dashboard conversations with shared unread inbox and reply support.
- Super Admin dashboard notifications for new Reception inquiries (in-dashboard only).
- Role-specific quick-start guides across student, Reception, Accounts, staff, and admin dashboards.

## [1.9.29]
### Added
- Admins and authorized staff can view real batch rosters, search active students, assign or move students, and remove students from batches.
- Class batches can be assigned to an ADVIT teacher from the dashboard.
### Fixed
- Approving a class request now enrolls the student into that batch, prevents accidental cross-batch assignment, and keeps capacity counts accurate.
- Demo batches no longer appear in staff learning selectors or accept staff learning actions.
- Batch schedules use the site-local date when deciding which classes run today.

## [1.9.28]
### Fixed
- Prevented dashboard content and wide management tables from creating page-wide horizontal scrolling across roles and screen sizes.

## [1.9.27]
### Added
- Admin-managed destination cost references and document checklists for eight study-abroad destinations.
- Cost and visa-funds calculator with NPR exchange-rate conversion and staff-managed course eligibility finder.
- Course-level minimum GPA, IELTS/PTE, and study-gap criteria in the university directory.
- Homepage MD-message portrait controls and configurable page-banner media and visual styling.
- Page intro/tagline visibility, font, size, and text color are configurable per page.

## [1.9.26]
### Fixed
- Desktop dashboards stay within the available page width, and finance cards and charts reflow at narrower desktop sizes.

## [1.9.25]
### Fixed
- Admin and student portal links now create a missing dashboard page or add the dashboard shortcode to an existing page before linking to it.

## [1.9.24]
### Changed
- The homepage classroom and online learning section appears before the teacher profiles section, including on existing saved layouts.

## [1.9.23]
### Changed
- All role-based dashboards can collapse or expand the My Profile panel from its plus/minus heading.
- Dashboard sections and accounts navigation fit narrow mobile screens; management tables scroll within their own section.

## [1.9.22]
### Added
- Administrators can choose the mobile corner position of the homepage/PTE hero globe.

## [1.9.21]
### Fixed
- All role-based dashboards show a centered mobile profile header and a two-column menu with sign out.
- Profile photo upload is tucked behind an accessible plus/minus toggle in every dashboard.

## [1.9.20]
### Fixed
- Student, administration, accounts, staff, and reception dashboards now keep the sidebar within the viewport and allow independent mouse-wheel scrolling.

## [1.9.19]
### Added
- In-dashboard student notification bell with unread count, notification links, and mark-all-read support.
- Stage-wise study-abroad application email and in-app notifications.
- Document review and counselling status email and in-app notifications.

## [1.9.18]
### Added
- Reception dashboard admission CRM overview with lead-source tracking, application/interview milestones, visual pipeline counts, and a live scheduled-follow-up list.
- Reception can schedule dated calls, messages, document collection, and meetings for active leads, then mark reminders complete.
- Database migration adds lead source and private follow-up task records without changing existing inquiry or follow-up history.

## [1.9.17]
### Added
- Student portal study-abroad planning with multiple university application trackers, visual milestone progress, an administrator-managed university shortlist, counselling requests, upcoming ADVIT events, support links, and dashboard quick actions.
- Private student application document upload/download and administrator review, with ownership checks and PDF/JPG/PNG uploads limited to 4 MB per file and 12 documents per application.
- Authorized Super Admin study-abroad workspace for milestone updates, university publishing, document reviews, and counselling follow-up.
- Study-abroad database tables, portal navigation, responsive dashboard styling, and access-control tests.

## [1.9.16]
### Changed
- The Accounts dashboard leads with ADVIT's year-to-date collections, approved expenses, student balances, QR payment reviews, and transaction reporting.
- Added responsive six-month income-versus-expense and year-to-date expense-category charts, including a pie chart.

## [1.9.15]
### Changed
- Clarified that the account setup invitation goes to the staff member's saved email, while the separate admin alert goes to the ADVIT admin mailbox.
- Managed account roles can be updated by an authorized account manager, with self and privileged accounts protected.

## [1.9.14]
### Added
- Staff can opt in to device-specific browser push notifications for assigned calendar events and scheduled reminders; a brief sound plays when the dashboard is open and browser audio is permitted.
- Authorized staff can upload/select or remove the student QR payment image in ADVIT EMS > Student QR Payments.
- Staff and students can update their profile name, phone, and address from My Profile; email remains read-only.

### Fixed
- Dashboard profile-photo uploads no longer fail WordPress’s unrelated default form-action check after the portal’s own authorization and upload validation.

## [1.9.12]
### Added
- Super Admin staff calendar assignments for meetings, tasks, and other events, with multi-staff selection by name, dashboard schedules, email notifications, and scheduled reminders.
- A dedicated staff-calendar assignment table and authorization coverage.

## [1.9.11]
### Added
- Per-section homepage title design controls and separate PTE packages heading settings.
- Reception dashboard inquiry tracking with date filters, editable student details, dated follow-ups, archive, and Super Admin restore.
- Reception-managed staff attendance with date-wise status and optional check-in/out; Super Admin can review attendance.
- Super Admin-only recurring staff salary schedules, monthly salary records, dated allowances/expenses/deductions, payment history, due dates, and payroll totals.
- Responsive, accessible dashboard panels for inquiry, attendance, and private payroll workflows.

## [1.9.10]
### Changed
- Task title and instructions each occupy a full-width row inside the batch task card.

## [1.9.9]
### Added
- Education Consulting page defaults for Australia, the United Kingdom, and Canada, with customizable demo profiles and service details.

## [1.9.8]
### Fixed
- Oversized profile-photo uploads return to the dashboard and display the maximum allowed size instead of an invalid-submission page.
- Password security settings open from the last sidebar item.
### Changed
- Profile-photo format and size guidance is clearer and better spaced in the dashboard sidebar.

## [1.9.7]
### Changed
- Account administrators can reveal or hide an initial password, which now requires at least 8 characters.

## [1.9.6]
### Fixed
- Profile-photo controls across all dashboards now show the server-aware maximum image size and explain oversized uploads.
- ADVIT account management now creates named staff roles with phone numbers and initial passwords, emails reset links to users, supports self-service password changes, and allows managers to remove managed accounts.
- New account notifications now include student registrations and are sent to the configured ADVIT admin email.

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
