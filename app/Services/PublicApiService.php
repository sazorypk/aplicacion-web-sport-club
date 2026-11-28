<?php

namespace App\Services;

use App\Models\Sede;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PublicApiService
{
    private const API_COLOMBIA_BASE_URL = 'https://api-colombia.com/api/v1';

    private const OPEN_METEO_BASE_URL = 'https://api.open-meteo.com/v1/forecast';

    /**
     * Approximate coordinates for Sport Club locations in Antioquia, Colombia.
     *
     * @var array<string, array{latitude: float, longitude: float, city: string}>
     */
    private const SEDE_COORDINATES = [
        'Sede Norte' => ['latitude' => 6.3373, 'longitude' => -75.5579, 'city' => 'Bello, Antioquia'],
        'Sede Sur' => ['latitude' => 6.1759, 'longitude' => -75.5917, 'city' => 'Envigado, Antioquia'],
    ];

    /**
     * Fetch Colombian departments from API Colombia with cache and resilient error handling.
     *
     * @return array{available: bool, source: string, message: string|null, data: array<int, array<string, mixed>>}
     */
    public function getColombianDepartments(): array
    {
        $cacheKey = 'public_api.colombia.departments';
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return [
                'available' => true,
                'source' => 'api-colombia.com (cache)',
                'message' => null,
                'data' => $cached,
            ];
        }

        try {
            $response = Http::baseUrl(self::API_COLOMBIA_BASE_URL)
                ->acceptJson()
                ->timeout(5)
                ->retry(2, 200)
                ->get('/Department');

            $response->throw();

            $departments = collect($response->json())
                ->map(fn (array $department): array => [
                    'id' => $department['id'] ?? null,
                    'name' => $department['name'] ?? null,
                    'municipalities' => $department['municipalities'] ?? null,
                    'population' => $department['population'] ?? null,
                ])
                ->sortBy('name')
                ->values()
                ->all();

            Cache::put($cacheKey, $departments, now()->addHours(12));

            return [
                'available' => true,
                'source' => 'api-colombia.com',
                'message' => null,
                'data' => $departments,
            ];
        } catch (Throwable $exception) {
            $this->reportFailure('api-colombia', $exception);

            return [
                'available' => false,
                'source' => 'api-colombia.com',
                'message' => 'No fue posible consultar los departamentos en este momento. Intenta más tarde.',
                'data' => [],
            ];
        }
    }

    /**
     * Fetch current weather for a Sport Club sede from Open-Meteo with cache and resilient error handling.
     *
     * @return array{available: bool, source: string, message: string|null, sede: array<string, mixed>, weather: array<string, mixed>|null}
     */
    public function getWeatherForSede(Sede $sede): array
    {
        $coordinates = self::SEDE_COORDINATES[$sede->name] ?? [
            'latitude' => 6.2442,
            'longitude' => -75.5812,
            'city' => 'Área Metropolitana del Valle de Aburrá',
        ];

        $cacheKey = "public_api.open_meteo.sede.{$sede->id}";
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return [
                'available' => true,
                'source' => 'open-meteo.com (cache)',
                'message' => null,
                'sede' => [
                    'id' => $sede->id,
                    'name' => $sede->name,
                    'city' => $coordinates['city'],
                    'latitude' => $coordinates['latitude'],
                    'longitude' => $coordinates['longitude'],
                ],
                'weather' => $cached,
            ];
        }

        try {
            $response = Http::acceptJson()
                ->timeout(5)
                ->retry(2, 200)
                ->get(self::OPEN_METEO_BASE_URL, [
                    'latitude' => $coordinates['latitude'],
                    'longitude' => $coordinates['longitude'],
                    'current' => 'temperature_2m,relative_humidity_2m,precipitation,wind_speed_10m,weather_code',
                    'timezone' => 'America/Bogota',
                ]);

            $response->throw();

            $current = $response->json('current', []);
            $precipitation = (float) ($current['precipitation'] ?? 0);

            $weather = [
                'time' => $current['time'] ?? null,
                'temperature_c' => $current['temperature_2m'] ?? null,
                'humidity_percent' => $current['relative_humidity_2m'] ?? null,
                'precipitation_mm' => $precipitation,
                'wind_speed_kmh' => $current['wind_speed_10m'] ?? null,
                'weather_code' => $current['weather_code'] ?? null,
                'outdoor_suitable' => $precipitation < 1.0,
            ];

            Cache::put($cacheKey, $weather, now()->addMinutes(30));

            return [
                'available' => true,
                'source' => 'open-meteo.com',
                'message' => null,
                'sede' => [
                    'id' => $sede->id,
                    'name' => $sede->name,
                    'city' => $coordinates['city'],
                    'latitude' => $coordinates['latitude'],
                    'longitude' => $coordinates['longitude'],
                ],
                'weather' => $weather,
            ];
        } catch (Throwable $exception) {
            $this->reportFailure('open-meteo', $exception, ['sede_id' => $sede->id]);

            return [
                'available' => false,
                'source' => 'open-meteo.com',
                'message' => 'El servicio meteorológico no está disponible temporalmente.',
                'sede' => [
                    'id' => $sede->id,
                    'name' => $sede->name,
                    'city' => $coordinates['city'],
                    'latitude' => $coordinates['latitude'],
                    'longitude' => $coordinates['longitude'],
                ],
                'weather' => null,
            ];
        }
    }

    /**
     * Log and report external service errors without crashing the API response.
     *
     * @param  array<string, mixed>  $context
     */
    private function reportFailure(string $provider, Throwable $exception, array $context = []): void
    {
        Log::error("Error al consultar API pública [{$provider}]: {$exception->getMessage()}", [
            'provider' => $provider,
            'exception' => $exception::class,
            ...$context,
        ]);

        if (app()->bound('sentry')) {
            \Sentry\captureException($exception);
        }
    }
}
