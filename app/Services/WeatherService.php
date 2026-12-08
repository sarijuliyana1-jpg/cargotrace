<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Current weather plus a 5-day forecast at a coordinate (Open-Meteo, no API key needed).
 * Weather is shown as CONTEXT only; it is never used as a prediction of delay.
 */
class WeatherService
{
    public function current(float $lat, float $lon): array
    {
        $cfg = config('cargotrace.weather');
        $key = sprintf('weather:v2:%.2f:%.2f', $lat, $lon);

        if ($cached = Cache::get($key)) {
            return $cached;
        }

        try {
            $params = [
                'latitude' => $lat, 'longitude' => $lon,
                'current' => 'temperature_2m,precipitation,wind_speed_10m,weather_code',
                'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max',
                'forecast_days' => 5,
                'timezone' => 'auto',
            ];
            if ($cfg['api_key']) $params['apikey'] = $cfg['api_key'];

            $response = Http::timeout($cfg['timeout'])->acceptJson()->get($cfg['url'], $params);
        } catch (\Throwable $e) {
            Log::warning('WEATHER_DEBUG exception: ' . $e->getMessage(), ['url' => $cfg['url'] ?? null]);
            report($e);
            return $this->failure('The weather service did not respond in time. Please try again later.', 503);
        }

        if (!$response->successful()) {
            Log::warning('WEATHER_DEBUG provider status ' . $response->status(), [
                'url' => $cfg['url'] ?? null,
                'body' => substr($response->body(), 0, 300),
            ]);
            return $this->failure('The weather provider returned an error.', 502);
        }

        $current = $response->json('current');
        if (empty($current) || !isset($current['temperature_2m'])) {
            Log::warning('WEATHER_DEBUG no current data', ['body' => substr($response->body(), 0, 300)]);
            return $this->failure('No weather data is available for this location.', 404);
        }

        $result = [
            'available' => true,
            'status' => 200,
            'data' => [
                'temperature_c' => $current['temperature_2m'],
                'precipitation_mm' => $current['precipitation'] ?? null,
                'wind_kmh' => $current['wind_speed_10m'] ?? null,
                'observed_at' => $current['time'] ?? null,
                'condition' => $this->describe($current['weather_code'] ?? null),
                'icon' => $this->icon($current['weather_code'] ?? null),
                'forecast' => $this->forecast($response->json('daily')),
            ],
            'disclaimer' => __('Informational only. Weather is not a prediction of shipment delay.'),
        ];

        Cache::put($key, $result, now()->addMinutes(10));

        return $result;
    }

    /** Daily rows for the forecast strip; an empty list when the provider sent no daily block. */
    private function forecast(?array $daily): array
    {
        if (empty($daily['time'])) {
            return [];
        }

        return collect($daily['time'])->map(fn ($date, $i) => [
            'date' => $date,
            'condition' => $this->describe($daily['weather_code'][$i] ?? null),
            'icon' => $this->icon($daily['weather_code'][$i] ?? null),
            'max_c' => $daily['temperature_2m_max'][$i] ?? null,
            'min_c' => $daily['temperature_2m_min'][$i] ?? null,
            'rain_mm' => $daily['precipitation_sum'][$i] ?? null,
            'rain_chance' => $daily['precipitation_probability_max'][$i] ?? null,
        ])->all();
    }

    /** WMO weather interpretation codes grouped into a few readable conditions. */
    private function icon(?int $code): string
    {
        return match (true) {
            $code === null => 'cloud',
            $code === 0 => 'sun',
            $code <= 2 => 'partly',
            $code === 3 => 'cloud',
            in_array($code, [45, 48], true) => 'fog',
            $code >= 95 => 'storm',
            in_array($code, [71, 73, 75, 77, 85, 86], true) => 'snow',
            default => 'rain',
        };
    }

    private function describe(?int $code): string
    {
        return __(match ($this->icon($code)) {
            'sun' => 'Clear sky',
            'partly' => 'Partly cloudy',
            'cloud' => 'Cloudy',
            'fog' => 'Fog',
            'storm' => 'Thunderstorm',
            'snow' => 'Snow',
            default => 'Rain',
        });
    }

    private function failure(string $message, int $status): array
    {
        return ['available' => false, 'status' => $status, 'message' => $message];
    }
}