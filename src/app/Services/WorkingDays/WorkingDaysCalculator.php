<?php

namespace App\Services\WorkingDays;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

class WorkingDaysCalculator
{
    public function calculate(
        string $startDate,
        string $endDate,
        array $weekendDays,
        array $holidays,
        bool $includeStartDate = true,
        bool $includeEndDate = true,
    ): array {
        $start = $this->date($startDate);
        $end = $this->date($endDate);

        if ($end->lt($start)) {
            throw new InvalidArgumentException('End date must be on or after start date.');
        }

        $holidayMap = $this->holidayMap($holidays);
        $calendarDays = 0;
        $weekendCount = 0;
        $holidayCount = 0;
        $workingDays = 0;
        $excludedHolidays = [];
        $calendarHolidays = [];
        $first = $includeStartDate ? $start : $start->addDay();
        $last = $includeEndDate ? $end : $end->subDay();

        for ($day = $first; $day->lte($last); $day = $day->addDay()) {
            $calendarDays++;
            $date = $day->toDateString();
            if (isset($holidayMap[$date])) {
                $calendarHolidays[] = $holidayMap[$date];
            }

            if (in_array($day->dayOfWeekIso, $weekendDays, true)) {
                $weekendCount++;
            } elseif (isset($holidayMap[$date])) {
                $holidayCount++;
                $excludedHolidays[] = $holidayMap[$date];
            } else {
                $workingDays++;
            }
        }

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'calendar_days' => $calendarDays,
            'working_days' => $workingDays,
            'weekend_days' => $weekendCount,
            'public_holidays' => $holidayCount,
            'holidays' => $excludedHolidays,
            'calendar_holidays' => $calendarHolidays,
            'weekends' => array_values(array_unique($weekendDays)),
            'holiday_dates' => array_column($calendarHolidays, 'date'),
            'include_start_date' => $includeStartDate,
            'include_end_date' => $includeEndDate,
            'include_calendar_start_date' => $includeStartDate,
            'include_calendar_end_date' => $includeEndDate,
        ];
    }

    public function shift(
        string $startDate,
        int $days,
        int $direction,
        array $weekendDays,
        callable $holidaysForYear,
        bool $includeStartDate = false,
    ): array {
        if ($days < 0 || ! in_array($direction, [-1, 1], true)) {
            throw new InvalidArgumentException('Days must be non-negative and direction must be 1 or -1.');
        }

        $date = $this->date($startDate);
        $remaining = $days;
        $loadedYears = [];
        $holidayMaps = [];
        $isWorkingDay = function (CarbonImmutable $candidate) use ($weekendDays, $holidaysForYear, &$loadedYears, &$holidayMaps): bool {
            if (in_array($candidate->dayOfWeekIso, $weekendDays, true)) {
                return false;
            }

            $year = $candidate->year;
            if (! array_key_exists($year, $loadedYears)) {
                $loadedYears[$year] = true;
                $holidayMaps[$year] = $this->holidayMap($holidaysForYear($year));
            }

            return ! isset($holidayMaps[$year][$candidate->toDateString()]);
        };

        if ($includeStartDate && $remaining > 0 && $isWorkingDay($date)) {
            $remaining--;
        }

        for ($steps = 0; $remaining > 0 && $steps < 36600; $steps++) {
            $date = $date->addDays($direction);
            if ($isWorkingDay($date)) {
                $remaining--;
            }
        }

        if ($remaining > 0) {
            throw new InvalidArgumentException('Could not find a working date within the supported range.');
        }

        $targetDate = $date->toDateString();
        $allHolidays = [];
        foreach ($holidayMaps as $holidayMap) {
            $allHolidays = array_merge($allHolidays, array_values($holidayMap));
        }
        $lowerDate = $direction === 1 ? $startDate : $targetDate;
        $upperDate = $direction === 1 ? $targetDate : $startDate;
        $breakdown = $days === 0
            ? [
                'calendar_days' => 0,
                'working_days' => 0,
                'weekend_days' => 0,
                'public_holidays' => 0,
                'holidays' => [],
                'calendar_holidays' => [],
            ]
            : ($direction === 1
                ? $this->calculate($lowerDate, $upperDate, $weekendDays, $allHolidays, $includeStartDate, true)
                : $this->calculate($lowerDate, $upperDate, $weekendDays, $allHolidays, true, $includeStartDate));

        return [
            'start_date' => $lowerDate,
            'end_date' => $upperDate,
            'operation_start_date' => $startDate,
            'target_date' => $date->toDateString(),
            'days_requested' => $days,
            'working_days' => $breakdown['working_days'],
            'calendar_days' => $breakdown['calendar_days'],
            'weekend_days' => $breakdown['weekend_days'],
            'public_holidays' => $breakdown['public_holidays'],
            'holidays' => $breakdown['holidays'],
            'calendar_holidays' => $breakdown['calendar_holidays'],
            'direction' => $direction === 1 ? 'add' : 'subtract',
            'include_start_date' => $includeStartDate,
            'include_calendar_start_date' => $direction === 1 ? $includeStartDate : true,
            'include_calendar_end_date' => $direction === 1 ? true : $includeStartDate,
            'weekends' => array_values(array_unique($weekendDays)),
        ];
    }

    private function date(string $value): CarbonImmutable
    {
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        if (! $date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Date must use the YYYY-MM-DD format.');
        }

        return $date;
    }

    private function holidayMap(array $holidays): array
    {
        $map = [];
        foreach ($holidays as $holiday) {
            if (is_string($holiday)) {
                $map[$holiday] ??= ['date' => $holiday, 'name' => 'Public holiday'];
            } elseif (is_array($holiday) && isset($holiday['date'])) {
                $map[$holiday['date']] ??= [
                    'date' => $holiday['date'],
                    'name' => $holiday['name'] ?? 'Public holiday',
                    'local_name' => $holiday['local_name'] ?? null,
                    'estimated' => (bool) ($holiday['estimated'] ?? false),
                ];
            }
        }

        return $map;
    }
}
