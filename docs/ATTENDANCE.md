# Attendance

Location based attendance for employees, in the web app and in the
`/api/v1` API. The web attendance pages are mobile-clean: clock in
and out, history, the admin report, events, locations and schedule
all stay usable on a phone screen, with no sideways scrolling of
the main content.

## How it works

- Each employee clocks in and out from their own account on the
  Attendance page.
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
  evidence is flagged for admin review.
- Every record stores server time, attendance date in the
  Africa/Addis_Ababa timezone, coordinates, accuracy, distance,
  IP address and device user agent. Timestamps are stored in UTC
  like the rest of the app.
- Suspicious records are flagged, not treated as proof: poor GPS
  accuracy, clock out outside the area, missing clock out
  location, same coordinates as the previous record, and device
  change. A browser cannot reliably detect mock locations.

## Permissions

Attendance uses the existing per-user permission toggles:

| Toggle | Default | Allows |
| --- | --- | --- |
| Use attendance (`use_attendance`) | Every role | Own clock in/out and own history |
| View all attendance (`view_all_attendance`) | Admin | Admin report, event log, CSV export, and reading locations and schedule |
| Manage attendance (`manage_attendance`) | Admin | Locations, schedule and record corrections, and reading locations and schedule |

Employees only ever see their own records. Admin corrections need
a reason and write an audit record with the original and corrected
times.

## Schedule

- Default working days are Monday to Saturday, 08:30 to 18:30,
  with 0 late grace minutes. Admin can change working days, start
  time, end time and late grace under Admin, Attendance schedule.
  All attendance times are entered and shown in 24-hour format.
- Each record snapshots the expected start, expected end, working
  day and grace at clock in, so changing the schedule never
  rewrites history. Admin corrections recalculate against the
  record snapshot.
- Late minutes, early arrival, early leave and overtime are
  calculated from the snapshot. Late clock in is shown with a red
  badge, for example "Late 24m", in the admin table and in the
  employee history.
- Clock in on a non-working day is allowed but flagged. Absent
  employees are listed on the admin report for today, and for a
  single filtered date. Past absence uses the current schedule as
  the best available basis, because an absent employee has no
  record snapshot.
- Breaks and salary deduction rules are not included.

## Event log

Admin, Attendance events lists every clock attempt and admin
change: successful and flagged clock in/out, blocked outside
geofence, duplicate and no-open-record attempts, corrections,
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
UTC and as shop-local 24-hour times, with late minutes and flags.
CSV export is web-only; there is no API export endpoint.

## Deploy note

After merging, the manual cPanel deploy still applies, including
`php artisan migrate` for the attendance tables. No attendance
location is seeded; admin adds the first location after deploy.
