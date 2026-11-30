# ADVIT GLOBAL EDUCATION — System Architecture

## 1. Platform Overview

**ADVIT GLOBAL EDUCATION** (`https://www.advitglobaleducation.com`) is a WordPress-based Education Management System (EMS), Learning Management System (LMS), Accounting Platform, and Public Website designed for an IELTS and PTE preparation institute in Nepal (currency: `NPR`, timezone: `Asia/Kathmandu`, language: English).

### Core Separation Principle
- **`advit-education-management/` (Plugin):** Owns all business data, custom database tables, custom post types (`advit_testimonial`, `advit_teacher`, `advit_story`), RBAC roles & permission matrix, hash-chained audit logs, inquiry persistence, and the canonical **Website Content Manager** (`ADVIT EMS > Website`). Data survives theme switches.
- **`advit-theme/` (Theme):** Owns public presentation, responsive UI, 3D WebGL Flight Hero + SVG fallback, announcement strip, IELTS band estimator UI, public templates (16 pages), and accessible forms. Reads canonical content via the plugin API with safe defaults.

---

## 2. Folder Structure

```text
Advit Global Education/
├── ARCHITECTURE.md
├── advit-education-management/
│   ├── advit-education-management.php
│   ├── uninstall.php
│   ├── README.md
│   ├── CHANGELOG.md
│   ├── includes/
│   │   ├── class-advit-install.php
│   │   ├── class-advit-roles.php
│   │   ├── class-advit-audit.php
│   │   ├── class-advit-cpt.php
│   │   ├── class-advit-inquiries.php
│   │   ├── admin/
│   │   │   ├── class-advit-admin.php
│   │   │   └── assets/
│   │   │       ├── admin.css
│   │   │       └── admin.js
│   │   └── website/
│   │       ├── class-advit-website-schema.php
│   │       ├── class-advit-website-store.php
│   │       └── class-advit-website-admin.php
│   └── tests/
│       └── test-website-manager.php
└── advit-theme/
    ├── style.css
    ├── functions.php
    ├── header.php
    ├── footer.php
    ├── front-page.php
    ├── home.php
    ├── page.php
    ├── single.php
    ├── archive.php
    ├── index.php
    ├── 404.php
    ├── README.md
    ├── CHANGELOG.md
    ├── inc/
    │   ├── template-tags.php
    │   ├── customizer.php
    │   └── forms.php
    ├── template-parts/
    │   ├── announcement-strip.php
    │   ├── hero-globe-fallback.php
    │   ├── form.php
    │   ├── page-banner.php
    │   └── content-blocks.php
    ├── templates/
    │   ├── template-about.php
    │   ├── template-course-ielts.php
    │   ├── template-course-pte.php
    │   ├── template-course-spoken.php
    │   ├── template-course-other.php
    │   ├── template-teachers.php
    │   ├── template-success-stories.php
    │   ├── template-testimonials.php
    │   ├── template-mock-tests.php
    │   ├── template-contact.php
    │   ├── template-online-admission.php
    │   ├── template-student-login.php
    │   ├── template-portal-access.php
    │   └── template-legal.php
    └── assets/
        ├── css/
        │   └── main.css
        ├── js/
        │   ├── main.js
        │   └── hero-globe.js
        └── vendor/
            └── three/
                ├── three.module.min.js (v0.170.0)
                └── LICENSE (MIT)
```

---

## 3. Database Architecture

### Implemented in Current Foundation (Phase 1 & Core EMS)
1. `{prefix}advit_students` — Student master records, unique `student_code`, guardian, course/batch references, fee totals, status, archived flag.
2. `{prefix}advit_staff` — Staff/admin profile links, role assignment, active status, login tracking.
3. `{prefix}advit_inquiries` — Public inquiries, online admissions, portal access requests, lead status, follow-up notes, IP hash.
4. `{prefix}advit_audit_logs` — Append-only SHA-256 hash-chained audit trail (`prev_hash`, `entry_hash`, `actor_id`, `module`, `action`, `object_id`, `diff_json`, `created_at`).

### Planned Full 23-Table Schema (Phases 2–6)
- **Students & Documents:** `wp_advit_students`, `wp_advit_student_documents`
- **Academics:** `wp_advit_courses`, `wp_advit_batches`, `wp_advit_batch_students`, `wp_advit_teachers`, `wp_advit_classes`, `wp_advit_attendance`
- **Finance & Accounting:** `wp_advit_payments`, `wp_advit_payment_transactions`, `wp_advit_expenses`, `wp_advit_expense_categories`, `wp_advit_accounts`, `wp_advit_ledger_entries`
- **LMS & Assessment:** `wp_advit_study_materials`, `wp_advit_assignments`, `wp_advit_submissions`, `wp_advit_mock_tests`, `wp_advit_test_questions`, `wp_advit_test_results`
- **Operations & Security:** `wp_advit_notifications`, `wp_advit_inquiries`, `wp_advit_audit_logs`

---

## 4. Role-Based Access Control (RBAC) & Permission Matrix

| Role | Slug | Default Access |
|---|---|---|
| Super Admin | `advit_super_admin` | Full `view`, `add`, `edit`, `delete`, `approve`, `export` on all modules including `advit_website_view` & `advit_website_edit` |
| Finance Admin | `advit_finance_admin` | Payments, Expenses, Accounting, Financial Reports, Student fee views; blocked from system/permission settings |
| Staff Admin | `advit_staff_admin` | Customizable matrix (`view/add/edit/delete/approve/export` per module); `website` permissions disabled by default |
| Teacher | `advit_teacher` | Assigned batches, attendance, materials, assignments, mock test grading; blocked from office finance |
| Student | `advit_student` | Own portal, attendance, materials, mock tests, own payment summary & receipt downloads |

All admin pages, `admin-post.php` actions, and REST endpoints enforce:
1. `is_user_logged_in()`
2. `advit_user_can( $module, $action )` (or WordPress capability check)
3. `check_admin_referer()` / `wp_verify_nonce()`
4. Prepared SQL (`$wpdb->prepare`) and strict output escaping (`esc_html`, `esc_attr`, `esc_url`, `wp_kses`).

---

## 5. Phased Roadmap

1. **Phase 1 (Implemented):** Architecture, custom theme (`advit-theme`), 16 public pages, responsive UI, 3D WebGL flight hero + SVG fallback, announcement strip, login/registration/portal request, plugin foundation (CPTs, RBAC, audit log, inquiries, 8-tab Website Content Manager).
2. **Phase 2:** Full Super Admin, Finance Admin, Staff dashboards + dark/light mode switcher + backup/export UI.
3. **Phase 3:** Full Student CRUD, CSV bulk import, QR ID cards, Courses & Batches, Teacher management.
4. **Phase 4:** Payment verification workflow, receipts (PDF/print), Nepal gateways (modular), Expenses, Cash/Bank ledgers.
5. **Phase 5:** Student & Teacher portals, daily attendance, Zoom/Meet scheduling, study materials library.
6. **Phase 6:** Mock test engine, assignments, certificates, notifications, Inquiry CRM.
7. **Phase 7:** Full security audit, Lighthouse/performance tuning, PHPUnit/E2E verification, deployment.
