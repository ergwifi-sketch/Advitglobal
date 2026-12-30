# Release diff: Theme 1.9.73 / Core 1.9.113

This release updates public-content labels and fixes dashboard interactions.

## Theme

- Removed public-facing DEMO labels from About Us team cards.
- Removed DEMO labels from homepage and directory teacher profiles.
- Removed DEMO labels from testimonials, success stories, and achievement cards.
- Replaced demo wording with neutral illustrative wording where sample content remains.
- Removed the Duolingo demo-content note from the public page.

## Plugin

- Removed public-facing DEMO labels from trial-class previews.
- Removed DEMO labels from public team/advisor and event-preview cards.
- Updated imported About Us/Education Consulting sample content to use neutral profile wording.
- Updated public event-preview text to use preview/trial terminology.
- Kept the three learning-management cards in one horizontal row on all widths.
- Fixed the My Profile plus/minus disclosure so it opens and closes reliably.
- Standardized all three learning-management cards: stacked cards, horizontal form fields, consistent label sizing, compact checkbox, and aligned action buttons.
- Replaced the My Profile native details disclosure with a reliable button-controlled panel and explicit hidden-state styling.
- Removed the dashboardShell ReferenceError that stopped profile and photo JavaScript from reaching the profile toggle handlers.
- Removed the dashboardNavigation ReferenceError found during live verification and made dashboard navigation lookup resilient.
- Removed closure-based dashboard navigation lookup entirely and use the current dashboard element directly.

## Versions

- Advit Theme: `1.9.72` -> `1.9.73`
- Advit Core: `1.9.104` -> `1.9.113`

## Release packages

- `advit-theme-1.9.73.zip`
- `advit-core-1.9.113.zip`

Rebuild the release packages with:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\create-release.ps1
```
