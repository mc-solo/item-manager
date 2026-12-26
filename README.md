# Item Management System

**Current version: v1.1.0** (see [`CHANGELOG.md`](CHANGELOG.md) for what
changed in each version)

Hey Miki and Mesi

This is your personal item management system, built to help you keep track of all your items in one organized place. Here's what we've got so far and what's coming up next!

## What's Working Now

**Dashboard** - A clean overview of your items and key metrics // this will not be part of the first deployment
**Item Management** - Add, view, and manage all your items
**Responsive Design** - Works great on both desktop and mobile
**Modern UI** - Built with a clean, user-friendly interface // elegant and minimal
**Secure Authentication** - Keep your data safe with secure login //email + password
**Roles (admin / technical staff)** - Admin can do everything, including deleting devices and managing users. Staff are the technical staff: they can create, view, edit and complete devices, but cannot delete them, change roles, or open Manage Users. Manage Users is in Settings (admin only) and in the sidebar under Admin, at `/admin/users`. There the admin creates a staff user with a name, username, email and password; staff log in with their username or email plus that password. A role is only the default: the Permissions section on the same page has one toggle per permission, per user, and only a user with Manage permissions can change them. New accounts start as staff; the seeded demo account (`boss@shop.com`, username `boss`) is admin for local and testing environments only.
**Advanced Search and Filtering** - Search by client, order number, model, serial number, IMEI and issue. Filter by status, device type, amount range and date (today, yesterday, this week, last week, this month, last month, or a custom range), and sort by date, amount, client or order number.
**Bulk Actions** - Tick devices in the list, then mark them pending, in progress, completed, cancelled or delivered in one go. Bulk delete is admin only.
**Export** - Export the currently filtered list as CSV from the Devices page.
**Dashboard** - Real numbers only: orders by status, income from completed repairs, today and this week, payments recorded, completed income for the last 7 days, amount by device type, oldest open orders, and recent orders. Admins also see user counts with a link to manage users.
**Inventory** - A custody log for customer items received at the shop, separate from repair orders: photo (compressed in the browser before upload), owner, time received, notes, storage location and accessories, in shop or returned, with a dashboard card and sidebar count. Reception and admin manage it, technicians view only, only admin deletes. Also in the API under `/api/v1/inventory` for the mobile app.
**Print Order** - From an order page or the device list, print a clean receipt for the customer with order number, client, device, issue and amount to pay, plus signature lines.

## API (v1)

The shop also has a REST API for the Flutter mobile app, same backend, same
database, same rules as the web, including inventory and location based attendance
(clock in/out, lunch out/in with late-back tracking, admin report,
events, locations, schedule, corrections;
CSV export stays web-only). Every endpoint lives under `/api/v1`
(Sanctum token auth, log in with username or email plus password).

- Attendance (web and API): [`docs/ATTENDANCE.md`](docs/ATTENDANCE.md)
- Human guide: [`docs/API.md`](docs/API.md)
- Swagger / OpenAPI 3.0: [`docs/API_V1_OPENAPI.yaml`](docs/API_V1_OPENAPI.yaml)
- Postman collection: [`docs/API_V1_POSTMAN.json`](docs/API_V1_POSTMAN.json)
- System overview: [`ARCHITECTURE.md`](ARCHITECTURE.md)
- Security and credential rotation: [`docs/SECURITY.md`](docs/SECURITY.md)

Run the API tests with `php artisan test --filter=ApiTest`.

## What's Coming Next

I'm excited to share some of the exciting features I'm working on:

### Client-Side API
- Faster, smoother user experience
- Expose API for external use
- Better error handling and feedback

### Other Essential Updates
- Customizable views and preferences
- Import functionality
- And much more!

## Getting Started

Local setup uses placeholders from `.env.example`. Never commit a real `.env`
file or production credentials.

```bash
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

The example environment defaults to local SQLite. For local MySQL or MariaDB,
edit only the untracked `.env`: set `DB_CONNECTION=mysql` and replace the
database name, username, and password with local values. Demo seed users and
demo devices are created only in local and testing environments. Before
pushing, run `php scripts/check-secrets.php`. See
[`docs/SECURITY.md`](docs/SECURITY.md) for secret handling and the production
credential rotation runbook.

1. Log in with your credentials
2. Check out your dashboard for an overview //for now just go to the devices module
3. Start adding and managing your items

To make someone an admin, an existing admin changes their role at `/admin/users`. After pulling this change, run `php artisan migrate` to add the `username` column to users (existing users get a username backfilled from their email).

## Need Help?

If you run into any issues or have feature requests, just let me know! I'm here to make this system work perfectly for you. You know my number, just hit me :)

Wondwosen A.
