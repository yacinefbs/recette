<?php

namespace Database\Seeders;

use App\Models\CarbonCountry;
use App\Models\CarbonEmissionFactor;
use App\Models\CarbonEmissionSource;
use Illuminate\Database\Seeder;

class CarbonEmissionFactorsSeeder extends Seeder
{
    private const SOURCE_URL = 'https://assets.publishing.service.gov.uk/media/6a29392bade52dc0882218a8/ghg-conversion-factors-2026-full-set.xlsx';

    public function run(): void
    {
        $country = CarbonCountry::updateOrCreate(
            ['iso_code' => 'GB'],
            ['name' => 'United Kingdom', 'slug' => 'uk', 'active' => true],
        );

        $source = CarbonEmissionSource::updateOrCreate(
            ['name' => 'UK Government GHG Conversion Factors for Company Reporting 2026'],
            [
                'provider' => 'Department for Energy Security and Net Zero (DESNZ)',
                'url' => self::SOURCE_URL,
                'license' => 'Open Government Licence v3.0',
                'methodology' => '2026 reporting-year factors. Flight factors include radiative forcing. Car factors are UK passenger-vehicle factors; electricity is the UK grid generation factor. The data source and reference year are retained with every factor.',
            ],
        );

        $factors = [
            ['electricity', 'grid', null, 'kWh', 0.13096, 'kg CO2e/kWh'],
            ['heating', 'natural-gas', null, 'kWh (Gross CV)', 0.18231, 'kg CO2e/kWh'],
            ['fuel', 'petrol', null, 'litre', 2.07500, 'kg CO2e/litre'],
            ['fuel', 'diesel', null, 'litre', 2.58354, 'kg CO2e/litre'],
        ];

        $vehicles = [
            'small' => ['diesel' => 0.14327, 'petrol' => 0.14257, 'hybrid' => 0.11380, 'unknown' => 0.14282, 'plug-in-hybrid' => 0.03002],
            'medium' => ['diesel' => 0.17209, 'petrol' => 0.17411, 'hybrid' => 0.11678, 'cng' => 0.15407, 'lpg' => 0.17378, 'unknown' => 0.17322, 'plug-in-hybrid' => 0.07349],
            'large' => ['diesel' => 0.20905, 'petrol' => 0.26606, 'hybrid' => 0.15846, 'cng' => 0.23463, 'lpg' => 0.26569, 'unknown' => 0.22770, 'plug-in-hybrid' => 0.09842],
            '4x4' => ['diesel' => 0.19794, 'petrol' => 0.19109, 'unknown' => 0.19524],
        ];

        foreach ($vehicles as $vehicle => $fuelFactors) {
            foreach ($fuelFactors as $fuel => $factor) {
                $factors[] = ['car', $vehicle, $fuel, 'km', $factor, 'kg CO2e/km'];
            }
        }

        $flightFactors = [
            'domestic' => ['average' => 0.22928],
            'short-haul' => ['average' => 0.12786, 'economy' => 0.12576, 'business' => 0.18863],
            'long-haul' => ['average' => 0.15282, 'economy' => 0.11704, 'premium-economy' => 0.18726, 'business' => 0.33940, 'first' => 0.46814],
            'international' => ['average' => 0.14253, 'economy' => 0.10916, 'premium-economy' => 0.17465, 'business' => 0.31656, 'first' => 0.43663],
        ];

        foreach ($flightFactors as $haul => $classes) {
            foreach ($classes as $class => $factor) {
                $factors[] = ['flight', $haul, $class, 'passenger.km', $factor, 'kg CO2e/passenger.km'];
            }
        }

        foreach ($factors as [$category, $activity, $fuel, $unit, $value, $factorUnit]) {
            CarbonEmissionFactor::updateOrCreate(
                [
                    'country_id' => $country->id,
                    'source_id' => $source->id,
                    'category' => $category,
                    'activity_type' => $activity,
                    'fuel_type' => $fuel,
                    'unit' => $unit,
                    'reference_year' => 2026,
                ],
                ['factor_value' => $value, 'factor_unit' => $factorUnit],
            );
        }
    }
}
