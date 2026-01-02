<?php

namespace App\Services;

use App\Models\Report;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class RouteService
{
    /**
     * Choose the safest OSRM alternative route by counting active reports near the route.
     * Returns: best route geojson + distance + duration + risk score + alternatives summary.
     */
    public function bestRouteAvoidingReports(float $startLat, float $startLng, float $destLat, float $destLng): ?array
    {
        $routes = $this->osrmAlternatives($startLat, $startLng, $destLat, $destLng);
        if (!$routes || empty($routes['routes'])) return null;

        // Get active reports once
        $reports = Report::query()
            ->where('status', 'active')
            ->get(['id','lat','lng','severity']);

        $scored = [];
        foreach ($routes['routes'] as $i => $route) {
            $coords = $route['geometry']['coordinates'] ?? null; // [ [lng,lat], ... ]
            if (!$coords) continue;

            $risk = $this->routeRiskScore($coords, $reports, 0.20); // 0.20km = 200m
            $scored[] = [
                'index' => $i,
                'distance_m' => $route['distance'] ?? 0,
                'duration_s' => $route['duration'] ?? 0,
                'risk' => $risk,
                'geometry' => $route['geometry'],
            ];
        }

        if (empty($scored)) return null;

        // Sort by risk ASC, then duration ASC
        usort($scored, function ($a, $b) {
            if ($a['risk'] === $b['risk']) return $a['duration_s'] <=> $b['duration_s'];
            return $a['risk'] <=> $b['risk'];
        });

        $best = $scored[0];

        return [
            'best' => [
                'risk' => $best['risk'],
                'distance_m' => $best['distance_m'],
                'duration_s' => $best['duration_s'],
                'geometry' => $best['geometry'],
            ],
            'alternatives' => array_map(fn($r) => [
                'risk' => $r['risk'],
                'distance_m' => $r['distance_m'],
                'duration_s' => $r['duration_s'],
            ], $scored),
        ];
    }

    /**
     * Calls OSRM public server (external API) with alternatives enabled.
     */
    private function osrmAlternatives(float $startLat, float $startLng, float $destLat, float $destLng): ?array
    {
        // OSRM expects lon,lat
        $start = $startLng . ',' . $startLat;
        $dest  = $destLng . ',' . $destLat;

        $cacheKey = 'osrm:' . md5($start . '->' . $dest);

        return Cache::remember($cacheKey, 60, function () use ($start, $dest) {
            $url = "https://router.project-osrm.org/route/v1/driving/{$start};{$dest}";

            $res = Http::retry(2, 200)
                ->timeout(10)
                ->get($url, [
                    'overview' => 'full',
                    'geometries' => 'geojson',
                    'alternatives' => 'true',
                    'steps' => 'false',
                ]);

            if (!$res->ok()) return null;
            return $res->json();
        });
    }

    /**
     * Risk scoring: count "near misses" between route points and active reports.
     * - coords: array of [lng,lat]
     * - radiusKm: how close (km) a report must be to count
     * Severity weighting: low=1, medium=2, high=3
     */
    private function routeRiskScore(array $coords, $reports, float $radiusKm): int
    {
        $score = 0;

        // Sample every Nth point to keep it fast (route might have thousands of points)
        $step = max(1, (int) floor(count($coords) / 120)); // ~120 checks max

        for ($i = 0; $i < count($coords); $i += $step) {
            [$lng, $lat] = $coords[$i];

            foreach ($reports as $rep) {
                $d = $this->haversineKm($lat, $lng, (float)$rep->lat, (float)$rep->lng);
                if ($d <= $radiusKm) {
                    $score += match ($rep->severity) {
                        'high' => 3,
                        'medium' => 2,
                        default => 1,
                    };
                }
            }
        }

        return $score;
    }

    private function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $R = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat/2) * sin($dLat/2)
           + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
           * sin($dLon/2) * sin($dLon/2);

        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        return $R * $c;
    }
}
