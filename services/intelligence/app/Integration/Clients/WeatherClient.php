<?php

namespace App\Integration\Clients;

use App\Enums\WeatherCode;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WeatherClient
{
    public function current(float $lat, float $lon): array
    {
        [$lat, $lon] = [round($lat, 2), round($lon, 2)];

        $weather = Cache::remember(
            "weather:current:{$lat},{$lon}",
            Carbon::now()->addMinutes(config('services.weather.weather_minutes')),
            fn () => $this->fetchCurrent($lat, $lon),
        );

        // The city has its own cache, so a failed lookup is not kept inside the weather's 30 minutes.
        return array_merge($weather, ['city' => $this->city($lat, $lon)]);
    }

    private function fetchCurrent(float $lat, float $lon): array
    {
        $current = $this->get('Open-Meteo', config('services.weather.open_meteo_url').'/forecast', [
            'latitude' => $lat,
            'longitude' => $lon,
            'current' => 'temperature_2m,weather_code',
        ])->json('current');

        $condition = is_numeric($current['weather_code'] ?? null) ? WeatherCode::tryFrom((int) $current['weather_code']) : null;

        if ($condition === null || ! is_numeric($current['temperature_2m'] ?? null)) {
            throw $this->unavailable('Open-Meteo', null, 'unexpected answer');
        }

        return [
            'icon_code' => $condition->value,
            'phrase' => $condition->phrase(),
            'temp' => (float) $current['temperature_2m'],
        ];
    }

    /**
     * The city is only a label: when Nominatim fails, the weather still answers, with no city. The failure is logged
     * (in get()) and not cached, so the next call asks again; a place that has no name is cached like a city.
     */
    private function city(float $lat, float $lon): ?string
    {
        $key = "weather:city:{$lat},{$lon}";
        $cached = Cache::get($key);

        if (is_array($cached)) {
            return $cached['name'];
        }

        try {
            $name = $this->fetchCity($lat, $lon);
        } catch (WeatherUnavailable) {
            return null;
        }

        Cache::put($key, ['name' => $name], Carbon::now()->addDays(config('services.weather.city_days')));

        return $name;
    }

    private function fetchCity(float $lat, float $lon): ?string
    {
        $address = $this->get('Nominatim', config('services.weather.nominatim_url').'/reverse', [
            'format' => 'jsonv2',
            'lat' => $lat,
            'lon' => $lon,
            'zoom' => 10,
            'accept-language' => 'en',
        ])->json('address');

        foreach (['city', 'town', 'village', 'municipality'] as $field) {
            $name = is_array($address) ? ($address[$field] ?? null) : null;

            if (is_string($name) && trim($name) !== '') {
                return trim($name);
            }
        }

        return null;
    }

    private function get(string $api, string $url, array $query): Response
    {
        try {
            $response = Http::withUserAgent(config('services.weather.user_agent'))
                ->acceptJson()
                ->timeout(config('services.weather.timeout'))
                ->get($url, $query);
        } catch (ConnectionException $e) {
            throw $this->unavailable($api, null, $e->getMessage());
        }

        if (! $response->successful()) {
            throw $this->unavailable($api, $response, $response->json('reason') ?? $response->json('error'));
        }

        return $response;
    }

    private function unavailable(string $api, ?Response $response, mixed $error): WeatherUnavailable
    {
        Log::warning("{$api} weather request failed", [
            'status' => $response?->status(),
            'error' => is_string($error) ? $error : null,
        ]);

        return new WeatherUnavailable();
    }
}
