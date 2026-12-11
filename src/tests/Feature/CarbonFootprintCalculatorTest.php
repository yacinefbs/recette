<?php

namespace Tests\Feature;

use Database\Seeders\CarbonEmissionFactorsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CarbonFootprintCalculatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CarbonEmissionFactorsSeeder::class);
    }

    public function test_all_carbon_pages_have_distinct_seo_and_are_in_the_sitemap(): void
    {
        $pages = [
            'tools.carbon-footprint-calculator' => 'og-carbon-footprint.jpg',
            'tools.car-carbon-calculator' => 'og-car-carbon.jpg',
            'tools.flight-carbon-calculator' => 'og-flight-carbon.jpg',
            'tools.electricity-carbon-calculator' => 'og-electricity-carbon.jpg',
            'tools.household-carbon-calculator' => 'og-household-carbon.jpg',
            'tools.personal-carbon-footprint' => 'og-personal-carbon.jpg',
        ];

        foreach ($pages as $name => $image) {
            $url = route($name);
            $this->get($url)
                ->assertOk()
                ->assertSee('Working Days Calculator')
                ->assertSee('<link rel="canonical" href="'.$url.'">', false)
                ->assertSee('<meta property="og:image" content="'.asset('images/og/'.$image).'">', false)
                ->assertSee('Carbon Footprint');
            $this->assertFileExists(public_path('images/og/'.$image));
        }

        $sitemap = $this->get('/sitemap.xml')->assertOk();
        foreach (array_keys($pages) as $name) {
            $sitemap->assertSee('<loc>'.route($name).'</loc>', false);
        }

        $this->get(route('carbon.countries'))
            ->assertOk()
            ->assertJsonPath('data.0.iso_code', 'GB');
    }

    public function test_car_calculator_uses_the_sourced_vehicle_factor_and_converts_miles(): void
    {
        $this->postJson(route('carbon.calculate.car'), [
            'distance' => 100,
            'distance_unit' => 'km',
            'vehicle_type' => 'medium',
            'fuel_type' => 'petrol',
            'period' => 'yearly',
        ])->assertOk()
            ->assertJsonPath('data.emissions_kg_co2e', 17.41)
            ->assertJsonPath('data.factors.0.reference_year', 2026);

        $this->postJson(route('carbon.calculate.car'), [
            'distance' => 100,
            'distance_unit' => 'mi',
            'vehicle_type' => 'medium',
            'fuel_type' => 'petrol',
            'period' => 'trip',
        ])->assertOk()
            ->assertJsonPath('data.distance_km', 160.93);
    }

    public function test_car_actual_fuel_and_electric_consumption_are_calculated_with_the_right_factors(): void
    {
        $this->postJson(route('carbon.calculate.car'), [
            'distance' => 100,
            'distance_unit' => 'km',
            'vehicle_type' => 'medium',
            'fuel_type' => 'petrol',
            'consumption' => 6,
            'consumption_unit' => 'l_per_100km',
            'period' => 'trip',
        ])->assertOk()
            ->assertJsonPath('data.emissions_kg_co2e', 12.45)
            ->assertJsonPath('data.fuel_consumed_litres', 6);

        $this->postJson(route('carbon.calculate.car'), [
            'distance' => 100,
            'distance_unit' => 'km',
            'vehicle_type' => 'medium',
            'fuel_type' => 'electric',
            'consumption' => 20,
            'consumption_unit' => 'kwh_per_100km',
            'period' => 'trip',
        ])->assertOk()
            ->assertJsonPath('data.emissions_kg_co2e', 2.62);
    }

    public function test_flight_round_trip_counts_all_passengers(): void
    {
        $this->postJson(route('carbon.calculate.flight'), [
            'distance' => 500,
            'distance_unit' => 'km',
            'haul' => 'short-haul',
            'travel_class' => 'economy',
            'trip_type' => 'round_trip',
            'passengers' => 2,
            'flight_count' => 1,
        ])->assertOk()
            ->assertJsonPath('data.emissions_kg_co2e', 251.52)
            ->assertJsonPath('data.factors.0.reference_year', 2026);
    }

    public function test_electricity_and_household_totals_use_documented_uk_factors(): void
    {
        $this->postJson(route('carbon.calculate.electricity'), [
            'consumption' => 100,
            'unit' => 'kWh',
            'period' => 'yearly',
        ])->assertOk()
            ->assertJsonPath('data.emissions_kg_co2e', 13.1);

        $this->postJson(route('carbon.calculate.electricity'), [
            'consumption' => 0,
            'unit' => 'kWh',
            'period' => 'yearly',
        ])->assertOk()
            ->assertJsonPath('data.emissions_kg_co2e', 0);

        $this->postJson(route('carbon.calculate.household'), [
            'household_members' => 2,
            'electricity_kwh' => 1000,
            'natural_gas_kwh' => 1000,
        ])->assertOk()
            ->assertJsonPath('data.emissions_kg_co2e', 313.27)
            ->assertJsonPath('data.emissions_kg_co2e_per_person', 156.64);
    }

    public function test_personal_estimate_shows_a_breakdown_and_a_clearly_labeled_what_if_scenario(): void
    {
        $this->postJson(route('carbon.calculate.personal'), [
            'electricity_kwh' => 1000,
            'natural_gas_kwh' => 1000,
            'scenario_reduction_percent' => 10,
        ])->assertOk()
            ->assertJsonPath('data.emissions_kg_co2e', 313.27)
            ->assertJsonPath('data.largest_category', 'heating')
            ->assertJsonPath('data.scenario_reduction_percent', 10)
            ->assertJsonPath('data.scenario_total_kg_co2e', 295.04);
    }

    public function test_missing_carbon_tables_return_a_service_unavailable_response(): void
    {
        Schema::dropIfExists('carbon_emission_factors');

        $this->postJson(route('carbon.calculate.personal'), [
            'electricity_kwh' => 1000,
            'natural_gas_kwh' => 1000,
        ])->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Carbon calculator data is temporarily unavailable.');
    }

    public function test_invalid_inputs_and_unavailable_factors_are_rejected(): void
    {
        $this->postJson(route('carbon.calculate.electricity'), [
            'consumption' => -1,
            'unit' => 'kWh',
            'period' => 'yearly',
        ])->assertUnprocessable();

        $this->postJson(route('carbon.calculate.flight'), [
            'distance' => 100,
            'distance_unit' => 'km',
            'haul' => 'domestic',
            'travel_class' => 'economy',
            'trip_type' => 'one_way',
            'passengers' => 1,
            'flight_count' => 1,
        ])->assertUnprocessable()
            ->assertJsonPath('success', false);
    }
}
