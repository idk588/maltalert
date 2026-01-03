<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GeocodeController extends Controller
{
    public function search(Request $request)
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:3', 'max:120'],
        ]);

        $q = trim($validated['q']);

        // Cache to avoid spamming the API
        $cacheKey = 'geocode:' . md5(mb_strtolower($q));

        $result = Cache::remember($cacheKey, now()->addHours(6), function () use ($q) {
            $res = Http::timeout(8)
                ->withHeaders([
                    // Nominatim requires a User-Agent identifying your app
                    'User-Agent' => 'MaltAlert/1.0 (student project)',
                    'Accept-Language' => 'en',
                ])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $q,
                    'format' => 'json',
                    'limit' => 1,
                    'addressdetails' => 1,
                    // You can bias towards Malta to improve results
                    'countrycodes' => 'mt',
                ]);

            if (!$res->ok()) {
                return null;
            }

            $data = $res->json();

            if (!is_array($data) || count($data) === 0) {
                return null;
            }

            $top = $data[0];

            return [
                'display_name' => $top['display_name'] ?? $q,
                'lat' => isset($top['lat']) ? (float) $top['lat'] : null,
                'lng' => isset($top['lon']) ? (float) $top['lon'] : null,
            ];
        });

        if (!$result || !$result['lat'] || !$result['lng']) {
            return response()->json(['message' => 'Address not found. Try adding a locality.'], 404);
        }

        return response()->json($result);
    }
}
