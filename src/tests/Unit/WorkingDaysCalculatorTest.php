<?php

namespace Tests\Unit;

use App\Services\WorkingDays\WorkingDaysCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class WorkingDaysCalculatorTest extends TestCase
{
    public function test_inclusive_weekday_range_counts_five_workdays(): void
    {
        $result = (new WorkingDaysCalculator)->calculate(
            '2027-01-04',
            '2027-01-08',
            [6, 7],
            [],
        );

        $this->assertSame(5, $result['working_days']);
        $this->assertSame(5, $result['calendar_days']);
        $this->assertSame(0, $result['weekend_days']);
    }

    public function test_weekend_holidays_are_not_counted_twice(): void
    {
        $result = (new WorkingDaysCalculator)->calculate(
            '2027-01-01',
            '2027-01-03',
            [6, 7],
            [
                ['date' => '2027-01-01', 'name' => 'New Year'],
                ['date' => '2027-01-02', 'name' => 'Weekend observance'],
            ],
        );

        $this->assertSame(0, $result['working_days']);
        $this->assertSame(2, $result['weekend_days']);
        $this->assertSame(1, $result['public_holidays']);
        $this->assertSame(['New Year'], array_column($result['holidays'], 'name'));
    }

    public function test_exclusive_identical_dates_produce_an_empty_range(): void
    {
        $result = (new WorkingDaysCalculator)->calculate(
            '2024-02-29',
            '2024-02-29',
            [6, 7],
            [],
            false,
            false,
        );

        $this->assertSame(0, $result['calendar_days']);
        $this->assertSame(0, $result['working_days']);
    }

    public function test_adds_and_subtracts_working_days_and_skips_holidays(): void
    {
        $calculator = new WorkingDaysCalculator;
        $holidayProvider = fn (int $year): array => $year === 2026
            ? [['date' => '2026-12-16', 'name' => 'Local holiday']]
            : [];

        $added = $calculator->shift('2026-12-14', 5, 1, [6, 7], $holidayProvider);
        $subtracted = $calculator->shift('2026-12-14', 5, -1, [6, 7], fn (): array => []);

        $this->assertSame('2026-12-22', $added['target_date']);
        $this->assertSame('2026-12-07', $subtracted['target_date']);
    }

    public function test_negative_days_and_reversed_ranges_are_rejected(): void
    {
        $calculator = new WorkingDaysCalculator;

        $this->expectException(InvalidArgumentException::class);
        $calculator->calculate('2027-01-02', '2027-01-01', [6, 7], []);
    }
}
