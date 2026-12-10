<?php

namespace App\Services\WorkingDays;

interface HolidayProvider
{
    public function countries(): array;

    public function publicHolidays(string $country, int $year, ?string $region = null): array;
}
