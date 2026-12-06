<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/** Address -> coordinates using OpenStreetMap Nominatim (no API key; a User-Agent is required by its policy). */
class GeocodingService
{
    public function search(string $query): array
    {
        $cfg = config('cargotrace.geocoding');

        try {
            $response = Http::timeout($cfg['timeout'])
                ->withHeaders(['User-Agent' => $cfg['user_agent']])
                ->acceptJson()
                ->get($cfg['url'], ['q' => $query, 'format' => 'json', 'limit' => 5]);
        } catch (\Throwable $e) {
            report($e);
            return ['available' => false, 'status' => 503, 'message' => __('The geocoding service did not respond in time.'), 'results' => []];
        }

        if (!$response->successful()) {
            return ['available' => false, 'status' => 502, 'message' => __('The geocoding provider returned an error.'), 'results' => []];
        }

        $results = collect($response->json() ?? [])
            ->filter(fn ($r) => isset($r['lat'], $r['lon']))
            ->map(fn ($r) => [
                'display_name' => $r['display_name'] ?? $query,
                'latitude' => round((float) $r['lat'], 7),
                'longitude' => round((float) $r['lon'], 7),
            ])->values()->all();

        if (!$results) {
            return ['available' => true, 'status' => 404, 'message' => __('No coordinates were found for this place.'), 'results' => []];
        }

        return ['available' => true, 'status' => 200, 'results' => $results];
    }
}
