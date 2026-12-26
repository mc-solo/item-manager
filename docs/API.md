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
| GET | `/api/v1/inventory` | Yes | List received customer items, paginated (`view_inventory` only) |
| POST | `/api/v1/inventory` | Yes | Receive an item, multipart with photo (`manage_inventory` only) |
| GET | `/api/v1/inventory/{item}` | Yes | One inventory item (`view_inventory` only) |
| PUT/PATCH | `/api/v1/inventory/{item}` | Yes | Update an item, PUT full and PATCH partial (`manage_inventory` only) |
| POST | `/api/v1/inventory/{item}/return` | Yes | Mark an item returned to its owner (`manage_inventory` only) |
| POST | `/api/v1/inventory/{item}/reopen` | Yes | Undo a return marked by mistake (`manage_inventory` only) |
| DELETE | `/api/v1/inventory/{item}` | Yes | Delete an item and its photo (admin role only) |
| GET | `/api/v1/attendance` | Yes | Today status, schedule, active locations and own history (`use_attendance` only) |
| POST | `/api/v1/attendance/clock-in` | Yes | Clock in inside an active location (`use_attendance` only) |
| POST | `/api/v1/attendance/clock-out` | Yes | Clock out, location evidence optional (`use_attendance` only) |
| POST | `/api/v1/attendance/lunch-out` | Yes | Start lunch, location evidence optional (`use_attendance` only) |
| POST | `/api/v1/attendance/lunch-in` | Yes | Back from lunch inside an active location (`use_attendance` only) |
| GET | `/api/v1/admin/attendance` | Yes | Today summary, absent list and filtered records (`view_all_attendance` only) |
| GET | `/api/v1/admin/attendance/events` | Yes | Attendance audit event log (`view_all_attendance` only) |
| GET | `/api/v1/admin/attendance/locations` | Yes | All attendance locations (`view_all_attendance` or `manage_attendance`) |
| POST | `/api/v1/admin/attendance/locations` | Yes | Add an attendance location (`manage_attendance` only) |
| PUT/PATCH | `/api/v1/admin/attendance/locations/{location}` | Yes | Partial location update, including deactivate (`manage_attendance` only) |
| GET | `/api/v1/admin/attendance/schedule` | Yes | Current attendance schedule (`view_all_attendance` or `manage_attendance`) |
| PUT | `/api/v1/admin/attendance/schedule` | Yes | Replace the attendance schedule (`manage_attendance` only) |
| PUT/POST | `/api/v1/admin/attendance/records/{record}/correction` | Yes | Correct a record with a reason (`manage_attendance` only) |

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

### Inventory

Custody log for customer items received at the shop, separate from
repair orders. Same rules as the web: reception and admin manage items
by default, technicians view only, only the admin role deletes, all
enforced server-side through the `view_inventory` and
`manage_inventory` permission toggles.

```
GET /api/v1/inventory
Authorization: Bearer <token>
```

In shop by default, oldest first, paginated like the devices list
(`data`, `links`, `meta`). Returned items sort by returned time,
newest first. Query parameters:

| Parameter | Description |
| --- | --- |
| `status` | `in_shop` (default), `returned`, or `all` |
| `search` | Text search across INV code, item name, owner name and owner phone |
| `over_7_days` | `true` keeps only in-shop items received more than 7 days ago |
| `per_page` | Default 20, min 1, max 100 |

Each item:

```json
{
  "id": 1,
  "code": "INV-0001",
  "item_name": "Samsung Galaxy A14, black",
  "owner_name": "Customer One",
  "owner_phone": "0911000000",
  "photo_url": "https://item-manager.thephoneboss.net/storage/inventory/abc.webp",
  "received_at": "2026-12-26T09:30:00.000000Z",
  "notes": "Cracked screen corner noted at intake.",
  "storage_location": "Shelf 2",
  "accessories": ["charger", "sim"],
  "accessory_labels": ["Charger", "SIM"],
  "status": "in_shop",
  "returned_at": null,
  "received_by": {"id": 4, "name": "Reception User"},
  "returned_by": null,
  "device_id": 12,
  "device_order_number": "TPB-00042",
  "days_in_shop": 3,
  "is_overdue": false,
  "created_at": "2026-12-26T09:30:00.000000Z",
  "updated_at": "2026-12-26T09:30:00.000000Z"
}
```

```
POST /api/v1/inventory
Authorization: Bearer <token>
Content-Type: multipart/form-data

item_name=Samsung Galaxy A14, black
owner_name=Customer One
owner_phone=0911000000
photo=@photo.webp
storage_location=Shelf 2
accessories[]=charger
accessories[]=sim
device_order_number=TPB-00042
```

Response `201` with the created item under `data`, including its
`INV-0001` style code. `item_name` and `owner_name` are required.
`received_at` is optional and defaults to now. `accessories` values
are `charger`, `case`, `sim`, `memory_card`. `device_order_number`
optionally links the item to a repair order and must exist, otherwise
`422`. The client compresses the photo before upload (max 1600px,
WebP quality 0.82, metadata stripped, same as the web); the server
validates `jpg`, `jpeg`, `png` or `webp` up to 5 MB and stores it on
the public disk under `inventory/`. `received_by` comes from the
token user, never from the request body.

```
GET /api/v1/inventory/1
PUT /api/v1/inventory/1        full update, same required fields as create
PATCH /api/v1/inventory/1      partial update, left-out fields keep their values
POST /api/v1/inventory/1/return
POST /api/v1/inventory/1/reopen
DELETE /api/v1/inventory/1
```

Replacing the photo on update deletes the old file. On a partial
update, sending a nullable field as null clears it, and sending
`device_order_number` empty unlinks the repair order. For a multipart
update from clients that cannot send PUT/PATCH bodies, post with
`_method=PUT` as a form field. Return records who handed the item
back and when; reopen clears both. Both are safe to repeat. Delete
is admin role only and removes the photo file with the item.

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
  "receptionCount": 1,
  "inventory": {"in_shop_now": 5, "received_today": 2, "over_7_days": 1}
}
```

Every number comes from the devices, transactions and quick_orders tables,
nothing is hardcoded. Quick orders count towards the shop totals too, and a
quick order counts as completed work on the day it was done. A technician
only sees their own assigned orders and their own quick orders in these
numbers. The user counts (`totalUsers`, `adminCount`, ...) are admin only.
The `inventory` counts (in shop now, received today, over 7 days) are
additive and only present when the user holds `view_inventory`, same
gate as the web dashboard card.

### Technicians

```
GET /api/v1/technicians
Authorization: Bearer <token>
```

Response `200`:

```json
{"data": [{"id": 3, "name": "Abebe", "username": "abebe", "role": "hardware_technician"}]}
```

### Attendance

Location based attendance, mirroring the web attendance pages. Clock
in and out, lunch out and back, corrections and every admin write
go through the same
shared service as the web, so geofence, duplicate, flag, event log
and correction audit rules are identical. See
[`ATTENDANCE.md`](ATTENDANCE.md) for the rules themselves: default
schedule Monday to Saturday 08:30 to 18:30 (24-hour), one lunch
break allowed 60 minutes by default, default location radius
50 meters, GPS accuracy allowance capped at 30 meters, late and
late back from lunch shown in red on the web. CSV export is web-only;
there is no API export endpoint.

Permissions are the per-user toggles: employee endpoints need
`use_attendance`; the admin report and events need
`view_all_attendance`; locations and schedule can be read with
`view_all_attendance` or `manage_attendance` and written only with
`manage_attendance`; corrections need `manage_attendance`. A signed
in user without the needed toggle gets `403`; no or bad token gets
`401`.

#### Own attendance

```
GET /api/v1/attendance?date_from=2026-12-01&date_to=2026-12-21&status=late&per_page=20
Authorization: Bearer <token>
```

History filters: `date_from`, `date_to` (shop-timezone attendance
dates, `Y-m-d`), `status` (one of `open`, `closed`, `clocked_in`,
`clocked_out`, `flagged`, `late`, `on_lunch`, `lunch_late`),
`flagged` (boolean), `per_page`
(default 20, min 1, max 100) and `page`. Response `200`: `data`
holds `today`, `schedule`, `locations` (active only) and `history`;
the top-level `meta` is the history pagination
(`current_page`, `per_page`, `total`, `last_page`).

```json
{
  "data": {
    "today": {
      "date": "2026-12-21",
      "timezone": "Africa/Addis_Ababa",
      "is_working_day": true,
      "status": "clocked_in",
      "open_record": {"...record, see below...": "..."},
      "records": [{"...record...": "..."}]
    },
    "schedule": {"working_days": [1, 2, 3, 4, 5, 6], "working_day_labels": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"], "start_time": "08:30", "end_time": "18:30", "late_grace_minutes": 0, "lunch_allowed_minutes": 60, "timezone": "Africa/Addis_Ababa", "label": "Monday, Tuesday, Wednesday, Thursday, Friday, Saturday, 08:30 to 18:30", "is_working_day_today": true},
    "locations": [{"id": 1, "name": "Main workplace", "latitude": 9.0, "longitude": 38.75, "radius_meters": 50, "is_active": true, "created_at": "2026-12-21T05:00:00.000000Z", "updated_at": "2026-12-21T05:00:00.000000Z"}],
    "history": [{"...record...": "..."}]
  },
  "meta": {"current_page": 1, "per_page": 20, "total": 1, "last_page": 1}
}
```

`today.status` is `clocked_in`, `on_lunch`, `clocked_out` or
`not_clocked_in`;
`today.open_record` is the open record or `null`, and
`today.records` are today's own records, newest first.

#### Clock in

```
POST /api/v1/attendance/clock-in
Authorization: Bearer <token>
Content-Type: application/json

{"latitude": 9.0, "longitude": 38.75, "accuracy": 12}
```

`latitude` (-90 to 90) and `longitude` (-180 to 180) are required.
`accuracy` is GPS accuracy in meters, optional and nullable;
`accuracy_meters` is accepted as an alias (if both are sent,
`accuracy` wins). The server geofence check is authoritative:
reported accuracy helps indoors, capped at 30 meters of allowance.
Response `201` with `message` (for example `Clocked in at 08:24.`)
and `data`, the record. Blocked clock ins return `422` with a
stable `code`, see Attendance errors below.

#### Clock out

```
POST /api/v1/attendance/clock-out
Authorization: Bearer <token>
Content-Type: application/json

{"latitude": 9.0, "longitude": 38.75, "accuracy": 12}
```

Location evidence is optional, exactly like the web: `latitude`,
`longitude` and `accuracy` (or `accuracy_meters`) may all be
omitted or `null`, and missing or outside evidence is flagged on
the record for admin review instead of blocking the clock out.
Response `200` with `message` (for example
`Clocked out at 18:31. Worked 10h 07m.`) and `data`, the closed
record. With no open record the response is `422` with
`code: "not_clocked_in"`; while on lunch it is `422` with
`code: "on_lunch"`, clock back in from lunch first.

#### Lunch out and back

```
POST /api/v1/attendance/lunch-out
POST /api/v1/attendance/lunch-in
Authorization: <redacted>
Content-Type: application/json

{"latitude": 9.0, "longitude": 38.75, "accuracy": 12}
```

One lunch break per record, no fixed start time. Lunch out
follows clock out rules: location evidence optional, missing or
outside evidence flagged, never blocked. Lunch in follows clock
in rules: `latitude` and `longitude` required, return must be
inside an active geofence. Allowed length is the record snapshot
from the schedule (`lunch_allowed_minutes`, default 60);
exactly the allowed length is on time, longer returns
`lunch_late_minutes` with the exact minutes late and flags the
record for admin. Both return `200` with `message` and `data`,
the record. Blocked attempts return `422` with a stable `code`:
`not_clocked_in`, `not_on_lunch`, `already_on_lunch`,
`lunch_already_taken`, `outside_geofence` or
`no_active_location`.

#### Attendance record shape

Employee and admin responses share one record shape. Timestamps
are ISO 8601 in UTC, and the `*_local_*` fields are the same
instants in the shop timezone (`Africa/Addis_Ababa`), with
24-hour clock times (`H:i`).

```json
{
  "id": 7,
  "user_id": 3,
  "employee_id": 3,
  "employee": {"id": 3, "name": "Employee Name", "username": "employee", "role": "reception"},
  "attendance_date": "2026-12-21",
  "is_working_day": true,
  "status": "clocked_out",
  "is_open": false,
  "is_on_lunch": false,
  "clock_in_at": "2026-12-21T05:54:00.000000Z",
  "clock_in_local_datetime": "2026-12-21 08:54:00",
  "clock_in_local_time": "08:54",
  "clock_out_at": "2026-12-21T15:31:00.000000Z",
  "clock_out_local_datetime": "2026-12-21 18:31:00",
  "clock_out_local_time": "18:31",
  "expected_start_at": "2026-12-21T05:30:00.000000Z",
  "expected_start_local_time": "08:30",
  "expected_end_at": "2026-12-21T15:30:00.000000Z",
  "expected_end_local_time": "18:30",
  "late_grace_minutes": 0,
  "late_minutes": 24,
  "is_late": true,
  "early_arrival_minutes": 0,
  "early_leave_minutes": 0,
  "overtime_minutes": 1,
  "duration_minutes": 517,
  "worked_minutes": 517,
  "net_worked_minutes": 517,
  "gross_duration_minutes": 577,
  "gross_worked_minutes": 577,
  "lunch_allowed_minutes": 60,
  "lunch_out_at": "2026-12-21T10:00:00.000000Z",
  "lunch_out_local_datetime": "2026-12-21 13:00:00",
  "lunch_out_local_time": "13:00",
  "lunch_in_at": "2026-12-21T11:00:00.000000Z",
  "lunch_in_local_datetime": "2026-12-21 14:00:00",
  "lunch_in_local_time": "14:00",
  "expected_lunch_return_at": "2026-12-21T11:00:00.000000Z",
  "expected_lunch_return_local_time": "14:00",
  "lunch_duration_minutes": 60,
  "lunch_minutes_so_far": 60,
  "lunch_late_minutes": 0,
  "lunch_overdue_minutes": 0,
  "is_late_back_from_lunch": false,
  "flags": [],
  "flag_labels": [],
  "is_flagged": false,
  "location": {"id": 1, "name": "Main workplace", "latitude": 9.0, "longitude": 38.75, "radius_meters": 50, "is_active": true},
  "attendance_location_id": 1,
  "clock_in_latitude": 9.0,
  "clock_in_longitude": 38.75,
  "clock_in_accuracy_meters": 12,
  "clock_in_distance_meters": 8,
  "clock_out_latitude": 9.0,
  "clock_out_longitude": 38.75,
  "clock_out_accuracy_meters": 10,
  "clock_out_distance_meters": 9,
  "lunch_out_latitude": 9.0,
  "lunch_out_longitude": 38.75,
  "lunch_out_accuracy_meters": 12,
  "lunch_out_distance_meters": 8,
  "lunch_in_latitude": 9.0,
  "lunch_in_longitude": 38.75,
  "lunch_in_accuracy_meters": 10,
  "lunch_in_distance_meters": 9,
  "created_at": "2026-12-21T05:54:00.000000Z",
  "updated_at": "2026-12-21T15:31:00.000000Z"
}
```

Notes:

- `status` is `clocked_in` while open, `on_lunch` while on
  lunch, then `clocked_out`; `is_open` and `is_on_lunch` say the
  same as booleans. Open records have `null` clock out fields,
  and `worked_minutes` counts up to now, pausing while on lunch.
- `expected_start_at` / `expected_end_at`, `is_working_day` and
  `late_grace_minutes` are the schedule snapshot taken at clock
  in, so later schedule changes never rewrite a record.
- `late_minutes` and `is_late` are calculated from that snapshot;
  the web shows late with a red badge, for example "Late 24m".
  `early_arrival_minutes`, `early_leave_minutes` and
  `overtime_minutes` follow the same snapshot. `duration_minutes`
  is the stored net worked minutes once closed (gross minus
  lunch, `null` while open); `worked_minutes` and
  `net_worked_minutes` are the same net figure live, and
  `gross_duration_minutes` / `gross_worked_minutes` include lunch.
  Lunch fields are `null` on records with no lunch, where net
  equals gross. `lunch_overdue_minutes` is live while still out.
- `flags` holds flag codes, `flag_labels` their readable labels,
  `is_flagged` is true when any flag is present.
- Employee responses never include IP address or user agent.
  Admin responses add `clock_in_ip`, `clock_in_user_agent`,
  `clock_out_ip`, `clock_out_user_agent`, `lunch_out_ip`,
  `lunch_out_user_agent`, `lunch_in_ip`, `lunch_in_user_agent`
  and `corrections`, the audit rows (`id`, `corrected_by`,
  `corrector`, `original_clock_in_at`, `corrected_clock_in_at`,
  `original_clock_out_at`, `corrected_clock_out_at`,
  `original_lunch_out_at`, `corrected_lunch_out_at`,
  `original_lunch_in_at`, `corrected_lunch_in_at`, `reason`,
  `created_at`).

#### Admin report

```
GET /api/v1/admin/attendance?employee_id=3&date_from=2026-12-21&date_to=2026-12-21&per_page=25
Authorization: Bearer <token>
```

Needs `view_all_attendance`. Filters: `employee_id` (`user_id` is
an alias), `role` (one of the user roles), `date_from`, `date_to`,
`status` and `flagged` as on own history, `per_page` (default 25,
max 100) and `page`. Response `200`: `data` holds `summary`,
`absent_for_date`, `schedule`, `has_active_location` and
`records` (admin shape, with evidence and corrections); `meta` is
the records pagination.

`summary` is for today: `date`, `timezone`, `is_working_day`,
`expected`, `clocked_in`, `clocked_out`, `not_yet_in`, `late`,
`flagged`, `on_lunch`, `lunch_late`, `on_lunch_now` (employee,
lunch out and expected return local times, allowed, minutes so
far and live `lunch_overdue_minutes`),
`late_back_from_lunch_today` (employee, lunch times, duration,
allowed and exact `lunch_late_minutes`) and `absent` (employee
summaries: `id`, `name`,
`username`, `role`). Expected employees are the ones holding
`use_attendance`, whatever their role; on a non-working day
`expected` is 0 and `absent` is empty. `absent_for_date` is
`null`, except when `date_from` and `date_to` are the same single
date, when it holds that `date` and the `employees` absent then.

#### Admin event log

```
GET /api/v1/admin/attendance/events?result=blocked&per_page=50
Authorization: Bearer <token>
```

Needs `view_all_attendance`. Filters: `employee_id` (`user_id`
alias), `actor_id`, `event_type` (one of `clock_in`, `clock_out`,
`lunch_out`, `lunch_in`, `correction`, `location_created`, `location_updated`,
`location_toggled`, `schedule_updated`), `result` (one of
`success`, `blocked`, `flagged`), `date_from`, `date_to` (shop
dates, covering the whole shop day), `per_page` (default 50, max
100) and `page`. Response `200`: `data` is the event list, newest
first, and `meta` is its pagination. Each event: `id`, `user_id`,
`employee_id`, `employee`, `actor_id`, `actor`,
`attendance_record_id`, `attendance_location_id`, `location`,
`event_type`, `event_type_label`, `result`, `reason`, `latitude`,
`longitude`, `accuracy_meters`, `distance_meters`, `ip_address`,
`user_agent`, `metadata`, `created_at` (ISO 8601 UTC),
`local_datetime` and `local_time` (shop timezone, 24-hour). The
event log is admin only; blocked attempts are logged too.

#### Admin locations

```
GET /api/v1/admin/attendance/locations
POST /api/v1/admin/attendance/locations
PUT /api/v1/admin/attendance/locations/1
PATCH /api/v1/admin/attendance/locations/1
```

Reading needs `view_all_attendance` or `manage_attendance`;
writing needs `manage_attendance`. The list returns every
location, active first then by name, each with `records_count`.
Create body:

```json
{"name": "Main workplace", "latitude": 9.0, "longitude": 38.75, "radius_meters": 50, "is_active": true}
```

`name`, `latitude` and `longitude` are required.
`radius_meters` is an integer from 10 to 5000 and defaults to 50;
`is_active` defaults to `true`. Response `201` with `message` and
`data`, the location (`id`, `name`, `latitude`, `longitude`,
`radius_meters`, `is_active`, `created_at`, `updated_at`).

`PUT` and `PATCH` both accept a partial body with any of those
fields, so `{"is_active": false}` deactivates a location and
`{"is_active": true}` reactivates it. Sending no field at all is
`422`. Response `200` with `message` and `data`. Location creates
and updates write event log rows.

#### Admin schedule

```
GET /api/v1/admin/attendance/schedule
PUT /api/v1/admin/attendance/schedule
```

Reading needs `view_all_attendance` or `manage_attendance`;
writing needs `manage_attendance`. Both return the schedule shape
shown under Own attendance. Update body (full replace;
`lunch_allowed_minutes` may be omitted to keep the current
value):

```json
{"working_days": [1, 2, 3, 4, 5, 6], "start_time": "08:30", "end_time": "18:30", "late_grace_minutes": 0, "lunch_allowed_minutes": 60}
```

`working_days` uses ISO day numbers, 1 Monday to 7 Sunday, at
least one day. `start_time` and `end_time` are 24-hour `HH:MM`
shop times and the end must be after the start.
`late_grace_minutes` is an integer from 0 to 240 and
`lunch_allowed_minutes` an integer from 1 to 480. Response `200`
with `message` and `data`. Existing records keep their schedule
snapshot, and the change writes an event log row.

#### Admin correction

```
PUT /api/v1/admin/attendance/records/7/correction
POST /api/v1/admin/attendance/records/7/correction
Authorization: Bearer <token>
Content-Type: application/json

{"clock_in_at": "2026-12-21 08:30", "clock_out_at": "2026-12-21 18:30", "lunch_out_at": "2026-12-21 13:00", "lunch_in_at": "2026-12-21 14:00", "reason": "Forgot to clock in on arrival."}
```

Needs `manage_attendance`. `clock_in_at` is required;
`clock_out_at` may be omitted or `null` to leave the record open;
`reason` is required, max 255 characters. Lunch is only corrected
when `lunch_out_at` or `lunch_in_at` is sent: give both to set
lunch (inside the clock in/out window, return after start), or
both `null` to clear it; omit both to keep the existing lunch. Each time may be ISO
8601 with an offset (for example `2026-12-21T05:30:00Z`) or a
naive local datetime (`2026-12-21 08:30` or `2026-12-21T08:30`),
which is read as shop timezone wall time. Late, lunch, late-back
and net worked minutes are recalculated against the record
schedule snapshot. Response
`200` with `message` and `data`, the corrected record in admin
shape, including the new correction audit row with the original
and corrected times.

#### Attendance errors

| Status | When | Body |
| --- | --- | --- |
| 401 | No token or bad token | `{"message": "Unauthenticated."}` |
| 403 | Signed in without the needed attendance toggle | `{"message": "You do not have permission to use attendance."}` (wording varies by endpoint) |
| 422 | Validation failed | Laravel shape: `message` plus field `errors` |
| 422 | Clock or lunch action blocked | `message`, stable `code` and `errors`, see below |

Clock and lunch `422` codes:

| `code` | When | Extra fields |
| --- | --- | --- |
| `outside_geofence` | Position is outside every active location radius | `distance_meters` and `radius_meters` for the nearest active location, plus `accuracy_meters` and `location` (`id`, `name`, `radius_meters`) |
| `already_clocked_in` | An open record already exists | None |
| `no_active_location` | No active attendance location is configured | None |
| `not_clocked_in` | Clock out or lunch out with no open record | None |
| `on_lunch` | Clock out while on lunch | None |
| `not_on_lunch` | Lunch in without starting lunch | None |
| `already_on_lunch` | Lunch out while already on lunch | None |
| `lunch_already_taken` | Second lunch, or lunch in after returning | None |

Example blocked clock in:

```json
{
  "message": "You are about 320m from Main workplace. Clock in is only allowed within 50m of an approved location.",
  "code": "outside_geofence",
  "errors": {"latitude": ["You are about 320m from Main workplace. Clock in is only allowed within 50m of an approved location."]},
  "distance_meters": 320,
  "radius_meters": 50,
  "accuracy_meters": 12,
  "location": {"id": 1, "name": "Main workplace", "radius_meters": 50}
}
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
`manage_users`, `manage_permissions`, plus the attendance toggles
`use_attendance`, `view_all_attendance` and `manage_attendance`
(see Attendance above), plus the inventory toggles `view_inventory`
and `manage_inventory` (see Inventory above).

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
| List / view inventory | Yes | Yes | Yes | Yes |
| Receive / update / return inventory | Yes | No (403) | No (403) | Yes |
| Delete inventory | Yes | No (403) | No (403) | No (403) |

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

# Inventory: items in shop now, then receive one with a photo
curl "https://item-manager.thephoneboss.net/api/v1/inventory?status=in_shop" \
  -H "Authorization: Bearer $TOKEN"
curl -X POST https://item-manager.thephoneboss.net/api/v1/inventory \
  -H "Authorization: Bearer $TOKEN" \
  -F "item_name=Samsung Galaxy A14, black" -F "owner_name=Customer One" \
  -F "photo=@photo.webp" -F "accessories[]=charger"

# Clock in (sample coordinates; use the device GPS position)
curl -X POST https://item-manager.thephoneboss.net/api/v1/attendance/clock-in \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"latitude": 9.0, "longitude": 38.75, "accuracy": 12}'
```

## Testing

```bash
php artisan test --filter=ApiTest
```

16 tests cover login (username, email, wrong password), unauthenticated
access, per-role visibility, create, assign, status change, complete,
delete, validation and the dashboard. Attendance API tests are separate
and targeted: `php artisan test --filter=AttendanceApiTest` (10 tests).
Inventory API tests: `php artisan test --filter=InventoryApiTest`.
Tests use SQLite in-memory (`phpunit.xml`) and `Sanctum::actingAs`.
