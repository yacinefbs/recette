<?php

namespace App\Services\CarOwnership;

class TotalCostCalculator
{
    private const COST_FIELDS = [
        'fuel_cost',
        'maintenance_cost',
        'insurance_cost',
        'repairs_cost',
        'registration_cost',
        'other_cost',
    ];

    /**
     * @param  array<string, int|float|string|null>  $input
     * @return array<string, float|int|null>
     */
    public function calculate(array $input): array
    {
        $purchaseCents = $this->cents($input['purchase_price'] ?? 0);
        $interestCents = $this->cents($input['financing_interest'] ?? 0);
        $resaleCents = $this->cents($input['resale_value'] ?? 0);
        $operatingCents = array_sum(array_map(
            fn (string $field) => $this->cents($input[$field] ?? 0),
            self::COST_FIELDS,
        ));
        $totalCents = $purchaseCents + $interestCents + $operatingCents - $resaleCents;
        $months = max(1, (int) ($input['months_owned'] ?? 1));
        $miles = (int) ($input['miles_driven'] ?? 0);

        return [
            'purchase_price' => $purchaseCents / 100.0,
            'financing_interest' => $interestCents / 100.0,
            'operating_costs' => $operatingCents / 100.0,
            'resale_value' => $resaleCents / 100.0,
            'total_cost' => $totalCents / 100.0,
            'monthly_cost' => $totalCents / $months / 100.0,
            'annual_cost' => $totalCents * 12 / $months / 100.0,
            'cost_per_mile' => $miles > 0 ? $totalCents / $miles / 100.0 : null,
            'months_owned' => $months,
            'miles_driven' => $miles,
        ];
    }

    private function cents(int|float|string $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
