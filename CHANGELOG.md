# Changelog

All notable changes to Item Manager are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html):

- **Patch** (`1.0.1`): bug fixes and small corrections, no new features.
- **Minor** (`1.1.0`): new features that do not break existing use.
- **Major** (`2.0.0`): breaking changes, such as an incompatible API or a
  major redesign.

How to keep this updated:

1. Add every notable change under **Unreleased** as it lands, grouped under
   Added, Changed, Fixed, or Removed.
2. When a version is released, rename Unreleased to the version number with
   the release date, start a fresh Unreleased section, and update the
   `VERSION` file and the version line in `README.md` to match.
3. Deploy. The in-app Updates page (`/updates`) reads this file directly,
   so the new entry appears there and the sidebar version updates with no
   extra code change.

## [Unreleased]

### Added

- Inventory management for customer items received at the shop,
  separate from repair orders. Each item gets an INV code and is
  tracked with a photo, owner, phone, time received, notes,
  storage location and an accessories checklist (charger, case,
  SIM, memory card), plus an optional link to a repair order.
  Items are in shop or returned, with who received and who handed
  back recorded; the list defaults to in shop, oldest first, with
  search and an over-7-days filter. Photos compress in the browser
  before upload (max 1600px, WebP quality 0.82, metadata stripped,
  JPEG fallback) and the form shows original vs compressed size.
  Reception and admin manage items, technicians view only, only
  admin deletes, all enforced server-side through the permission
  toggles. The dashboard gains an inventory card (in shop now,
  received today, over 7 days) and the sidebar shows an in-shop
  count badge. The API gains the same inventory under
  `/api/v1/inventory` (list with status, search and over-7-days
  filters, create with multipart photo upload, show, full and
  partial update, return, reopen, admin-only delete) with the same
  permission toggles and validation as the web, plus additive
  inventory counts on the API dashboard; docs, OpenAPI and Postman
  updated. The web list keeps photo cards through tablet widths and
  only switches to the table on wide screens, so nothing overflows
  sideways at 360, 390, 768 or 1440 pixels. Mobile app screens are a follow-up. Deploy needs
  `php artisan migrate` for the `inventory_items` table and the
  storage link for photos; the API itself needs no new migration.

- Lunch break clock out/in in attendance. One lunch per day, no
  fixed start time, allowed length set by admin (default
  60 minutes) and snapshotted per record. Starting lunch is
  flagged when outside the area, returning must be inside the
  geofence, and coming back later than allowed shows to admin in
  red with the exact minutes late, including who is still on
  lunch past the allowed time. Worked time is now net of lunch,
  with gross, lunch and net in the admin report and CSV export.
  The API gains lunch out/in endpoints, lunch fields and admin
  lunch summary; corrections can fix lunch times with an audit
  trail. Deploy needs `php artisan migrate` for the lunch columns.

### Changed

- The changelog Updates page and sidebar version link are now visible
  to admin users only. Non-admin users get 403 on `/updates`.

### Security

- Removed the outdated application key from `.env.example` and replaced
  staging-oriented example values with local placeholders. The checked example
  file had an empty database password. Added a redacted secret scanner for
  tracked files, a GitHub Actions secret-scan workflow, stricter ignore rules
  for environment and key files, and a credential rotation runbook in
  `docs/SECURITY.md`. Demo seed users and devices now run only in local and
  testing environments. The production application key was already rotated
  after the repository became public; the removed value must not be reused.

## [1.1.0] - 2026-12-21

### Added

- Location based attendance. Employees clock in and out from their
  own account, and clock in only works inside an approved location
  area set by admin. Admin gets an attendance report with filters,
  CSV export, flagged records and corrections with an audit trail.
  Default schedule is Monday to Saturday, 08:30 to 18:30, adjustable
  by admin, with late shown in red and a full attendance event log.
  The attendance web pages are clean on mobile, and attendance is
  also in the `/api/v1` API (own clock in/out, admin report, events,
  locations, schedule and corrections; CSV export stays web-only),
  documented in `docs/API.md`, the OpenAPI spec and the Postman
  collection. See `docs/ATTENDANCE.md`.

- Sidebar footer shows the app version, read from the `VERSION` file so it
  updates automatically on the next version bump.
- Updates page at `/updates`, opened from the version link in the sidebar.
  It renders this changelog inside the app, newest version first, so users
  can see what changed without opening GitHub.

## [1.0.0] - 2026-12-18

Baseline release. The current state of the app on `main` is version 1.0.0;
changes from here on are documented above as they land.

### Included in 1.0.0

- Device repair orders with order numbers, assignment to hardware or
  software technicians, status tracking, search, filtering, sorting, bulk
  actions, CSV export, and printable customer receipts.
- Roles and per-user permissions: admin, hardware technician, software
  technician, and reception, with Manage Users at `/admin/users` and
  username-or-email login.
- Quick orders with task types, amount presets, and payment recording
  (Cash, Telebirr, CBE).
- Dashboard with daily and weekly reports, completed income for the current
  week, and payment totals by method.
- REST API under `/api/v1` (Sanctum token auth) for the Flutter mobile app,
  documented in `docs/API.md` with OpenAPI and Postman files.
- Expired sessions redirect to login instead of showing a 419 page.
