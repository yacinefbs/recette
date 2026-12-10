<?php

namespace App\Services\WorkingDays;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class NagerDateHolidayProvider implements HolidayProvider
{
    private const FALLBACK_COUNTRIES = [
        ['countryCode' => 'US', 'name' => 'United States'],
        ['countryCode' => 'GB', 'name' => 'United Kingdom'],
        ['countryCode' => 'CA', 'name' => 'Canada'],
        ['countryCode' => 'AU', 'name' => 'Australia'],
        ['countryCode' => 'MA', 'name' => 'Morocco'],
        ['countryCode' => 'FR', 'name' => 'France'],
        ['countryCode' => 'DE', 'name' => 'Germany'],
    ];

    public function countries(): array
    {
        return $this->cachedRequest('countries', '/AvailableCountries', 90 * 86400, 365 * 86400, self::FALLBACK_COUNTRIES);
    }

    public function calendar(string $country, int $year): array
    {
        $country = strtoupper($country);
        $cacheKey = "working-days.holidays.{$country}.{$year}";
        $response = $this->cachedRequest(
            $cacheKey,
            "/PublicHolidays/{$year}/{$country}",
            30 * 86400,
            365 * 86400,
            [],
        );

        return [
            'available' => $response['available'],
            'stale' => $response['stale'],
            'holidays' => $response['data'],
        ];
    }

    public function publicHolidays(string $country, int $year, ?string $region = null): array
    {
        $calendar = $this->calendar($country, $year);
        $regions = [];
        $holidays = [];

        foreach ($calendar['holidays'] as $holiday) {
            foreach ($holiday['counties'] ?? [] as $county) {
                $regions[$county] = $county;
            }

            $publicTypes = array_intersect($holiday['types'] ?? [], ['Public', 'Bank']);
            if ($publicTypes === []) {
                continue;
            }

            $countyCodes = $holiday['counties'] ?? [];
            $isGlobal = (bool) ($holiday['global'] ?? ($countyCodes === []));
            if ($region && ! $isGlobal && ! in_array($region, $countyCodes, true)) {
                continue;
            }
            if (! $region && ! $isGlobal) {
                continue;
            }

            if (! isset($holiday['date'], $holiday['name'])) {
                continue;
            }

            $holidays[] = [
                'date' => $holiday['date'],
                'name' => $holiday['name'],
                'local_name' => $holiday['localName'] ?? $holiday['name'],
                'estimated' => in_array('Optional', $holiday['types'] ?? [], true),
            ];
        }

        return [
            'available' => $calendar['available'],
            'stale' => $calendar['stale'],
            'holidays' => $holidays,
            'regions' => array_values($regions),
        ];
    }

    private function cachedRequest(string $key, string $path, int $freshTtl, int $staleTtl, array $fallback): array
    {
        $freshKey = "working-days.cache.{$key}";
        $staleKey = "working-days.stale.{$key}";
        $cached = Cache::get($freshKey);
        if (is_array($cached)) {
            return ['available' => true, 'stale' => false, 'data' => $cached];
        }

        try {
            $baseUrl = rtrim((string) config('services.working_days.base_url'), '/');
            $response = Http::acceptJson()
                ->timeout((int) config('services.working_days.timeout', 10))
                ->get($baseUrl.$path)
                ->throw()
                ->json();

            if (! is_array($response) || ! array_is_list($response)) {
                throw new \UnexpectedValueException('The holiday provider returned an unexpected response.');
            }

            Cache::put($freshKey, $response, $freshTtl);
            Cache::put($staleKey, $response, $staleTtl);

            return ['available' => true, 'stale' => false, 'data' => $response];
        } catch (Throwable $exception) {
            Log::warning('Working days holiday provider request failed.', [
                'provider' => 'Nager.Date',
                'path' => $path,
                'error' => $exception->getMessage(),
            ]);

            $stale = Cache::get($staleKey);
            if (is_array($stale)) {
                return ['available' => true, 'stale' => true, 'data' => $stale];
            }

            return ['available' => false, 'stale' => false, 'data' => $fallback];
        }
    }
}
