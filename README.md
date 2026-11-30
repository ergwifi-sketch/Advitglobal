# ADVIT Global Education WordPress Platform

Independent WordPress theme and education-management plugin for ADVIT Global Education.

- Theme: `advit-theme` (v1.8.5)
- Plugin: `advit-education-management` (v1.8.2)
- Requirements: WordPress 6.4+, PHP 8.2+, and MySQL 5.7+ or MariaDB 10.4+

## Install

1. Install `advit-theme-1.8.5.zip` from **Appearance → Themes → Add New → Upload Theme**.
2. Install and activate `advit-education-management-1.8.2.zip` from **Plugins → Add New → Upload Plugin**.
3. Activate the ADVIT theme.
4. Open **ADVIT EMS → Overview** and run **Import demo content** to create the starter pages, navigation, sample artwork, practice content, and separate portal pages.
5. In **ADVIT EMS → Website**, review the hero, tagline, announcements, courses, page content, branding, contact numbers, WhatsApp numbers, and menu. Replace demo content with verified information before production.

The demo importer is included in the management plugin; it is not a second plugin and should not be installed separately. It is repeat-safe and preserves edited page content and contact details. Demo learner records are labeled; demo teachers, testimonials, and stories are drafts. No fake payment income, testimonials, ratings, success rates, or learner counts should be published.

## Included

- Responsive public pages, course templates, mobile navigation, photo-led animated hero, and reduced-motion fallback.
- Inquiry, admission, student registration, email verification, password reset, and optional Google sign-in.
- Role-specific student, teacher/staff, reception, accounts, admin, and super-admin dashboards.
- Batch-wide IELTS/PTE learning tasks, module completion tracking, assigned materials, class schedule, course dates, mock-test events, and email reminders.
- Finance entry forms and charts based on records entered in WordPress.
- Editable website content and branding through the Website Manager.
- PTE study-template demo cards for Describe Image, Essay planning, and Summarize Spoken Text.
- Student dashboard access control for admin-assigned free or paid enrollment; a paid enrollment unlocks after authorized staff records full payment.
- The Home/Courses/Programs/Teachers/Tools/Blog/About/Contact menu, a separate ADVIT Portals link, one account action button, and a responsive testimonial carousel.
- Responsive program cards with title and description columns on desktop, stacking on mobile.
- Moderated student testimonials, student account suspension/closure controls, QR payment-reference review, staff-confirmed booking requests, and voucher inventory/order workflows.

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

## Tests

```powershell
php -d extension=mbstring advit-education-management\tests\test-website-manager.php
```

The standalone test uses lightweight WordPress/database shims and requires PHP 8.2 or newer with `mbstring`.

## Release packages

The versioned installable theme and plugin ZIPs are in the project root and `dist/`. The complete-source ZIP is in `dist/`.
