<?php

namespace App\Http\Controllers;

use App\Services\WorkingDays\HolidayProvider;
use App\Services\WorkingDays\WorkingDaysCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

class WorkingDaysController extends Controller
{
    public function index(Request $request)
    {
        $canonical = route('tools.working-days-calculator');
        $site = config('app.name', 'TopicTrail');
        $allowedCountryCodes = array_column(HolidayCalendarController::supportedCountries(), 'code');
        $requestedCountry = strtoupper((string) $request->query('country', 'US'));

        return view('tools.working-days-calculator', [
            'pageTitle' => 'Working Days Calculator',
            'defaultCountry' => in_array($requestedCountry, $allowedCountryCodes, true) ? $requestedCountry : 'US',
            'holidayCountries' => HolidayCalendarController::supportedCountries(),
            'holidayYear' => now()->year,
            'seo' => [
                'title' => 'Working Days Calculator – Free Business Days Calculator | '.$site,
                'description' => 'Calculate working days between two dates, excluding weekends and public holidays. Add or subtract business days with our free online tool.',
                'canonical' => $canonical,
                'schema' => [
                    [
                        '@context' => 'https://schema.org',
                        '@type' => 'BreadcrumbList',
                        'itemListElement' => [
                            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Tools', 'item' => route('tools.converter')],
                            ['@type' => 'ListItem', 'position' => 3, 'name' => 'Working Days Calculator', 'item' => $canonical],
                        ],
                    ],
                    [
                        '@context' => 'https://schema.org',
                        '@type' => 'WebApplication',
                        'name' => 'Working Days Calculator – '.$site,
                        'applicationCategory' => 'UtilitiesApplication',
                        'operatingSystem' => 'All',
                        'url' => $canonical,
                        'description' => 'Calculate working days between dates or add and subtract business days.',
                        'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
                    ],
                    [
                        '@context' => 'https://schema.org',
                        '@type' => 'FAQPage',
                        'mainEntity' => [
                            [
                                '@type' => 'Question',
                                'name' => 'Are start and end dates included?',
                                'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'For a date range, both dates are included by default and can be toggled. When adding or subtracting days, the start date is excluded by default.'],
                            ],
                            [
                                '@type' => 'Question',
                                'name' => 'Which holidays are excluded?',
                                'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'National and regional public or bank holidays are supplied by Nager.Date where available. Dates without reliable provider data are not treated as verified holidays.'],
                            ],
                            [
                                '@type' => 'Question',
                                'name' => 'Can I choose a different weekend?',
                                'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Yes. Select any days of the week as non-working days; Saturday and Sunday are selected by default.'],
                            ],
                        ],
                    ],
                ],
            ],
        ]);
    }

    public function countries(HolidayProvider $provider): JsonResponse
    {
        $result = $provider->countries();

        return response()->json([
            'success' => true,
            'data' => $result['data'],
            'warning' => $result['stale'] || ! $result['available']
                ? 'Country list may be out of date.'
                : null,
        ]);
    }

    public function regions(string $country, Request $request, HolidayProvider $provider): JsonResponse
    {
        $year = (int) $request->query('year', now()->year);
        if (! $this->validCountryYear($country, $year)) {
            return response()->json(['success' => false, 'message' => 'Country or year is invalid.'], 422);
        }

        $result = $provider->publicHolidays($country, $year);

        return response()->json([
            'success' => true,
            'data' => $result['regions'],
            'warning' => $this->holidayWarning($result),
        ]);
    }

    public function holidays(string $country, int $year, Request $request, HolidayProvider $provider): JsonResponse
    {
        if (! $this->validCountryYear($country, $year)) {
            return response()->json(['success' => false, 'message' => 'Country or year is invalid.'], 422);
        }

        $region = $request->query('region');
        if ($region !== null && (! is_string($region) || ! preg_match('/^[A-Z]{2}-[A-Z0-9-]{1,6}$/', $region))) {
            return response()->json(['success' => false, 'message' => 'Region is invalid.'], 422);
        }

        $result = $provider->publicHolidays($country, $year, $region);

        return response()->json([
            'success' => true,
            'data' => $result['holidays'],
            'regions' => $result['regions'],
            'warning' => $this->holidayWarning($result),
        ]);
    }

    public function calculate(Request $request, HolidayProvider $provider, WorkingDaysCalculator $calculator): JsonResponse
    {
        return $this->runCalculation('between', $request, $provider, $calculator);
    }

    public function add(Request $request, HolidayProvider $provider, WorkingDaysCalculator $calculator): JsonResponse
    {
        return $this->runCalculation('add', $request, $provider, $calculator);
    }

    public function subtract(Request $request, HolidayProvider $provider, WorkingDaysCalculator $calculator): JsonResponse
    {
        return $this->runCalculation('subtract', $request, $provider, $calculator);
    }

    private function runCalculation(
        string $operation,
        Request $request,
        HolidayProvider $provider,
        WorkingDaysCalculator $calculator,
    ): JsonResponse {
        $rules = [
            'start_date' => ['required', 'date_format:Y-m-d'],
            'country' => ['required', 'string', 'regex:/^[A-Za-z]{2}$/'],
            'region' => ['nullable', 'string', 'regex:/^[A-Za-z]{2}-[A-Za-z0-9-]{1,6}$/'],
            'weekends' => ['required', 'array', 'min:1', 'max:6'],
            'weekends.*' => ['required', 'integer', 'between:1,7', 'distinct'],
            'include_start_date' => ['sometimes', 'boolean'],
            'exclude_public_holidays' => ['sometimes', 'boolean'],
            'custom_holidays' => ['nullable', 'string', 'max:2000'],
        ];

        if ($operation === 'between') {
            $rules['end_date'] = ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'];
            $rules['include_end_date'] = ['sometimes', 'boolean'];
        } else {
            $rules['days'] = ['required', 'integer', 'between:0,1000'];
        }

        $validator = Validator::make($request->all(), $rules);
        $customInput = $request->input('custom_holidays', '');
        $customHolidays = $this->customHolidayDates(is_string($customInput) ? $customInput : '', $validator);
        $input = $request->all();
        $validator->after(function ($validator) use ($input, $operation) {
            if ($operation === 'between' && isset($input['start_date'], $input['end_date'])
                && $this->validDate($input['start_date'])
                && $this->validDate($input['end_date'])) {
                $start = CarbonImmutable::createFromFormat('!Y-m-d', $input['start_date']);
                $end = CarbonImmutable::createFromFormat('!Y-m-d', $input['end_date']);
                if ($start && $end && abs($end->diffInDays($start)) > 3660) {
                    $validator->errors()->add('end_date', 'Choose a date range of 10 years or less.');
                }
            }
        });
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        $country = strtoupper($data['country']);
        $region = isset($data['region']) && $data['region'] !== '' ? strtoupper($data['region']) : null;
        $weekends = array_map('intval', $data['weekends']);
        $includeHolidays = filter_var($data['exclude_public_holidays'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $warnings = [];
        $holidayRecordsForYear = function (int $year) use ($provider, $country, $region, $includeHolidays, &$warnings): array {
            if (! $includeHolidays) {
                return [];
            }

            $calendar = $provider->publicHolidays($country, $year, $region);
            $warning = $this->holidayWarning($calendar);
            if ($warning && ! in_array($warning, $warnings, true)) {
                $warnings[] = $warning;
            }

            return $calendar['holidays'];
        };

        try {
            if ($operation === 'between') {
                $start = CarbonImmutable::createFromFormat('!Y-m-d', $data['start_date']);
                $end = CarbonImmutable::createFromFormat('!Y-m-d', $data['end_date']);
                $holidayRecords = [];
                for ($year = $start->year; $year <= $end->year; $year++) {
                    $holidayRecords = array_merge($holidayRecords, $holidayRecordsForYear($year));
                }
                $holidayRecords = array_merge($holidayRecords, $customHolidays);
                $result = $calculator->calculate(
                    $data['start_date'],
                    $data['end_date'],
                    $weekends,
                    $holidayRecords,
                    filter_var($data['include_start_date'] ?? true, FILTER_VALIDATE_BOOLEAN),
                    filter_var($data['include_end_date'] ?? true, FILTER_VALIDATE_BOOLEAN),
                );
            } else {
                $result = $calculator->shift(
                    $data['start_date'],
                    (int) $data['days'],
                    $operation === 'add' ? 1 : -1,
                    $weekends,
                    function (int $year) use ($holidayRecordsForYear, $customHolidays): array {
                        return array_merge(
                            $holidayRecordsForYear($year),
                            array_filter($customHolidays, fn (array $holiday) => (int) substr($holiday['date'], 0, 4) === $year),
                        );
                    },
                    filter_var($data['include_start_date'] ?? false, FILTER_VALIDATE_BOOLEAN),
                );
            }
        } catch (InvalidArgumentException $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage()], 422);
        }

        $result['country'] = $country;
        $result['region'] = $region;
        $result['warnings'] = $warnings;
        $result['holiday_data_available'] = $warnings === [];

        return response()->json(['success' => true, 'data' => $result]);
    }

    private function customHolidayDates(string $input, $validator): array
    {
        $dates = [];
        foreach (preg_split('/[\r\n,]+/', $input) ?: [] as $value) {
            $date = trim($value);
            if ($date === '') {
                continue;
            }
            if (! $this->validDate($date)
                || CarbonImmutable::createFromFormat('!Y-m-d', $date)?->toDateString() !== $date) {
                $validator->errors()->add('custom_holidays', 'Custom holidays must use valid YYYY-MM-DD dates.');

                continue;
            }
            $dates[$date] = ['date' => $date, 'name' => 'Custom holiday', 'estimated' => false];
        }
        if (count($dates) > 50) {
            $validator->errors()->add('custom_holidays', 'Enter no more than 50 custom holidays.');
        }

        return array_values($dates);
    }

    private function validCountryYear(string $country, int $year): bool
    {
        return (bool) preg_match('/^[A-Za-z]{2}$/', $country) && $year >= 1900 && $year <= 2100;
    }

    private function validDate(mixed $value): bool
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts)) {
            return false;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    private function holidayWarning(array $calendar): ?string
    {
        if (! $calendar['available']) {
            return 'Public holiday data is unavailable for this country and year. Public holidays were not verified, so the result may not be exact.';
        }
        if ($calendar['stale']) {
            return 'Using cached public holiday data because the provider is unavailable. Verify dates with an official source.';
        }

        return null;
    }
}
