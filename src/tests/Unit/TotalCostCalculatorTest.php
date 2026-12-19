<?php

namespace Tests\Unit;

use App\Services\CarOwnership\TotalCostCalculator;
use PHPUnit\Framework\TestCase;

class TotalCostCalculatorTest extends TestCase
{
    public function test_it_calculates_net_ownership_cost_without_adding_loan_principal(): void
    {
        $result = (new TotalCostCalculator)->calculate([
            'purchase_price' => 25000,
            'financing_interest' => 1000,
            'fuel_cost' => 2000,
            'maintenance_cost' => 500,
            'insurance_cost' => 1200,
            'repairs_cost' => 100,
            'registration_cost' => 200,
            'other_cost' => 0,
            'resale_value' => 15000,
            'months_owned' => 12,
            'miles_driven' => 10000,
        ]);

        $this->assertSame(15000.0, $result['total_cost']);
        $this->assertSame(1250.0, $result['monthly_cost']);
        $this->assertSame(15000.0, $result['annual_cost']);
        $this->assertSame(1.5, $result['cost_per_mile']);
    }

    public function test_cost_per_mile_is_unavailable_without_a_positive_mileage_total(): void
    {
        $result = (new TotalCostCalculator)->calculate([
            'purchase_price' => 1000,
            'months_owned' => 1,
            'miles_driven' => 0,
        ]);

        $this->assertNull($result['cost_per_mile']);
    }
}
