# ADVIT Global Education WordPress Platform

Independent WordPress theme and education-management plugin for ADVIT Global Education.

- Theme: **Advit Theme** (`advit-theme`, v1.9.73)
- Plugin: **Advit Core** (`advit-education-management`, v1.9.113)
- Requirements: WordPress 6.4+, PHP 8.2+, and MySQL 5.7+ or MariaDB 10.4+

## Install

1. Run `.\create-release.ps1` to build the installable theme and plugin ZIPs.
2. Upload the generated plugin ZIP from **Plugins → Add New → Upload Plugin** and activate **Advit Core**.
3. Upload the generated theme ZIP from **Appearance → Themes → Add New → Upload Theme** and activate **Advit Theme**.
4. Open **Appearance → Advit Setup** and click **Import demo pages and content**. This creates the starter pages, assigns their page templates, sets the homepage, creates navigation, and adds sample content. The importer runs only after your confirmation and requires Advit Core to be active. A setup notice also links to this page after theme updates.
5. In **ADVIT EMS → Website**, edit the hero and sections. Tab 2 manages hero text/images; Tab 3 controls section visibility/order, card counts, columns, and the five card styles (standard, compact, featured, bordered, and gradient), including teacher directory profiles and Wall of Fame columns; Tab 4 manages page content and program cards. The About Us page also includes an achievement-gallery editor for grid/slider layouts and image/video cards. Replace imported sample content with verified information before production.
6. If imported page links still show 404, open **Settings → Permalinks** and click **Save Changes** once to refresh WordPress URLs.

The demo importer is included in the management plugin; it is not a second plugin and should not be installed separately. It is repeat-safe and preserves edited page content and contact details. Imported sample content can include illustrative profiles, testimonials, scores, and schedules; replace these with verified information before production. Do not publish fake payment income, testimonials, ratings, success rates, or learner counts.

## Recent public-content changes

- Removed public-facing “DEMO” labels from About Us team cards, teacher profiles, testimonials, success stories, achievement cards, and trial-class previews.
- Updated the About Us and Education Consulting content to use editable real-profile fields instead of demo-profile wording.
- Renamed public demo/trial content terminology where appropriate so public cards do not show misleading sample labels.

On the next admin page load after Advit Core is installed or updated, older inactive Advit Core / ADVIT Education Management copies from ADVIT Global Education are automatically removed. Active plugin copies and unrelated plugins are left untouched.

## Included

- Responsive public pages, course templates, mobile navigation, photo-led animated hero, and reduced-motion fallback.
- Inquiry, admission, student registration, email verification, password reset, and optional Google sign-in.
- Role-specific student, teacher/staff, reception, accounts, admin, and super-admin dashboards.
- Reception-owned student inquiry and follow-up tracking plus date-wise staff attendance; Super Admin can review attendance and manage private staff payroll.
- Super Admin-only recurring salaries, due dates, reimbursements/adjustments, salary payments, balances, and monthly payroll totals.
- Super Admin staff calendar for assigning meetings and tasks to named staff, with dashboard notifications, email alerts, and scheduled reminders.
- Batch-wide IELTS/PTE learning tasks, module completion tracking, assigned materials, class schedule, course dates, mock-test events, and email reminders.
- Finance entry forms and charts based on records entered in WordPress.
- Editable website content and branding through the Website Manager.
- Per-section responsive homepage heading styles with independent font, icon, size, background, border, and color controls.
- PTE study-template demo cards for Describe Image, Essay planning, and Summarize Spoken Text.
- Student dashboard access control for admin-assigned free or paid enrollment; a paid enrollment unlocks after authorized staff records full payment.
- The Home/Courses/Programs/Teachers/Tools/Blog/About/Contact menu, a separate ADVIT Portals link, one account action button, and a responsive testimonial carousel.
- Responsive program cards with title and description columns on desktop, stacking on mobile.
- Moderated student testimonials, student account suspension/closure controls, QR payment-reference review, staff-confirmed booking requests, and voucher inventory/order workflows.
- Account-required event calendar bookings with clickable published dates, student identity verification, Reception dashboard records, and administrator/Reception/student email alerts.
- One floating WhatsApp selector, icon-led contact cards, consistent 3D-style headings, and higher-contrast responsive login forms that keep focused fields visible when the mobile keyboard opens.
- Editable PTE course packages, teacher profiles, booking requests, campaign ticker, and a Wall of Fame that labels demo material and only shows real PTE results after verification and student consent.
- Admin-managed non-student accounts with restricted portal roles, password setup links, admin email notifications, and account activity in Audit Logs.
- Role-aware wrong-portal login guidance that names the account role, links to the correct portal, and highlights that portal in the directory.
- Admin-managed classroom and online batch calendars with date ranges, class days/times, capacity and location/meeting details; approved students request highlighted dates, while reception/admin review requests and private online links appear only after approval.
- Two explicitly fictional PTE score cards and non-bookable class calendars are imported as clearly labeled design previews.

## १.८.० मा थपिएका मुख्य सुविधा

- Home page बाट portal cards हटाएर छुट्टै Portals directory मा Student, Staff, Reception, Accounts र Admin portal राखिएको छ।
- Logged-out visitor लाई एउटै Sign up button देखिन्छ; signed-in session मा त्यसैको label Log in हुन्छ। नयाँ विद्यार्थीले login पेजबाट account खोल्न सक्छन् र पहिले दर्ता भएको email ले sign-in सूचना देखाउँछ।
- विद्यार्थीले सार्वजनिक रूपमा देखाउन स्पष्ट सहमति दिएपछि testimonial पठाउँछन्; admin approval पछि मात्र carousel मा देखिन्छ।
- Admin ले विद्यार्थी account suspend, पुनः सक्रिय वा close गर्न सक्छ। Close गर्दा रेकर्ड सुरक्षित रहन्छ र login रोकिन्छ।
- QR payment reference staff ले verify गरेपछि मात्र payment ledger मा दर्ता हुन्छ।
- Booking हरू request का रूपमा रहन्छन् र staff confirmation चाहिन्छ; यसले बाह्य परीक्षा booking स्वतः गर्दैन।
- Voucher order staff ले verify गरेपछि stock घट्छ र code जारी हुन्छ। Voucher बिक्री हाल course-fee financial reports मा जोडिएको छैन।

## १.५.० मा थपिएका मुख्य सुविधा

- PTE विद्यार्थीका लागि Describe Image, Essay Planner र Summarize Spoken Text का नमुना कार्ड demo import मा समावेश छन्।
- विद्यार्थीलाई admin ले Free वा Paid enrollment दिन सक्छ।
- Paid enrollment मा पूरा शुल्क staff ले WordPress मा अभिलेख गरेपछि मात्र विद्यार्थी dashboard र अध्ययन सामग्री खुल्छ।
- पुरानो student database मा `billing_mode` column सुरक्षित रूपमा थपिन्छ; पहिलेका विद्यार्थीलाई default रूपमा Free राखिन्छ।

Google sign-in requires a configured Web Client ID and matching authorized origin. Email verification and reminders require working WordPress mail delivery; scheduled reminders depend on WP-Cron being run. Uploaded learning files use the WordPress uploads area, so configure private file delivery if their content must not be publicly reachable by URL.

Review workflows, privacy controls, backups, mail delivery, and applicable local legal requirements before using real student or financial data.
WordPress-generated responses add baseline security headers; configure the web server or CDN for static assets and disable PHP's `expose_php` setting there as well.

## Tests

```powershell
php advit-education-management\tests\test-class-enrollment.php
php advit-education-management\tests\test-event-booking-calendar.php
php -d extension=mbstring advit-education-management\tests\test-website-manager.php
php advit-education-management\tests\test-staff-payroll-privacy.php
php advit-education-management\tests\test-dashboard-management-authorization.php
php advit-education-management\tests\test-staff-calendar-authorization.php
php advit-education-management\tests\test-profile-photo-upload.php
php advit-education-management\tests\test-portal-dashboard-routes.php
php advit-theme\tests\test-template-tags.php
php advit-theme\tests\test-google-id-token-verification.php
php advit-theme\tests\test-header-navigation-settings.php
php advit-theme\tests\test-about-achievement-gallery.php
```

The standalone tests use lightweight WordPress/database shims and require PHP 8.2 or newer. The Google ID-token verification test also requires OpenSSL and `mbstring`; it prints a skip message when either extension is unavailable.

## Release packages

Run `.\create-release.ps1` from the project root after updating the version headers/constants. The script validates versions and builds versioned theme and plugin ZIPs, each with the correct top-level folder for WordPress automatic extraction. It removes older versioned ADVIT release ZIPs from the project root and `dist/`. The source folders remain in the repository and are not intended for WordPress upload.
