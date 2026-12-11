<?php

namespace App\Services;

use App\Models\CarbonCountry;
use App\Models\CarbonEmissionFactor;
use DomainException;
use Illuminate\Database\Eloquent\Builder;

class CarbonFootprintCalculator
{
    private const REFERENCE_YEAR = 2026;

    private const CURRENT_SOURCE = 'UK Government GHG Conversion Factors for Company Reporting 2026';

    public function countries(): array
    {
        return CarbonCountry::query()
            ->where('active', true)
            ->whereHas('emissionFactors', fn (Builder $query) => $query
                ->where('reference_year', self::REFERENCE_YEAR)
                ->whereHas('source', fn (Builder $source) => $source->where('name', self::CURRENT_SOURCE)))
            ->orderBy('name')
            ->get(['iso_code', 'name', 'slug'])
            ->toArray();
    }

    public function factors(): array
    {
        return CarbonEmissionFactor::query()
            ->with(['country:id,iso_code,name', 'source:id,name,url,license'])
            ->whereHas('country', fn (Builder $query) => $query->where('active', true))
            ->where('reference_year', self::REFERENCE_YEAR)
            ->whereHas('source', fn (Builder $query) => $query->where('name', self::CURRENT_SOURCE))
            ->orderBy('category')
            ->orderBy('activity_type')
            ->orderBy('fuel_type')
            ->get()
            ->map(fn (CarbonEmissionFactor $factor) => $this->factorDetails($factor))
            ->all();
    }

    public function car(array $input): array
    {
        $distanceKm = $this->distanceInKm((float) $input['distance'], $input['distance_unit']);
        $calculation = $this->carEmissions(
            $distanceKm,
            $input['vehicle_type'],
            $input['fuel_type'],
            $input['consumption'] ?? null,
            $input['consumption_unit'] ?? null,
        );
        $multiplier = match ($input['period']) {
            'monthly' => 12,
            default => 1,
        };

        return [
            'emissions_kg_co2e' => round($calculation['emissions_kg_co2e'], 2),
            'emissions_tonnes_co2e' => round($calculation['emissions_kg_co2e'] / 1000, 4),
            'estimated_annual_kg_co2e' => $input['period'] === 'trip'
                ? null
                : round($calculation['emissions_kg_co2e'] * $multiplier, 2),
            'distance_km' => round($distanceKm, 2),
            'fuel_consumed_litres' => $calculation['fuel_consumed_litres'],
            'period' => $input['period'],
            'factors' => $calculation['factors'],
            'methodology' => $calculation['methodology'],
        ];
    }

    public function flight(array $input): array
    {
        $haul = $input['haul'];
        $class = $input['travel_class'];
        $factor = $this->factor('flight', $haul, $class, 'passenger.km');
        $distanceKm = $this->distanceInKm((float) $input['distance'], $input['distance_unit']);
        $tripMultiplier = $input['trip_type'] === 'round_trip' ? 2 : 1;
        $activity = $distanceKm * $tripMultiplier * (int) $input['passengers'] * (int) $input['flight_count'];
        $emissions = $activity * $factor->factor_value;

        return [
            'distance_km_one_way' => round($distanceKm, 2),
            'emissions_kg_co2e_per_passenger' => round($distanceKm * $tripMultiplier * $factor->factor_value, 2),
            'emissions_kg_co2e' => round($emissions, 2),
            'emissions_tonnes_co2e' => round($emissions / 1000, 4),
            'passengers' => (int) $input['passengers'],
            'flight_count' => (int) $input['flight_count'],
            'trip_type' => $input['trip_type'],
            'factors' => [$this->factorDetails($factor)],
            'methodology' => 'The UK Government 2026 air-travel factor includes radiative forcing. Distance is the one-way route distance supplied by the user; round trips and passenger counts are applied explicitly.',
        ];
    }

    public function electricity(array $input): array
    {
        $factor = $this->factor('electricity', 'grid', null, 'kWh');
        $consumption = (float) $input['consumption'];
        if ($input['unit'] === 'MWh') {
            $consumption *= 1000;
        }

        $annualMultiplier = match ($input['period']) {
            'daily' => 365,
            'monthly' => 12,
            default => 1,
        };
        $emissions = $consumption * $factor->factor_value;

        return [
            'emissions_kg_co2e' => round($emissions, 2),
            'emissions_tonnes_co2e' => round($emissions / 1000, 4),
            'estimated_annual_kg_co2e' => round($emissions * $annualMultiplier, 2),
            'consumption_kwh' => round($consumption, 2),
            'period' => $input['period'],
            'factors' => [$this->factorDetails($factor)],
            'methodology' => 'Electricity use is multiplied by the UK grid-generation factor. Daily and monthly consumption are annualized using 365 days and 12 months.',
        ];
    }

    public function household(array $input): array
    {
        return $this->aggregate($input, true);
    }

    public function personal(array $input): array
    {
        return $this->aggregate($input, false);
    }

    private function aggregate(array $input, bool $household): array
    {
        $breakdown = [];
        $factors = [];
        $activities = [
            'electricity' => ['electricity', 'grid', null, 'kWh', 'electricity_kwh'],
            'heating' => ['heating', 'natural-gas', null, 'kWh (Gross CV)', 'natural_gas_kwh'],
        ];

        foreach ($activities as $label => [$category, $type, $fuel, $unit, $field]) {
            $amount = (float) ($input[$field] ?? 0);
            if ($amount > 0) {
                $factor = $this->factor($category, $type, $fuel, $unit);
                $breakdown[$label] = round($amount * $factor->factor_value, 2);
                $factors[] = $this->factorDetails($factor);
            }
        }

        $distance = (float) ($input['car_distance_km'] ?? 0);
        if ($distance > 0) {
            $car = $this->carEmissions(
                $distance,
                $input['car_vehicle_type'],
                $input['car_fuel_type'],
                $input['car_consumption'] ?? null,
                $input['car_consumption_unit'] ?? null,
            );
            $breakdown['car'] = round($car['emissions_kg_co2e'], 2);
            array_push($factors, ...$car['factors']);
        }

        $flightDistance = (float) ($input['flight_distance_km'] ?? 0);
        if ($flightDistance > 0) {
            $flightFactor = $this->factor('flight', $input['flight_haul'], $input['flight_class'], 'passenger.km');
            $breakdown['flights'] = round($flightDistance * $flightFactor->factor_value, 2);
            $factors[] = $this->factorDetails($flightFactor);
        }

        if ($breakdown === []) {
            throw new DomainException('Enter at least one annual energy or travel amount to calculate an estimate.');
        }

        $total = array_sum($breakdown);
        arsort($breakdown);
        $largestCategory = array_key_first($breakdown);
        $scenarioPercent = $household ? 0 : (float) ($input['scenario_reduction_percent'] ?? 0);
        $scenarioSavings = $scenarioPercent > 0
            ? $breakdown[$largestCategory] * $scenarioPercent / 100
            : 0;
        $suggestions = [
            'electricity' => 'Review electricity use and consider efficiency improvements or a lower-carbon supply where available.',
            'heating' => 'Review heating schedules and insulation to reduce natural-gas demand.',
            'car' => 'Consider combining journeys, sharing trips or choosing a lower-emission transport option where practical.',
            'flights' => 'Consider reducing flight frequency or choosing a lower-emission alternative where practical.',
        ];

        return [
            'emissions_kg_co2e' => round($total, 2),
            'emissions_tonnes_co2e' => round($total / 1000, 4),
            'emissions_kg_co2e_per_person' => $household
                ? round($total / (int) $input['household_members'], 2)
                : round($total, 2),
            'breakdown' => $breakdown,
            'largest_category' => $largestCategory,
            'largest_category_suggestion' => $suggestions[$largestCategory] ?? null,
            'scenario_reduction_percent' => $scenarioPercent > 0 ? $scenarioPercent : null,
            'scenario_total_kg_co2e' => $scenarioPercent > 0 ? round($total - $scenarioSavings, 2) : null,
            'scenario_savings_kg_co2e' => $scenarioPercent > 0 ? round($scenarioSavings, 2) : null,
            'household_members' => $household ? (int) $input['household_members'] : null,
            'factors' => $factors,
            'methodology' => 'Annual partial estimate based only on entered electricity, natural-gas and travel activity. Published factors use activity-specific accounting boundaries, so this is not a fully aligned lifecycle inventory. Diet, purchases, home size and other categories are excluded because no matching validated factor set is available.',
        ];
    }

    private function carEmissions(
        float $distanceKm,
        string $vehicleType,
        string $fuelType,
        mixed $consumption,
        ?string $consumptionUnit,
    ): array {
        $factors = [];
        $fuelConsumed = null;
        $emissions = 0.0;
        $methodology = 'UK Government 2026 passenger-vehicle factor per kilometre.';

        if (in_array($fuelType, ['electric', 'plug-in-hybrid'], true)) {
            if ($consumption === null || $consumptionUnit !== 'kwh_per_100km') {
                throw new DomainException('Electric and plug-in hybrid calculations require measured electricity use in kWh per 100 km.');
            }
            $electricityFactor = $this->factor('electricity', 'grid', null, 'kWh');
            $electricityUsed = $distanceKm * (float) $consumption / 100;
            $emissions = $electricityUsed * $electricityFactor->factor_value;
            $factors[] = $this->factorDetails($electricityFactor);

            if ($fuelType === 'plug-in-hybrid') {
                $tailpipeFactor = $this->factor('car', $vehicleType, 'plug-in-hybrid', 'km');
                $emissions += $distanceKm * $tailpipeFactor->factor_value;
                $factors[] = $this->factorDetails($tailpipeFactor);
                $methodology = 'Plug-in hybrid estimate combines the UK Government 2026 vehicle factor for conventional-fuel use with user-entered electricity use and the UK grid factor.';
            } else {
                $methodology = 'Electricity use supplied for the vehicle is multiplied by the UK grid-generation factor.';
            }
        } elseif ($consumption !== null) {
            if (! in_array($fuelType, ['petrol', 'diesel'], true)) {
                throw new DomainException('Measured fuel consumption is currently supported only for petrol and diesel vehicles.');
            }

            $litresPer100Km = $this->litresPer100Km((float) $consumption, (string) $consumptionUnit);
            $fuelConsumed = $distanceKm * $litresPer100Km / 100;
            $fuelFactor = $this->factor('fuel', $fuelType, null, 'litre');
            $emissions = $fuelConsumed * $fuelFactor->factor_value;
            $factors[] = $this->factorDetails($fuelFactor);
            $methodology = 'Entered fuel consumption is converted to litres and multiplied by the UK Government 2026 fuel-combustion factor. This is a combustion estimate, not a lifecycle estimate.';
        } else {
            $factor = $this->factor('car', $vehicleType, $fuelType, 'km');
            $emissions = $distanceKm * $factor->factor_value;
            $factors[] = $this->factorDetails($factor);
        }

        return [
            'emissions_kg_co2e' => $emissions,
            'fuel_consumed_litres' => $fuelConsumed === null ? null : round($fuelConsumed, 2),
            'factors' => $factors,
            'methodology' => $methodology,
        ];
    }

    private function litresPer100Km(float $consumption, string $unit): float
    {
        if ($unit === 'l_per_100km') {
            return $consumption;
        }
        if ($unit === 'us_mpg') {
            return 235.214583 / $consumption;
        }
        if ($unit === 'uk_mpg') {
            return 282.480936 / $consumption;
        }

        throw new DomainException('Select a supported fuel-consumption unit.');
    }

    private function distanceInKm(float $distance, string $unit): float
    {
        return $unit === 'mi' ? $distance * 1.609344 : $distance;
    }

    private function factor(string $category, string $activity, ?string $fuel, string $unit): CarbonEmissionFactor
    {
        $factor = CarbonEmissionFactor::query()
            ->with('source:id,name,url,license,methodology')
            ->where('category', $category)
            ->where('activity_type', $activity)
            ->where('fuel_type', $fuel)
            ->where('unit', $unit)
            ->where('reference_year', self::REFERENCE_YEAR)
            ->whereHas('source', fn (Builder $query) => $query->where('name', self::CURRENT_SOURCE))
            ->whereHas('country', fn (Builder $query) => $query->where('iso_code', 'GB')->where('active', true))
            ->orderByDesc('reference_year')
            ->first();

        if (! $factor) {
            throw new DomainException('No verified emission factor is available for this selection.');
        }

        return $factor;
    }

    private function factorDetails(CarbonEmissionFactor $factor): array
    {
        return [
            'category' => $factor->category,
            'activity_type' => $factor->activity_type,
            'fuel_type' => $factor->fuel_type,
            'unit' => $factor->unit,
            'factor_value' => $factor->factor_value,
            'factor_unit' => $factor->factor_unit,
            'co2_value' => $factor->co2_value,
            'ch4_value' => $factor->ch4_value,
            'n2o_value' => $factor->n2o_value,
            'reference_year' => $factor->reference_year,
            'source' => $factor->source?->name,
            'source_url' => $factor->source?->url,
            'license' => $factor->source?->license,
        ];
    }
}
