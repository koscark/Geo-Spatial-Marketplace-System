<?php
// ============================================================
// GMS System — Haversine Distance Calculation (Objective 2)
//
// Returns the great-circle distance in kilometres between two
// sets of geographical coordinates.
//
// Parameters:
//   $lat1, $lon1 — buyer coordinates (decimal degrees)
//   $lat2, $lon2 — listing coordinates (decimal degrees)
//
// Returns:
//   float — distance in km, rounded to 2 decimal places
// ============================================================

function calculateDistance(
    float $lat1,
    float $lon1,
    float $lat2,
    float $lon2
): float {
    $earthRadiusKm = 6371;

    $deltaLat = deg2rad($lat2 - $lat1);
    $deltaLon = deg2rad($lon2 - $lon1);

    $lat1Rad = deg2rad($lat1);
    $lat2Rad = deg2rad($lat2);

    $a = sin($deltaLat / 2) * sin($deltaLat / 2)
       + cos($lat1Rad) * cos($lat2Rad)
       * sin($deltaLon / 2) * sin($deltaLon / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    return round($earthRadiusKm * $c, 2);
}