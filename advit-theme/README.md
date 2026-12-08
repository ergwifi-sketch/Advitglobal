# Advit Theme (`advit-theme`)

The photo-led homepage hero uses a Pexels image by C.T. Phat: https://www.pexels.com/photo/man-in-headphones-and-eyeglasses-sitting-and-working-on-laptop-19339851/ (`advit-theme`)

Custom WordPress theme for **ADVIT Global Education** (`https://www.advitglobaleducation.com`), built for fast performance, full accessibility, and seamless integration with the **ADVIT Education Management** plugin.

## Installation
1. Copy `advit-theme/` into `wp-content/themes/advit-theme/`.
2. Activate **Advit Theme** under `Appearance → Themes`.
3. Ensure **Advit Core** plugin is activated.
4. Open **Appearance → Advit Setup** and click **Import demo pages and content**. A setup notice also links there after a theme update. The Advit Core importer runs only after you confirm; it does not run automatically. Review the content and replace demo material before launch.

## Key Features
- **3D Flight Hero (`assets/js/hero-globe.js`):** Self-hosted Three.js (`v0.170.0`, MIT License in `assets/vendor/three/`) globe with Kathmandu takeoff, curved flight arcs, animated dashed trails, pulsing destination pins, desktop pointer parallax, and automatic static SVG fallback (`template-parts/hero-globe-fallback.php`) when WebGL is unavailable, `prefers-reduced-motion` is enabled, device is low-power, or 3D is disabled in **ADVIT EMS → Website**.
- The default photo-led hero uses a smaller animated Earth and an across-the-globe flight route; destination badges are hidden by default and can be enabled in **ADVIT EMS → Website → Hero & Destinations**. Add `?advit_hero=classic` to preview the previous illustrated hero.
- Focused Language Program cards place the program details and description side by side on desktop and stack them on mobile.
- **Announcement Strip (`template-parts/announcement-strip.php`):** Scheduled in `Asia/Kathmandu`, supports rotation, message colors and size, scrolling, per-device visibility, pause on hover/focus, and per-version `localStorage` dismissal.
- **IELTS Band Score Estimator:** Live client-side calculator following IELTS half-band rounding rules (clearly labeled as an unofficial practice estimate).
- **Zero External Runtime Dependencies:** No external CDNs or third-party font servers; all brand colours and fonts are injected as CSS custom properties from **ADVIT EMS → Website**.
- Editable course packages, contact details, announcements, hero content, section visibility, and footer branding are managed from WordPress Admin.
- Website links include Open Graph and Twitter preview metadata. Set a default JPEG/PNG thumbnail in **ADVIT EMS → Website → Brand & Design**; a page banner or post featured image is used first when available.
- The Contact Us map and location video use separate icon-led cards; their titles, inter-card gap, and inner padding are editable in **ADVIT EMS → Website → Contact & Social**. Contact video thumbnails can be uploaded or captured from the video preview.
- Homepage section order, card counts and columns, classroom/online cards, and custom image/text/link/video cards are managed in **ADVIT EMS → Website → Homepage Sections**. Custom card videos support a separately uploaded thumbnail or a captured preview frame while retaining the existing layout, visibility, and button controls.
- Custom homepage cards can use a WhatsApp booking button with a prefilled message containing the card title; it uses the configured course/package WhatsApp number, falling back to the first Contact & Social WhatsApp number.
- PTE Wall of Fame profiles and student testimonials are managed and shown separately; verified PTE score results stay in the Wall of Fame section, while ordinary reviews stay in Testimonials.
- Homepage public section titles are editable in their section settings; the admin-list names can be changed independently. Page and post titles/content use the WordPress editor, while translated theme/plugin labels can use **ADVIT EMS → Website → Template Text**.
- Every homepage section heading has separate style, icon, font family, size, height, text/background/border color, border-width, and corner-radius controls. Navy-and-gold banner styling with a graduation-cap symbol is the default; responsive presets adapt to smaller screens.
- The homepage campaign countdown, lower ticker text/colors/font size/animation/device visibility, Wall of Fame card count and up-to-four-column layout, and featured-image thumbnails are managed in **ADVIT EMS → Website**. Blog and PTE resource cards use WordPress featured images and compact responsive layouts; teacher portraits are displayed above their profile details.
- Student activation emails use WordPress `wp_mail`; verified activation links return to an in-progress event booking when applicable or open the student's status dashboard. Enrollment records remain unavailable until staff approval.
- Visitors can request published, non-demo PTE, IELTS, and Duolingo mock-test dates without an account. The selected date shows the test category, fee, and remaining seats before the visitor submits their contact details; Reception reviews each request before confirming availability.
- IELTS and Duolingo official-date assistance forms collect requests for staff follow-up. They do not reserve official exam slots, which require provider availability and confirmation.
- Sign-in fields use higher-contrast styling across the portal, and on mobile the focused username/password field is scrolled into the visible area as the on-screen keyboard opens.
- The public footer displays one WhatsApp entry point; visitors can choose a contact when multiple numbers are configured. The Contact Us page presents icon-led contact cards.
- On mobile, dropdown parent links and their chevrons toggle submenus; a mobile-only overview item keeps each parent page reachable.

## Theme tests

```powershell
php advit-theme\tests\test-template-tags.php
```
