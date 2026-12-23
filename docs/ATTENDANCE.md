# Attendance

Location based attendance for employees, in the web app and in the
`/api/v1` API. The web attendance pages are mobile-clean: clock in
and out, lunch out and back, history, the admin report, events,
locations and schedule
all stay usable on a phone screen, with no sideways scrolling of
the main content.

## How it works

- Each employee clocks in and out from their own account on the
  Attendance page, with one lunch break per day: Start lunch,
  then Back from lunch. There is no fixed lunch start time, so
  employees can stagger.
- Admin manages attendance locations under Admin, Attendance
  locations, and the schedule under Admin, Attendance schedule: name, latitude, longitude, allowed radius in meters
  (default 50) and active or inactive. Coordinates can be typed,
  picked on the map, or filled from the admin device current
  location while standing at the workplace. If the map does not
  load, manual entry and current location still work.
- Clock in is checked on the server. The browser only reports
  latitude, longitude and GPS accuracy. The server calculates the
  distance to each active location and allows clock in only inside
  the radius. Reported GPS accuracy helps indoors, capped at
  30 meters of allowance, so accuracy cannot defeat a 50m radius.
- Clock out is never blocked by location, so an employee is not
  trapped if they forgot or GPS fails. Outside or missing location
  evidence is flagged for admin review. Starting lunch follows the
  same rule. Clocking out while on lunch is blocked: clock back
  in from lunch first.
- Back from lunch must be inside the geofence, like clock in, so
  the return time is proven at the workplace.
- Every record stores server time, attendance date in the
  Africa/Addis_Ababa timezone, coordinates, accuracy, distance,
  IP address and device user agent. Timestamps are stored in UTC
  like the rest of the app.
- Suspicious records are flagged, not treated as proof: poor GPS
  accuracy, clock out or lunch out outside the area, missing clock
  out or lunch out location, same coordinates as the previous
  record, device change, and back from lunch late. A browser
  cannot reliably detect mock locations.

## Permissions

Attendance uses the existing per-user permission toggles:

| Toggle | Default | Allows |
| --- | --- | --- |
| Use attendance (`use_attendance`) | Every role | Own clock in/out, lunch out/in and own history |
| View all attendance (`view_all_attendance`) | Admin | Admin report, event log, CSV export, and reading locations and schedule |
| Manage attendance (`manage_attendance`) | Admin | Locations, schedule and record corrections, and reading locations and schedule |

Employees only ever see their own records. Admin corrections need
a reason and write an audit record with the original and corrected
clock and lunch times.

## Schedule

- Default working days are Monday to Saturday, 08:30 to 18:30,
  with 0 late grace minutes and 60 minutes allowed for lunch.
  Admin can change working days, start time, end time, late grace
  and allowed lunch minutes under Admin, Attendance schedule.
  All attendance times are entered and shown in 24-hour format.
- Each record snapshots the expected start, expected end, working
  day, grace and allowed lunch minutes at clock in, so changing
  the schedule never rewrites history. Admin corrections
  recalculate against the record snapshot.
- Late minutes, early arrival, early leave and overtime are
  calculated from the snapshot. Late clock in is shown with a red
  badge, for example "Late 24m", in the admin table and in the
  employee history.
- Clock in on a non-working day is allowed but flagged. Absent
  employees are listed on the admin report for today, and for a
  single filtered date. Past absence uses the current schedule as
  the best available basis, because an absent employee has no
  record snapshot.
- Lunch: one break per record, allowed length from the snapshot
  (default 60 minutes). Exactly the allowed length is on time;
  longer records the exact late minutes. Admin sees it in red,
  for example "Back from lunch 18m late", in the report table,
  phone cards and the Lunch today summary, which also lists who
  is still on lunch with live minutes over. The employee history
  shows it too, and the event log entry is flagged with the late
  minutes. Worked time is net: gross clock in to clock out minus
  lunch, and the worked-so-far timer pauses while on lunch.
  Gross, lunch and net are shown in the report and CSV export.
  Salary deduction rules are not included.

## Event log

Admin, Attendance events lists every clock attempt and admin
change: successful and flagged clock in/out and lunch out/in,
blocked outside geofence, duplicate and no-open-record attempts,
late back from lunch, corrections,
location changes and schedule changes. Each event stores time,
employee, actor, result, reason, location, distance, GPS
accuracy, IP address and device user agent. The event log is
admin only.

## API

The same attendance is available over the `/api/v1` API with Sanctum
bearer token auth, through the same shared service as the web, so
geofence, duplicate, flag, event log and correction rules are
identical. Full request and response detail is in
[`API.md`](API.md), the OpenAPI spec and the Postman collection.

Employee endpoints need `use_attendance`:

| Method | Path | Description |
| --- | --- | --- |
| GET | `/api/v1/attendance` | Today status, schedule, active locations and own history |
| POST | `/api/v1/attendance/clock-in` | Clock in with latitude, longitude and accuracy (`201`) |
| POST | `/api/v1/attendance/clock-out` | Clock out, location evidence optional and flagged when missing or outside |
| POST | `/api/v1/attendance/lunch-out` | Start lunch, location evidence optional and flagged when missing or outside |
| POST | `/api/v1/attendance/lunch-in` | Back from lunch, must be inside the geofence; late minutes recorded |

Admin endpoints:

| Method | Path | Permission | Description |
| --- | --- | --- | --- |
| GET | `/api/v1/admin/attendance` | `view_all_attendance` | Today summary, absent list and filtered records |
| GET | `/api/v1/admin/attendance/events` | `view_all_attendance` | Audit event log |
| GET | `/api/v1/admin/attendance/locations` | `view_all_attendance` or `manage_attendance` | All locations |
| POST | `/api/v1/admin/attendance/locations` | `manage_attendance` | Add a location (radius defaults to 50m, active by default) |
| PUT or PATCH | `/api/v1/admin/attendance/locations/{location}` | `manage_attendance` | Partial update, including activating or deactivating |
| GET | `/api/v1/admin/attendance/schedule` | `view_all_attendance` or `manage_attendance` | Current schedule |
| PUT | `/api/v1/admin/attendance/schedule` | `manage_attendance` | Replace the schedule |
| PUT or POST | `/api/v1/admin/attendance/records/{record}/correction` | `manage_attendance` | Correct a record, reason required, audit row written |

Employee API responses never include IP address or user agent.
Admin record and event responses include that evidence, plus the
correction audit rows on records. Times come back both as ISO 8601
UTC and as shop-local 24-hour times, with late minutes, lunch
fields and flags. `duration_minutes` is net worked minutes
(gross minus lunch); gross and lunch figures are separate
fields. CSV export is web-only; there is no API export endpoint.

## Deploy note

After merging, the manual cPanel deploy still applies, including
`php artisan migrate` for the attendance tables and the lunch
break columns. No attendance location is seeded; admin adds the
first location after deploy.
