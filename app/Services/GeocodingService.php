<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GeocodingService
{
    public function reverse(float $lat, float $lng): ?array
    {
        // Cache key (round a bit so tiny coordinate changes don't spam the API)
        $cacheKey = 'revgeo:' . round($lat, 5) . ':' . round($lng, 5);

        return Cache::remember($cacheKey, 60 * 60, function () use ($lat, $lng) {
            $res = Http::retry(2, 200)
                ->timeout(8)
                ->withHeaders([
                    // Nominatim requires a User-Agent
                    'User-Agent' => 'MaltAlert/1.0 (student project)',
                ])
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'format' => 'jsonv2',
                    'lat' => $lat,
                    'lon' => $lng,
                    'zoom' => 18,
                    'addressdetails' => 1,
                ]);

            if (!$res->ok()) {
                return null;
            }

            $json = $res->json();
            $address = $json['address'] ?? [];

            return [
                'country_code' => $address['country_code'] ?? null,
                'road' => $address['road'] ?? ($address['pedestrian'] ?? null),
                'locality' => $address['town']
                    ?? $address['village']
                    ?? $address['city']
                    ?? $address['suburb']
                    ?? null,
                'display_name' => $json['display_name'] ?? null,
            ];
        });
    }
}
