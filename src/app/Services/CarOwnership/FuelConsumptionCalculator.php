<?php

namespace App\Services\CarOwnership;

use Illuminate\Support\Collection;

class FuelConsumptionCalculator
{
    /**
     * @param  Collection<int, object>  $records  Ordered fuel records for one vehicle.
     * @return array{intervals:array<int,array{record_id:int,unit:string,distance:int,quantity:float,efficiency:float}>,averages:array<string,float|null>}
     */
    public function calculate(Collection $records): array
    {
        $intervals = [];
        $averages = ['gallons' => null, 'kwh' => null];

        foreach (['gallons', 'kwh'] as $unit) {
            $unitRecords = $records->where('quantity_unit', $unit)->sortBy([
                ['mileage', 'asc'],
                ['filled_on', 'asc'],
                ['id', 'asc'],
            ])->values();
            $previousFull = null;
            $totalDistance = 0;
            $totalQuantity = 0.0;

            foreach ($unitRecords as $record) {
                if (! $record->full_tank) {
                    continue;
                }

                if ($previousFull !== null) {
                    $distance = (int) $record->mileage - (int) $previousFull->mileage;
                    $quantity = (float) $unitRecords
                        ->filter(fn ($fill) => $fill->mileage > $previousFull->mileage && $fill->mileage <= $record->mileage)
                        ->sum('quantity');

                    if ($distance > 0 && $quantity > 0) {
                        $efficiency = $distance / $quantity;
                        $intervals[] = [
                            'record_id' => (int) $record->id,
                            'unit' => $unit,
                            'distance' => $distance,
                            'quantity' => $quantity,
                            'efficiency' => $efficiency,
                        ];
                        $totalDistance += $distance;
                        $totalQuantity += $quantity;
                    }
                }

                $previousFull = $record;
            }

            if ($totalQuantity > 0) {
                $averages[$unit] = $totalDistance / $totalQuantity;
            }
        }

        return ['intervals' => $intervals, 'averages' => $averages];
    }
}
