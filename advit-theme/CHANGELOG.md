# Changelog — ADVIT Global Education Theme

## [1.9.82]
### Fixed
- Route the Student Login form through `advit_portal_login` (`portal=student`) so student accounts open the Student Dashboard directly without hitting the generic `wp-login.php` redirect.
- Update the login label to accept Email, Username, or Student ID, and display clear alerts for closed, suspended, pending, or invalid logins.

## [1.9.81]
### Changed
- Student sign-in icon now sits beside the access eyebrow and title, matching the role-card layout.

## [1.9.80]
### Changed
- Student sign-in card uses a clear education/book icon and blue-gold access styling.

## [1.9.79]
### Changed
- Dashboard portal brand highlight colors are aligned with the ADVIT blue/gold logo palette.

## [1.9.78]
### Changed
- Portal material viewer styling matches the updated secure student learning presentation.

## [1.9.77]
### Changed
- Leave calendar integration reflects the updated ADVIT portal behavior.

## [1.9.76]
### Changed
- Learning section integration uses the updated ADVIT portal cards.

## [1.9.75]
### Changed
- Student sign-in card now uses a dedicated student icon, access eyebrow, title, and description like the role-specific portal cards.

## [1.9.74]
### Changed
- Student login banner now consistently displays "Student Portal Login" without staff wording.
- Student registration email delivery is deferred until after the response to improve perceived speed.

## [1.9.71]
### Added
- Identify the account role and correct portal on the portal directory, link directly to sign-in, and highlight the matching portal card.

## [1.9.70]
### Added
- Show a portal sign-in notice on the portal selection page after a user is redirected from the standard WordPress login.

## [1.9.69]
### Changed
- Rebuild the theme package with the revised ADVIT website and plugin integration.

## [1.9.68]
### Fixed
- Route PTE shares to the matching package card and dismiss copy/share confirmations automatically.
- Open package share options for copying or sharing through social platforms, and close the options after an action.

## [1.9.66]
### Fixed
- Include each shared course package's featured image in its social preview metadata.
- Use the selected course package's title and excerpt in its social preview.

## [1.9.65]
### Added
- Add a share icon to course-package cards with a native share dialog and copy-link fallback.
- Let admins show or hide sharing per package; existing packages show sharing by default.

## [1.9.64]
### Changed
- Remove the empty PTE hero globe frame and its border, size the hero to its text content, and keep an enabled class countdown in a compact inline card.

## [1.9.63]
### Fixed
- Remove the inherited 580px minimum height from the PTE hero visual stage so it stays compact on desktop and mobile.

## [1.9.62]
### Added
- Add weekly recurring PTE and IELTS class countdowns that advance to the next same-weekday session after the current start time passes.

## [1.9.61]
### Changed
- Reduce the PTE course-page hero height and globe frame so they match the compact size of the other course pages without wasting vertical space.

## [1.9.60]
### Changed
- Remove redundant PTE page hero buttons and keep the PTE title on one line with a full-width description on desktop.

## [1.9.59]
### Changed
- Keep course package cards equal-height and move feature lists behind a View more details control across PTE and course catalog pages.

## [1.9.58]
### Added
- Show configured Facebook, Instagram, YouTube, and TikTok profiles as labeled social links on the Contact Us page.

## [1.9.57]
### Fixed
- Send revalidation headers for public pages and version theme CSS, JavaScript, and globe assets using file modification times so saved updates appear immediately.

## [1.9.56]
### Added
- Render video posters for PTE promotions and custom homepage cards, with upload/frame-captured thumbnails across Website Manager video areas.
### Fixed
- Fall back to the original selected image when a WordPress generated image size is unavailable.

## [1.9.55]
### Changed
- Present the Contact Us map and location video as titled, icon-led cards with adjustable spacing.

## [1.9.54]
### Added
- Add social-share preview metadata with page/post imagery and a configurable sitewide fallback image.

## [1.9.53]
### Added
- Add a responsive Contact Us location video beside the map, with an admin-selected thumbnail, sound, and share/copy controls.

## [1.9.52]
### Changed
- Let custom homepage-card images fill the available card width at their original aspect ratio.

## [1.9.51]
### Changed
- Open Wall of Fame scorecard images in an accessible full-size dialog and give the proof image more space than the score panel.

## [1.9.50]
### Added
- Standardize custom homepage-card image heights and spacing, with configurable card sizing and display controls.

## [1.9.49]
### Added
- Add WhatsApp booking links to custom homepage cards and keep verified PTE Wall of Fame profiles separate from the testimonials carousel.

## [1.9.48]
### Fixed
- Prevented homepage section-anchor links from incorrectly highlighting the Programs and Tools dropdowns.

## [1.9.47]
### Changed
- Made the PTE packages area follow the homepage section order and visibility settings.

## [1.9.46]
### Added
- Added a configurable promotional call-to-action for the PTE banner with WhatsApp contact support.

## [1.9.45]
### Changed
- Made the homepage statistics strip full-bleed and matched it to the ADVIT navy-and-gold brand palette.

## [1.9.44]
### Added
- Added homepage statistics, improved course/package price and duration presentation, and a distinct WhatsApp destination for package enquiries.
- Added refined course headings, feature cards, and desktop page-banner intro styling.
### Fixed
- Linked the PTE packages button to its package section and hide course prices when no fee is set.

## [1.9.43]
### Added
- Added a responsive About Us achievement gallery with customizable grid/slider layouts, image/video cards, and demo-content labels.

## [1.9.42]
### Added
- Apply admin-configurable header and responsive navigation styling from Website → Brand & Design.

## [1.9.41]
### Fixed
- Scroll-to-top control no longer becomes aria-hidden while focused; native hidden state keeps it out of keyboard navigation until needed.
### Security
- Added safe defaults for WordPress response security headers and suppresses PHP's X-Powered-By header where the web server permits.
- Google sign-in now verifies RS256 ID-token signatures with cached Google signing keys instead of calling the tokeninfo debugging endpoint.

## [1.9.40]
### Fixed
- Mobile Wall of Fame carousel cards now use the full viewport width without excessive blank height or clipped slides.
- Wall of Fame results can automatically rotate on a configurable interval, with rotation paused while visitors interact or when reduced motion is preferred.

## [1.9.39]
### Fixed
- Homepage hero copy no longer gets clipped when its content is taller than the hero artwork.
- Homepage countdown uses the next configured PTE/IELTS class schedule and highlights timer numbers in red.

## [1.9.38]
### Added
- Admin-managed PTE image/video promotion carousel, responsive visibility settings, and configurable PTE resource/package cards.
- Wall of Fame scorecard images, homepage carousel controls, and configurable paginated results page.
- Homepage blog-card image, excerpt, count, column, and sizing controls.
### Changed
- Homepage sections follow the order selected in Website customization; responsive text wrapping reduces clipping and the final call-to-action heading stays on one line.
- Demo teacher notices no longer repeat the existing demo disclosure.

## [1.9.37]
### Fixed
- Homepage advertisement images fall back to their original attachment URL when a large image size is unavailable.

## [1.9.36]
### Changed
- The portal navigation tile now identifies the shared Teacher & Staff Portal and explains its workspace access.
- The public test calendar labels event types on dates and highlights the selected date and its schedule.

## [1.9.35]
### Changed
- The Contact Us email now follows the centrally configured admin notification email.

## [1.9.34]
### Changed
- Keep the scroll-to-top button hidden until the visitor scrolls down the page.

## [1.9.33]
### Changed
- Added a direct password-reset link to the already-registered account notice.
- Notify staff by email when an existing student submits a portal access request.

## [1.9.32]
### Added
- A floating, admin-configurable scroll-to-top button beside the WhatsApp action.

## [1.9.31]
### Changed
- The floating WhatsApp button reveals its label when clicked, hovered, or focused.

## [1.9.30]
### Changed
- Added responsive calendar styling for booking availability and timezone controls.

## [1.9.29]
### Fixed
- Kept a single Sign out action in the dashboard sidebar; the site header no longer duplicates it on dashboards.

## [1.9.28]
### Fixed
- Removed the duplicate Dashboard button from the primary header on signed-in role dashboard pages.

## [1.9.26]
### Changed
- Homepage exam booking cards now offer IELTS and Duolingo official-date assistance plus a shared PTE/IELTS/Duolingo practice calendar.
- The mock-test page explains that official exam reservations require provider confirmation.

## [1.9.25]
### Added
- One floating WhatsApp contact selector, icon-led Contact Us cards, and consistent dimensional styling for page and section headings.
- Account-return links for calendar booking and mobile login-field scrolling that keeps focused credentials visible above the on-screen keyboard.
### Fixed
- Sign-in fields on the role dashboard now use full-width, high-contrast styling instead of the browser-default inline layout.

## [1.9.24]
### Added
- Responsive ADVIT portal cards and customizable page banners with optional video backgrounds.
- Portal tagline can be hidden or independently styled for size, font, and color.
- Editable, hideable MD message and portrait layouts for desktop and mobile.
- Study-abroad calculator, destination checklists, and course finder links under Tools.

## [1.9.23]
### Changed
- The primary menu shows ADVIT Portals for signed-out visitors and routes signed-in users to their role-specific dashboard.

## [1.9.22]
### Fixed
- Selecting any mobile navigation link now closes the drawer; submenu arrows remain available to expand nested links.
- About Us parent links navigate to the About page instead of only toggling its dropdown.

## [1.9.21]
### Changed
- On mobile, the homepage hero image and globe appear before the headline and description.

## [1.9.20]
### Changed
- Mobile navigation opens as a left-side drawer with a dimmed backdrop, close button, outside-click, and Escape support.

## [1.9.19]
### Fixed
- The realistic hero globe defaults to the upper-right on mobile and supports an administrator-selected corner.

## [1.9.18]
### Fixed
- Homepage teacher cards and the teacher directory use a single full-width card on mobile.

## [1.9.17]
### Fixed
- Mobile teacher cards now remain in a single-column responsive layout.
- Mobile navigation has a visible close icon and supports close-on-link, outside-click, and Escape behavior.
- Learning Resources and Blog now open separate destinations.

## [1.9.16]
### Changed
- Native WordPress sign-in and password-reset screens use the configured ADVIT logo, with the theme logo as fallback.

## [1.9.15]
### Changed
- Homepage section icons now match teacher, class, and material titles automatically, with manual icon choices still available.
- Homepage headings default to soft 3D text, which administrators can turn off per heading; the signed-out header action remains “Log in.”

## [1.9.14]
### Changed
- The public header account button now says “Log in” for signed-out visitors and opens the default sign-in tab; account creation remains available on the student login page.

## [1.9.13]
### Added
- Per-homepage-section heading designs with responsive presets, safe font/color/border controls, and a navy-and-gold graduation-cap default.

### Fixed
- Homepage section titles now use their individual saved heading design, including the PTE packages title and final calls to action.

## [1.9.12]
### Fixed
- Contact page map accepts supported Google Maps share/location URLs and falls back to the configured office address when no map link is set.

## [1.9.11]
### Changed
- About Us is available from its dropdown, and Education Consulting has a separate responsive page with admin-editable country advisor and service cards.

## [1.9.9]
### Changed
- Student registration stores phone details before account notifications are sent to the ADVIT admin email.

## [1.9.8]
### Changed
- Email activation links now sign students in and open a limited student dashboard until ADVIT approves their registration.
- Mobile dropdown navigation toggles open and closed from its parent link or visible chevron, while retaining a mobile link to the parent page.
- PTE and IELTS countdown cards support independent color and corner-radius customization from Website Manager.

## [1.9.7]
### Changed
- Public interior pages now share a premium editorial banner with clear page hierarchy, decorative detail, and a Home breadcrumb while retaining their configured content.

## [1.9.6]
### Added
- Bright gold upcoming-class countdown cards on PTE and IELTS pages, reusing the existing countdown behavior and adapting to mobile layouts.

## [1.9.5]
### Changed
- Refined the public website with warm paper surfaces, tactile cards and buttons, premium navigation, page banners, and a leather-inspired footer while preserving existing content and brand settings.

## [1.9.4]
### Changed
- Homepage configurable sections now render as responsive grids; teacher, Wall of Fame, resource, classroom/online, and blog cards use the intended column layouts.
- Added five selectable homepage card treatments: standard, compact, featured, bordered, and gradient.
- Added premium responsive teacher directory cards and About Us team profiles with clearly marked demo content.
- Homepage section titles use the ADVIT navy-and-gold treatment, and PTE resource cards use inset landscape thumbnails.

## [1.9.3]
### Changed
- The header account action reads “Dashboard” on student/staff dashboard pages; signed-in visitors can still sign out from the dashboard itself.

## [1.9.2]
### Changed
- Homepage resource and blog thumbnails use compact featured images; teacher cards are vertical and Wall of Fame columns support up to four.
- Announcement-strip controls support device visibility, scrolling, and text styling; countdown values render without a zero-value flash.
### Fixed
- Header account action now shows Sign out for signed-in visitors and Sign up when logged out.

## [1.9.1]
### Added
- Persistent **Appearance → Advit Setup** page with demo import, page, menu, and Website Manager shortcuts.
- The theme activation notice now links to the setup page instead of being the only importer entry point.

## [1.9.0]
### Added
- A one-click demo content importer notice after theme installation or update when the setup has not yet been imported.
- The notice reuses Advit Core's secured importer and never imports content automatically.

## [1.8.9]
### Changed
- Added the branded theme preview screenshot and replaced the bundled logo with the transparent ADVIT logo.

## [1.8.8]
### Added
- Dedicated classroom and online batch pages with interactive calendars that highlight admin-scheduled class dates.
### Fixed
- Homepage batch buttons now open their matching schedules, and student sign-in can return to the requested schedule page.

## [1.8.7]
### Added
- A compact homepage FAQ accordion with admin-managed questions and answers.
- Footer social profile icons for configured Facebook, Instagram, YouTube, TikTok, and WhatsApp links.
### Changed
- Removed the logo image from the footer while retaining the site identity and contact details.
- Suppressed the discontinued Spoken English link from legacy saved footer menus.
- Expanded text-only program cards across the full card width instead of reserving an empty image column.

## [1.8.6]
### Added
- Editable homepage campaign ticker, compact PTE package cards, booking request cards, teacher profiles, and a consent-aware Wall of Fame with clearly labeled demo samples.
- Admin-selected hero photo support while retaining the animated globe, plus branded icons for course submenu items.
### Fixed
- Internal page links now resolve through WordPress permalinks, including sites using Plain permalink settings.

## [1.8.5]
### Changed
- The realistic hero globe is smaller and raised, with a larger plane following a visible route across the center of the Earth.
- Program cards use a responsive two-column content layout on desktop and stack on mobile.
- Hero destination chips are hidden by default and can be enabled in the Website Manager.
- Header labels now use “Courses” and “Blog”, with About Us immediately before Contact Us.

## [1.8.4]
### Changed
- Replaced the realistic hero's basic globe overlay with a dimensional Earth treatment, glowing city lights, animated flight routes, and a detailed moving airplane.

## [1.8.3]
### Changed
- The ADVIT Portals navigation link now uses the same accent-colored button treatment as Sign up.

## [1.8.2]
### Added
- Photo-led homepage hero with subtle animated globe/routes and pointer parallax; `?advit_hero=classic` previews the original illustrated hero.
- Package inquiry links open in a new tab so visitors can return to the course page.

## [1.8.1]
### Added
- Package inquiry buttons now open WhatsApp with the package name and can be customized per package in WordPress.
- Package button label, URL, and color are editable in the course package settings.
### Fixed
- The floating WhatsApp action is icon-only, sits higher above the footer, and no longer overlaps footer text.

## [1.8.0]
### Added
- A separate ADVIT Portals menu link opens the portal directory, while one account button shows Sign up or Log in according to the active session.
- The full Home/About/Courses/Programs/Teachers/Tools/Blog/Contact navigation, with compact responsive spacing and single dropdown arrows.
- Premium bordered sign-in and account-creation panels.

## [1.5.0]
### Added
- Dedicated Australia and Canada permanent-residency guidance pages and standalone IELTS score-estimator and IELTS-to-PTE calculator pages.
- Homepage blog cards, ADVIT message and global-program links; configurable promotional image and responsive hero-card placement.
- More compact responsive footer spacing.

## [1.4.0]
### Changed
- Replaced unsupported success claims in the default homepage hero and uses the requested global-journey headline.
- Added premium portal and learning-dashboard styling, course imagery, contact repeaters, and accessible password visibility controls.
- Updated demo refresh behavior to remove stale sample testimonial copy without overwriting custom settings.

## [1.2.1] - 2026-11-30
### Changed
- Updated the homepage hero for ADVIT's PTE-focused classes, with the requested Nepal's Best PTE Classes headline and IELTS/Duolingo preparation messaging.
- Matched hero, calls-to-action, and course/portal cards to the navy-and-gold brand palette; enlarged the header logo and added PTE skills and responsive package styling.

## [1.2.0] - 2026-11-30
### Added
- ADVIT logo and responsive portal/dashboard presentation support.
- Versioned theme assets and refreshed contact defaults for Sahkhamul, Kathmandu.

## [1.0.0] - 2026-11-30
### Added
- Complete custom WordPress theme (`advit-theme`) with mobile-first responsive CSS design system (`assets/css/main.css`).
- Self-hosted Three.js `0.170.0` ES module (`assets/vendor/three/`) and deferred 3D flight globe (`assets/js/hero-globe.js`) with Kathmandu takeoff, curved arcs, dashed trail, pulsing pins, DPR cap at 2, viewport/tab visibility pause, and static SVG fallback (`template-parts/hero-globe-fallback.php`).
- Server-rendered rotating Announcement Strip (`template-parts/announcement-strip.php`) with `localStorage` per-version dismissal.
- Dynamic ordered Homepage sections (`front-page.php`) including IELTS Band Estimator, Course Cards, Classroom/Online Modes, Testimonials (`advit_testimonial`), FAQ Accordion, and Final CTA.
- All 16 public page templates (`templates/*`), reusable inquiry/admission/portal forms (`template-parts/form.php`, `inc/forms.php`), and Student Login / Registration page.
- Legacy Customizer compatibility notice (`inc/customizer.php`) pointing to canonical **ADVIT EMS → Website**.
