# Attendance

Location based attendance for employees, inside the web app.

## How it works

- Each employee clocks in and out from their own account on the
  Attendance page.
- Admin manages attendance locations under Admin, Attendance
  locations: name, latitude, longitude, allowed radius in meters
  (default 100) and active or inactive. Coordinates can be typed,
  picked on the map, or filled from the admin device current
  location while standing at the workplace. If the map does not
  load, manual entry and current location still work.
- Clock in is checked on the server. The browser only reports
  latitude, longitude and GPS accuracy. The server calculates the
  distance to each active location and allows clock in only inside
  the radius. Reported GPS accuracy helps indoors, capped at
  100 meters of allowance.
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
| Use attendance | Every role | Own clock in/out and own history |
| View all attendance | Admin | Admin report and CSV export |
| Manage attendance | Admin | Locations and record corrections |

Employees only ever see their own records. Admin corrections need
a reason and write an audit record with the original and corrected
times.

## Not included yet

Shift times, working days, breaks, late rules and salary use are
not decided yet, so there is no late or overtime calculation.
Records already store the times and evidence those rules will need.

## Deploy note

After merging, the manual cPanel deploy still applies, including
`php artisan migrate` for the attendance tables. No attendance
location is seeded; admin adds the first location after deploy.
