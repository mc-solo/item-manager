<?php

use App\Models\AttendanceLocation;
use App\Services\GeofenceService;

test('haversine distance is close to the known value for one degree of latitude', function () {
    $service = new GeofenceService;

    expect($service->distanceMeters(9.0, 38.75, 10.0, 38.75))
        ->toBeGreaterThan(110000)
        ->toBeLessThan(112000);
});

test('accuracy allowance is capped', function () {
    $service = new GeofenceService;

    expect($service->effectiveDistanceMeters(250, 500))->toBe(220.0)
        ->and($service->effectiveDistanceMeters(80, 100))->toBe(50.0)
        ->and($service->effectiveDistanceMeters(80, null))->toBe(80.0);
});

test('evaluate prefers a location the position is inside', function () {
    $service = new GeofenceService;
    $near = new AttendanceLocation(['name' => 'Near', 'latitude' => 9.0, 'longitude' => 38.75, 'radius_meters' => 50]);
    $far = new AttendanceLocation(['name' => 'Far', 'latitude' => 9.01, 'longitude' => 38.75, 'radius_meters' => 2000]);

    $result = $service->evaluate(collect([$near, $far]), 9.0005, 38.75, 0);

    expect($result['inside'])->toBeTrue()
        ->and($result['location']->name)->toBe('Far');
});
