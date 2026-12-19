<?php

namespace Tests\Unit;

use App\Services\CarOwnership\FuelConsumptionCalculator;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class FuelConsumptionCalculatorTest extends TestCase
{
    public function test_it_calculates_gas_mpg_between_full_fill_ups(): void
    {
        $records = new Collection([
            (object) ['id' => 1, 'mileage' => 10000, 'quantity' => 8, 'quantity_unit' => 'gallons', 'full_tank' => true, 'filled_on' => '2026-01-01'],
            (object) ['id' => 2, 'mileage' => 10300, 'quantity' => 5, 'quantity_unit' => 'gallons', 'full_tank' => false, 'filled_on' => '2026-01-15'],
            (object) ['id' => 3, 'mileage' => 10500, 'quantity' => 6, 'quantity_unit' => 'gallons', 'full_tank' => true, 'filled_on' => '2026-01-30'],
        ]);

        $result = (new FuelConsumptionCalculator)->calculate($records);

        $this->assertCount(1, $result['intervals']);
        $this->assertEqualsWithDelta(500 / 11, $result['averages']['gallons'], 0.000001);
        $this->assertNull($result['averages']['kwh']);
    }
}
