<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class ExternalDataService
{
    public function geocode(string $query): array
    {
        try {
            $response = Http::timeout((int) config('cargotrace.http_timeout', 8))
                ->withHeaders(['User-Agent' => 'CargoTrace-UAS/1.0'])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $query,
                    'format' => 'json',
                    'limit' => 5,
                    'addressdetails' => 1,
                ]);

            if (!$response->successful()) return ['ok' => false, 'message' => 'Geocoding service unavailable.', 'data' => []];
            $results = $response->json();
            if (! is_array($results)) {
                return ['ok' => false, 'message' => 'Geocoding service returned an invalid response.', 'data' => []];
            }
            $results = array_values(array_filter($results, 'is_array'));
            return ['ok' => true, 'message' => $results ? null : 'No matching locations found.', 'data' => $results];
        } catch (ConnectionException) {
            return ['ok' => false, 'message' => 'Geocoding request timed out.', 'data' => []];
        }
    }

    public function weather(float $latitude, float $longitude): array
    {
        try {
            $response = Http::timeout((int) config('cargotrace.http_timeout', 8))
                ->get('https://api.open-meteo.com/v1/forecast', [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current' => 'temperature_2m,weather_code',
                ]);

            if (!$response->successful()) return ['ok' => false, 'message' => 'Weather service unavailable.', 'data' => null];
            $weather = $response->json();
            if (!is_array($weather) || !isset($weather['current']) || !is_array($weather['current'])) {
                return ['ok' => false, 'message' => 'Weather service returned no current conditions.', 'data' => null];
            }
            return ['ok' => true, 'data' => $weather];
        } catch (ConnectionException) {
            return ['ok' => false, 'message' => 'Weather request timed out.', 'data' => null];
        }
    }
}
