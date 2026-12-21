<?php

namespace App\Services;

use App\Models\AttendanceLocation;
use Illuminate\Support\Collection;

/**
 * Server-side geofence check. The browser only reports coordinates;
 * whether those coordinates are inside an approved area is decided
 * here, never in JavaScript.
 */
class GeofenceService
{
    /**
     * GPS accuracy is allowed to help indoors, but only up to this
     * many meters, so a very inaccurate reading cannot pull a far
     * away clock in inside the fence.
     */
    public const MAX_ACCURACY_ALLOWANCE_METERS = 100.0;

    /** Above this reported accuracy a record is flagged for review. */
    public const POOR_ACCURACY_METERS = 100.0;

    private const EARTH_RADIUS_METERS = 6371000.0;

    public function distanceMeters(float $fromLat, float $fromLng, float $toLat, float $toLng): float
    {
        $latDelta = deg2rad($toLat - $fromLat);
        $lngDelta = deg2rad($toLng - $fromLng);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($fromLat)) * cos(deg2rad($toLat)) * sin($lngDelta / 2) ** 2;

        return self::EARTH_RADIUS_METERS * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public function effectiveDistanceMeters(float $distanceMeters, ?float $accuracyMeters): float
    {
        $allowance = min(max($accuracyMeters ?? 0.0, 0.0), self::MAX_ACCURACY_ALLOWANCE_METERS);

        return max(0.0, $distanceMeters - $allowance);
    }

    public function isInside(AttendanceLocation $location, float $lat, float $lng, ?float $accuracyMeters): bool
    {
        $distance = $this->distanceMeters($lat, $lng, (float) $location->latitude, (float) $location->longitude);

        return $this->effectiveDistanceMeters($distance, $accuracyMeters) <= (float) $location->radius_meters;
    }

    /**
     * Evaluate a position against every active location.
     *
     * @param  Collection<int, AttendanceLocation>  $locations
     * @return array{location: AttendanceLocation, distance_meters: float, inside: bool}|null
     *                                                                                        The nearest location the position is inside, or the
     *                                                                                        nearest location overall when it is inside none.
     */
    public function evaluate(Collection $locations, float $lat, float $lng, ?float $accuracyMeters): ?array
    {
        $best = null;

        foreach ($locations as $location) {
            $distance = $this->distanceMeters($lat, $lng, (float) $location->latitude, (float) $location->longitude);
            $inside = $this->effectiveDistanceMeters($distance, $accuracyMeters) <= (float) $location->radius_meters;

            $candidate = [
                'location' => $location,
                'distance_meters' => round($distance, 2),
                'inside' => $inside,
            ];

            if ($best === null
                || ($candidate['inside'] && ! $best['inside'])
                || ($candidate['inside'] === $best['inside'] && $candidate['distance_meters'] < $best['distance_meters'])) {
                $best = $candidate;
            }
        }

        return $best;
    }
}
