# Item Manager API

REST API for the Item Manager shop app (device repairs, order numbers `TPB-xxxxx`).
It is the backend for the Flutter mobile front end. The web app (Laravel 12 +
Livewire) and the API share the same code, the same database and the same
rules: nothing is duplicated, the API reuses `DevicePolicy`,
`StoreDeviceRequest` / `UpdateDeviceRequest` and the `Device` query scopes.

- Base URL (production): `https://item-manager.thephoneboss.net`
- Current version: **v1** — every endpoint lives under `/api/v1`
- Full machine-readable spec: [`API_V1_OPENAPI.yaml`](API_V1_OPENAPI.yaml) (OpenAPI 3.0, Swagger)
- Postman collection: [`API_V1_POSTMAN.json`](API_V1_POSTMAN.json)

## Versioning

- The version is part of the path: `/api/v1/...`.
- There are **no unversioned `/api/*` routes**. Clients must use `/api/v1`.
- Breaking changes go to a new version (`/api/v2`). `v1` stays stable and
  keeps its behaviour; only backwards-compatible additions (new optional
  fields, new endpoints) are made to `v1`.
- Controllers live under `App\Http\Controllers\Api\V1` and resources under
  `App\Http\Resources\Api\V1`, so a future `V2` can sit next to `V1`.

## Authentication

Sanctum bearer tokens. No session, no cookies.

1. Log in with a username or email plus password. The `login` field is a
   username or an email, picked by whether it contains `@`, exactly like the
   web login. 5 failed attempts per login + IP are allowed, then the login
   is throttled (429).
2. Send the token on every other request:

   ```
   Authorization: Bearer <token>
   ```

3. Log out to revoke the current token (`POST /api/v1/logout`).

Tokens do not expire by default (Sanctum default). A token is created per
login and named `flutter-app`.

## Endpoints

| Method | Path | Auth | Description |
| --- | --- | --- | --- |
| POST | `/api/v1/login` | No | Log in, get a token and the user |
| POST | `/api/v1/logout` | Yes | Revoke the current token |
| GET | `/api/v1/user` | Yes | The signed-in user, with effective permissions |
| GET | `/api/v1/users` | Yes | List users with their permissions (`manage_users` only) |
| PUT | `/api/v1/users/{user}/role` | Yes | Change a user's role, resets their toggles (`manage_users` only) |
| PUT | `/api/v1/users/{user}/permissions` | Yes | Set a user's permission toggles (`manage_permissions` only) |
| PUT | `/api/v1/users/{user}/permissions/reset` | Yes | Reset a user's toggles to role defaults (`manage_permissions` only) |
| GET | `/api/v1/dashboard` | Yes | Counts and amounts for the signed-in user |
| GET | `/api/v1/technicians` | Yes | Technicians for the assign picker |
| GET | `/api/v1/devices` | Yes | List orders, paginated, with search and filters |
| POST | `/api/v1/devices` | Yes | Create an order |
| GET | `/api/v1/devices/{device}` | Yes | One order with progress logs and transactions |
| PUT | `/api/v1/devices/{device}` | Yes | Full update of an order |
| PATCH | `/api/v1/devices/{device}/status` | Yes | Change only the repair status |
| POST | `/api/v1/devices/{device}/assign` | Yes | Assign an order to a technician |
| POST | `/api/v1/devices/{device}/complete` | Yes | Mark an order completed |
| DELETE | `/api/v1/devices/{device}` | Yes | Delete an order (`delete_orders` only) |
| GET | `/api/v1/quick-orders` | Yes | List quick orders, newest first (`view_quick_orders` only) |
| POST | `/api/v1/quick-orders` | Yes | Register a quick order (`create_quick_orders` only) |
| DELETE | `/api/v1/quick-orders/{quickOrder}` | Yes | Delete a quick order (`delete_quick_orders` only, admin by default) |

### Login

```
POST /api/v1/login
Content-Type: application/json

{"login": "miki", "password": "secret"}
```

Response `200`:

```json
{
  "user": {"id": 1, "name": "Miki", "username": "miki", "email": "miki@example.com", "role": "admin", "permissions": {"view_orders": true, "view_all_orders": true, "create_orders": true, "edit_orders": true, "assign_orders": true, "complete_orders": true, "delete_orders": true, "export_orders": true, "bulk_update_orders": true, "bulk_delete_orders": true, "view_quick_orders": true, "create_quick_orders": true, "delete_quick_orders": true, "manage_users": true, "manage_permissions": true}, "has_custom_permissions": false},
  "token": "1|AbCdEfGh..."
}
```

Wrong password: `401 {"message": "These credentials do not match our records."}`.
Too many attempts: `429 {"message": "Too many login attempts...", "retry_after": 60}`.

### List orders

```
GET /api/v1/devices?search=iphone&status=pending&device_type=mobile&per_page=20
Authorization: Bearer <token>
```

Response `200` (Laravel pagination):

```json
{
  "data": [
    {
      "id": 12,
      "order_number": "TPB-48392",
      "client_name": "Miki",
      "client_number": "0912345678",
      "device_type": "mobile",
      "device_model": "iPhone 13",
      "serial_number": "SN-12345678",
      "imei": "356789012345678",
      "issue_description": "Screen cracked",
      "repair_status": "pending",
      "amount": 1000,
      "assigned_to": 3,
      "assigned_technician": {"id": 3, "name": "Abebe", "username": "abebe", "role": "hardware_technician"},
      "created_at": "2026-11-27 05:10:00",
      "updated_at": "2026-11-27 05:10:00"
    }
  ],
  "links": {"first": "...", "last": "...", "prev": null, "next": "..."},
  "meta": {"current_page": 1, "per_page": 20, "total": 1}
}
```

`progress_logs` and `transactions` appear on the single-order response
(`GET /api/v1/devices/{device}`), not in the list.

### Create an order

```
POST /api/v1/devices
Authorization: Bearer <token>
Content-Type: application/json

{
  "client_name": "Miki",
  "client_number": "0912345678",
  "amount": 1000,
  "device_type": "mobile",
  "device_model": "iPhone 13",
  "serial_number": "SN-12345678",
  "imei": "356789012345678",
  "issue_description": "Screen cracked",
  "repair_status": "pending",
  "assigned_to": 3,
  "assign_role": "hardware_technician"
}
```

Response `201` with the created order (same shape as above). The
`order_number` (`TPB-xxxxx`) is generated by the server, 5 random digits,
unique. `assign_role` is a form-only field and is not stored.
`assigned_to` must be a technician; if `assign_role` is given it must
match that technician's role. If technicians of the chosen type exist, one
must be chosen; if none exist yet, the order may be created unassigned.

### Update an order

```
PUT /api/v1/devices/12
Authorization: Bearer <token>
Content-Type: application/json

{"client_name": "Miki", "client_number": "0912345678", "amount": 1200, "device_type": "mobile", "device_model": "iPhone 13", "repair_status": "in_progress"}
```

Full update, same validation as create (all required fields must be sent).
Response `200` with the updated order.

### Change only the status

```
PATCH /api/v1/devices/12/status
Authorization: Bearer <token>
Content-Type: application/json

{"repair_status": "in_progress"}
```

Response `200` with the updated order. This is the call a technician uses
to move their own assigned order along without sending a full payload.

### Assign an order

```
POST /api/v1/devices/12/assign
Authorization: Bearer <token>
Content-Type: application/json

{"assigned_to": 3, "assign_role": "hardware_technician"}
```

Response `200` with the updated order. Only admin or reception can assign.

### Complete an order

```
POST /api/v1/devices/12/complete
Authorization: Bearer <token>
```

Response `200`:

```json
{"message": "Device marked as completed successfully.", "data": { "...order..." }}
```

Only the `repair_status` changes to `completed`, exactly like the web
"mark as completed" action. No transaction is created here.

### Delete an order

```
DELETE /api/v1/devices/12
Authorization: Bearer <token>
```

Response `200 {"message": "Device deleted successfully."}`. Admin only.

### Quick orders

```
GET /api/v1/quick-orders
Authorization: <redacted>
```

Response `200`, newest first, paginated like the devices list. Each item:

```json
{
  "id": 3,
  "description": "USB cable work",
  "task_type": "USB",
  "payment_method": "Telebirr",
  "amount": 200,
  "recorded_by": "Mesi",
  "recorded_by_id": 4,
  "completed_by": "Miki",
  "completed_by_id": 2,
  "created_at": "2026-12-01T08:15:00.000000Z"
}
```

```
POST /api/v1/quick-orders
Authorization: <redacted>
Content-Type: application/json

{"description": "USB cable work", "task_type": "USB", "payment_method": "Telebirr", "completed_by_id": 2, "amount": 200}
```

Response `201` with the created quick order. `task_type` is one of `USB`, `Flashing`, `Software install`, `Other`. `payment_method` is one of `Cash`, `Telebirr`, `CBE`. `completed_by_id` is the user who did the job, pick `Me` in the web form to use your own id.

```
DELETE /api/v1/quick-orders/3
Authorization: <redacted>
```

Response `200 {"message": "Quick order deleted."}`. Admin only by default, see the permission toggles.

### Dashboard

```
GET /api/v1/dashboard
Authorization: Bearer <token>
```

Response `200`:

```json
{
  "totalDevices": 42,
  "statusCounts": {"pending": 10, "in_progress": 5, "completed": 20, "delivered": 5, "cancelled": 2},
  "pendingCount": 10,
  "inProgressCount": 5,
  "completedCount": 20,
  "deliveredCount": 5,
  "cancelledCount": 2,
  "totalCompletedAmount": 15000,
  "quickOrdersTotal": 2400,
  "quickOrdersCount": 12,
  "quickOrdersTodayTotal": 600,
  "quickOrdersThisMonthTotal": 2400,
  "quickOrdersToday": [{"id": 3, "description": "USB cable work", "task_type": "USB", "payment_method": "Telebirr", "amount": 200, "recorded_by": "Mesi", "completed_by": "Miki", "created_at": "2026-12-01T08:15:00.000000Z"}],
  "totalAmount": 42000,
  "todayReceived": 3,
  "todayCompleted": 1,
  "todayCompletedAmount": 1000,
  "receivedThisWeek": 8,
  "completedThisMonthAmount": 12000,
  "transactionCount": 20,
  "transactionTotal": 15000,
  "depositTotal": 5000,
  "cashTotal": 10000,
  "weekDays": [{"label": "Fri", "amount": 1000}],
  "weekMax": 3000,
  "amountByType": [{"device_type": "mobile", "total": 30, "amount": 25000}],
  "recentDevices": [],
  "needsAttention": [],
  "totalUsers": 6,
  "adminCount": 1,
  "hardwareTechnicianCount": 2,
  "softwareTechnicianCount": 1,
  "receptionCount": 1
}
```

Every number comes from the devices, transactions and quick_orders tables,
nothing is hardcoded. Quick orders count towards the shop totals too, and a
quick order counts as completed work on the day it was done. A technician
only sees their own assigned orders and their own quick orders in these
numbers. The user counts (`totalUsers`, `adminCount`, ...) are admin only.

### Technicians

```
GET /api/v1/technicians
Authorization: Bearer <token>
```

Response `200`:

```json
{"data": [{"id": 3, "name": "Abebe", "username": "abebe", "role": "hardware_technician"}]}
```

## Roles

What each role can do through the API. The checks are enforced on the
server, in `DevicePolicy` and in the controllers, not only hidden in the
app. The list itself is also scoped: a technician only ever sees orders
assigned to them.

A role is only the default. An admin can grant or take away one
permission at a time for one user, with the toggles in Manage Users
(`/admin/users`, Permissions section, `manage_permissions` only).
The toggles are stored as per-user overrides on `users.permissions`
(`null` means role defaults) and are enforced the same way on web
and on API v1: a user without a permission gets a 403 when they call
the route directly, not just a hidden button. Changing a role resets
that user's toggles to the new role defaults. The permissions are
`view_orders`, `view_all_orders`, `create_orders`, `edit_orders`,
`assign_orders`, `complete_orders`, `delete_orders`,
`export_orders`, `bulk_update_orders`, `bulk_delete_orders`,
`manage_users`, `manage_permissions`.

| Action | Admin | Hardware technician | Software technician | Reception |
| --- | --- | --- | --- | --- |
| Log in, view own user | Yes | Yes | Yes | Yes |
| List / view orders | All | Only assigned to them | Only assigned to them | All |
| Create an order | Yes | Yes | Yes | Yes |
| Update an order (full) | Yes | Only assigned to them | Only assigned to them | No (403) |
| Change status only | Yes | Only assigned to them | Only assigned to them | No (403) |
| Complete an order | Yes | Only assigned to them | Only assigned to them | No (403) |
| Assign an order | Yes | No (403) | No (403) | Yes |
| Delete an order | Yes | No (403) | No (403) | No (403) |
| Dashboard | All orders | Own assigned orders | Own assigned orders | All orders |
| Dashboard user counts | Yes | No | No | No |
| Manage users | Yes | No (403) | No (403) | No (403) |

Notes:

- Any user with the `create_orders` permission can create an order,
  exactly like the web. By default every role holds it.
- Reception can add an order and assign it, and can view orders read-only,
  but cannot edit, complete, delete, bulk change or export, unless an
  admin grants that one permission with a toggle.
- Every user object the API returns (login, `/user`, `/users`) carries
  `permissions`, the effective map after overrides, and
  `has_custom_permissions`, true when the user has stored overrides.
  The Flutter app gates its buttons from that map, not from the role,
  and falls back to the role defaults when the map is missing.
- User management is available in the API and on the web, with the same
  guards in both: `PUT /api/v1/users/{user}/permissions` takes the full
  effective permissions map, `PUT .../permissions/reset` clears the
  overrides back to the role defaults, and `PUT /api/v1/users/{user}/role`
  changes the role and also resets the toggles. Removing your own
  `manage_users` / `manage_permissions`, or removing the last holder of
  either, returns `422`, exactly like the web forms. Creating users,
  resetting passwords and deleting users are still web-only, at
  `/admin/users`.

## Errors

All errors are JSON.

| Status | Meaning | Example |
| --- | --- | --- |
| 401 | No token, bad token, or wrong password | `{"message": "Unauthenticated."}` |
| 403 | Signed in, but the role or assignment does not allow it | `{"message": "This action is unauthorized."}` |
| 404 | Order or user not found | `{"message": "No query results for model [App\\Models\\Device] 99"}` |
| 422 | Validation failed, field errors are listed | See below |
| 429 | Too many login attempts | `{"message": "Too many login attempts...", "retry_after": 60}` |

Validation error shape (Laravel standard):

```json
{
  "message": "The phone number must be a valid Ethiopian mobile number starting with 09 or 07 and 10 digits long.",
  "errors": {
    "client_number": ["The phone number must be a valid Ethiopian mobile number starting with 09 or 07 and 10 digits long."]
  }
}
```

### Field rules (create / full update)

| Field | Rule |
| --- | --- |
| `client_name` | Required, string, max 255 |
| `client_number` | Required, Ethiopian mobile: starts `09` or `07`, exactly 10 digits |
| `amount` | Required, number, min 0, max 999999.99 |
| `device_type` | Required, one of `mobile`, `laptop`, `tablet`, `pc`, `mac`, `other` |
| `device_model` | Required, string, max 255 |
| `serial_number` | Optional, string, max 100 |
| `imei` | Optional, string, max 100 |
| `issue_description` | Optional, string, max 500 |
| `repair_status` | Required, one of `pending`, `in_progress`, `completed`, `cancelled`, `delivered` |
| `assign_role` | Optional, one of `hardware_technician`, `software_technician` (form-only, not stored) |
| `assigned_to` | Optional, must be an existing user who is a technician |

## Pagination and filters

`GET /api/v1/devices` accepts:

| Parameter | Description |
| --- | --- |
| `search` | Text search across client name, client number, order number, device model, serial number, IMEI and issue |
| `status` | One of `pending`, `in_progress`, `completed`, `cancelled`, `delivered` |
| `device_type` | One of `mobile`, `laptop`, `tablet`, `pc`, `mac`, `other` |
| `date_range` | One of `today`, `yesterday`, `this_week`, `last_week`, `this_month`, `last_month`, `custom` |
| `date_from`, `date_to` | `Y-m-d` dates, required when `date_range=custom` (inclusive) |
| `amount_min`, `amount_max` | Numbers, min 0 |
| `sort_by` | One of `created_at`, `amount`, `client_name`, `order_number` (default `created_at`) |
| `sort_dir` | `asc` or `desc` (default `desc`) |
| `per_page` | Default 20, min 1, max 100 |

`last_week` is the previous Monday to Sunday and `last_month` is the
previous calendar month. Results are ordered by the sort field, then by id
descending.

## Curl examples

```bash
# Log in and save the token
TOKEN=$(curl -s -X POST https://item-manager.thephoneboss.net/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{"login": "miki", "password": "secret"}' | python3 -c "import sys, json; print(json.load(sys.stdin)['token'])")

# List pending mobile orders
curl "https://item-manager.thephoneboss.net/api/v1/devices?status=pending&device_type=mobile" \
  -H "Authorization: Bearer $TOKEN"

# Create an order
curl -X POST https://item-manager.thephoneboss.net/api/v1/devices \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"client_name": "Miki", "client_number": "0912345678", "amount": 1000, "device_type": "mobile", "device_model": "iPhone 13", "repair_status": "pending"}'

# Assign it, then complete it
curl -X POST https://item-manager.thephoneboss.net/api/v1/devices/12/assign \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"assigned_to": 3, "assign_role": "hardware_technician"}'
curl -X POST https://item-manager.thephoneboss.net/api/v1/devices/12/complete \
  -H "Authorization: Bearer $TOKEN"

# Dashboard
curl https://item-manager.thephoneboss.net/api/v1/dashboard \
  -H "Authorization: Bearer $TOKEN"
```

## Testing

```bash
php artisan test --filter=ApiTest
```

16 tests cover login (username, email, wrong password), unauthenticated
access, per-role visibility, create, assign, status change, complete,
delete, validation and the dashboard. Tests use SQLite in-memory
(`phpunit.xml`) and `Sanctum::actingAs`.
