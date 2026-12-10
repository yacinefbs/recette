<?php

namespace App\Http\Controllers;

use App\Services\WorkingDays\HolidayProvider;
use App\Services\WorkingDays\WorkingDaysCalculator;
use Carbon\CarbonImmutable;
use Symfony\Component\HttpKernel\Exception\HttpException;

class HolidayCalendarController extends Controller
{
    private const COUNTRIES = [
        'usa' => ['code' => 'US', 'name' => 'United States'],
        'uk' => ['code' => 'GB', 'name' => 'United Kingdom'],
        'canada' => ['code' => 'CA', 'name' => 'Canada'],
        'australia' => ['code' => 'AU', 'name' => 'Australia'],
        'morocco' => ['code' => 'MA', 'name' => 'Morocco'],
        'france' => ['code' => 'FR', 'name' => 'France'],
        'germany' => ['code' => 'DE', 'name' => 'Germany'],
    ];

    public function show(
        string $country,
        int $year,
        HolidayProvider $provider,
        WorkingDaysCalculator $calculator,
    ) {
        $country = strtolower($country);
        abort_unless(isset(self::COUNTRIES[$country]) && $year >= 1900 && $year <= 2100, 404);

        $countryInfo = self::COUNTRIES[$country];
        $calendar = $provider->publicHolidays($countryInfo['code'], $year);
        if (! $calendar['available']) {
            throw new HttpException(503, 'This holiday calendar is temporarily unavailable.');
        }
        abort_if($calendar['holidays'] === [], 404);

        $yearEnd = CarbonImmutable::create($year, 12, 31);
        $holidays = array_map(function (array $holiday) use ($yearEnd, $calendar, $calculator): array {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $holiday['date']);
            $weekday = $date->format('l');
            $remaining = $date->lt($yearEnd)
                ? $calculator->calculate(
                    $date->addDay()->toDateString(),
                    $yearEnd->toDateString(),
                    [6, 7],
                    $calendar['holidays'],
                )['working_days']
                : 0;

            return $holiday + [
                'weekday' => $weekday,
                'working_days_remaining' => $remaining,
                'long_weekend' => in_array($date->dayOfWeekIso, [1, 5], true),
            ];
        }, $calendar['holidays']);

        $canonical = route('holidays.show', ['country' => $country, 'year' => $year]);
        $description = "See {$countryInfo['name']} public holidays in {$year}, including dates, weekdays and a calendar. Plan working days around national holidays.";

        return response()
            ->view('holidays.show', [
                'country' => $countryInfo,
                'year' => $year,
                'holidays' => $holidays,
                'stale' => $calendar['stale'],
                'seo' => [
                    'title' => "Public Holidays in {$countryInfo['name']} {$year} – Dates & Calendar | ".config('app.name', 'TopicTrail'),
                    'description' => $description,
                    'canonical' => $canonical,
                    'robots' => $calendar['stale'] ? 'noindex,follow' : 'index,follow,max-image-preview:large,max-snippet:-1',
                    'schema' => [
                        [
                            '@context' => 'https://schema.org',
                            '@type' => 'BreadcrumbList',
                            'itemListElement' => [
                                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Working Days Calculator', 'item' => route('tools.working-days-calculator')],
                                ['@type' => 'ListItem', 'position' => 3, 'name' => "Public Holidays in {$countryInfo['name']} {$year}", 'item' => $canonical],
                            ],
                        ],
                    ],
                ],
            ])
            ->header('Cache-Control', $calendar['stale'] ? 'no-store' : 'public, max-age=3600');
    }

    public static function supportedCountries(): array
    {
        return self::COUNTRIES;
    }
}
