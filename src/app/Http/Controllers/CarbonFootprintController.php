<?php

namespace App\Http\Controllers;

use App\Services\CarbonFootprintCalculator;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class CarbonFootprintController extends Controller
{
    private const PAGES = [
        'overview' => [
            'form' => 'personal',
            'route' => 'tools.carbon-footprint-calculator',
            'title' => 'Carbon Footprint Calculator',
            'seo_title' => 'Carbon Footprint Calculator | TopicTrail',
            'description' => 'Estimate annual carbon emissions from UK electricity, heating, car travel and flights using published UK Government 2026 factors.',
        ],
        'car' => [
            'form' => 'car',
            'route' => 'tools.car-carbon-calculator',
            'title' => 'Car Carbon Calculator',
            'seo_title' => 'Car Carbon Calculator – Estimate Vehicle Emissions | TopicTrail',
            'description' => 'Estimate car emissions using your distance, fuel consumption and vehicle type with sourced UK Government 2026 emission factors.',
        ],
        'flight' => [
            'form' => 'flight',
            'route' => 'tools.flight-carbon-calculator',
            'title' => 'Flight Carbon Calculator',
            'seo_title' => 'Flight Carbon Calculator – Estimate Flight Emissions | TopicTrail',
            'description' => 'Estimate flight emissions from route distance, haul category, travel class and passenger count using UK Government 2026 factors.',
        ],
        'electricity' => [
            'form' => 'electricity',
            'route' => 'tools.electricity-carbon-calculator',
            'title' => 'Electricity Carbon Calculator',
            'seo_title' => 'Electricity Carbon Calculator – UK Grid Estimate | TopicTrail',
            'description' => 'Estimate electricity-related emissions using your kWh consumption and the sourced UK grid factor for reporting year 2026.',
        ],
        'household' => [
            'form' => 'household',
            'route' => 'tools.household-carbon-calculator',
            'title' => 'Household Carbon Calculator',
            'seo_title' => 'Household Carbon Footprint Calculator | TopicTrail',
            'description' => 'Estimate household annual emissions from UK electricity, natural gas, car travel and flights using documented 2026 factors.',
        ],
        'personal' => [
            'form' => 'personal',
            'route' => 'tools.personal-carbon-footprint',
            'title' => 'Personal Carbon Footprint Calculator',
            'seo_title' => 'Personal Carbon Footprint Calculator | TopicTrail',
            'description' => 'Estimate your annual footprint from UK electricity, natural gas, car travel and flights with factors and sources shown.',
        ],
    ];

    public function show(string $module = 'overview')
    {
        abort_unless(isset(self::PAGES[$module]), 404);
        $page = self::PAGES[$module];
        $canonical = route($page['route']);
        $formModule = $page['form'];
        $schema = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebApplication',
                'name' => $page['title'].' – TopicTrail',
                'applicationCategory' => 'UtilitiesApplication',
                'operatingSystem' => 'All',
                'url' => $canonical,
                'description' => $page['description'],
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Tools', 'item' => route('tools.converter')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $page['title'], 'item' => $canonical],
                ],
            ],
        ];

        return view('tools.carbon-calculator', [
            'pageTitle' => $page['title'],
            'module' => $module,
            'formModule' => $formModule,
            'pages' => self::PAGES,
            'seo' => [
                'title' => $page['seo_title'],
                'description' => $page['description'],
                'canonical' => $canonical,
                'schema' => $schema,
            ],
            'apiUrl' => route('carbon.calculate.'.$formModule),
        ]);
    }

    public function countries(CarbonFootprintCalculator $calculator): JsonResponse
    {
        if (! Schema::hasTable('carbon_countries') || ! Schema::hasTable('carbon_emission_factors')) {
            return response()->json([
                'success' => false,
                'message' => 'Carbon calculator data is temporarily unavailable.',
            ], 503);
        }

        return response()->json(['success' => true, 'data' => $calculator->countries()]);
    }

    public function factors(CarbonFootprintCalculator $calculator): JsonResponse
    {
        if (! Schema::hasTable('carbon_emission_factors')) {
            return response()->json([
                'success' => false,
                'message' => 'Carbon calculator data is temporarily unavailable.',
            ], 503);
        }

        return response()->json(['success' => true, 'data' => $calculator->factors()]);
    }

    public function calculate(string $module, Request $request, CarbonFootprintCalculator $calculator): JsonResponse
    {
        abort_unless(in_array($module, ['car', 'flight', 'electricity', 'household', 'personal'], true), 404);

        $input = $this->validateInput($module, $request);

        if (! Schema::hasTable('carbon_emission_factors')) {
            return response()->json([
                'success' => false,
                'message' => 'Carbon calculator data is temporarily unavailable.',
            ], 503);
        }

        try {
            $result = match ($module) {
                'car' => $calculator->car($input),
                'flight' => $calculator->flight($input),
                'electricity' => $calculator->electricity($input),
                'household' => $calculator->household($input),
                'personal' => $calculator->personal($input),
            };
        } catch (DomainException $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage()], 422);
        }

        return response()->json(['success' => true, 'data' => $result]);
    }

    private function validateInput(string $module, Request $request): array
    {
        $rules = match ($module) {
            'car' => [
                'distance' => ['required', 'numeric', 'min:0', 'max:100000000'],
                'distance_unit' => ['required', 'in:km,mi'],
                'vehicle_type' => ['required', 'in:small,medium,large,4x4'],
                'fuel_type' => ['required', 'in:petrol,diesel,hybrid,plug-in-hybrid,electric,cng,lpg,unknown'],
                'consumption' => ['nullable', 'numeric', 'min:0', 'max:100000'],
                'consumption_unit' => ['nullable', 'in:l_per_100km,us_mpg,uk_mpg,kwh_per_100km'],
                'period' => ['required', 'in:trip,monthly,yearly'],
            ],
            'flight' => [
                'distance' => ['required', 'numeric', 'min:0', 'max:100000000'],
                'distance_unit' => ['required', 'in:km,mi'],
                'haul' => ['required', 'in:domestic,short-haul,long-haul,international'],
                'travel_class' => ['required', 'in:average,economy,premium-economy,business,first'],
                'trip_type' => ['required', 'in:one_way,round_trip'],
                'passengers' => ['required', 'integer', 'min:1', 'max:1000'],
                'flight_count' => ['required', 'integer', 'min:1', 'max:1000'],
            ],
            'electricity' => [
                'consumption' => ['required', 'numeric', 'min:0', 'max:100000000'],
                'unit' => ['required', 'in:kWh,MWh'],
                'period' => ['required', 'in:daily,monthly,yearly'],
            ],
            default => $this->aggregateRules($module),
        };

        return $request->validate($rules);
    }

    private function aggregateRules(string $module): array
    {
        $rules = [
            'electricity_kwh' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'natural_gas_kwh' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'car_distance_km' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'car_vehicle_type' => ['required_with:car_distance_km', 'in:small,medium,large,4x4'],
            'car_fuel_type' => ['required_with:car_distance_km', 'in:petrol,diesel,hybrid,plug-in-hybrid,electric,cng,lpg,unknown'],
            'car_consumption' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'car_consumption_unit' => ['nullable', 'in:l_per_100km,us_mpg,uk_mpg,kwh_per_100km'],
            'flight_distance_km' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'flight_haul' => ['required_with:flight_distance_km', 'in:domestic,short-haul,long-haul,international'],
            'flight_class' => ['required_with:flight_distance_km', 'in:average,economy,premium-economy,business,first'],
        ];

        if ($module === 'household') {
            $rules['household_members'] = ['required', 'integer', 'min:1', 'max:100'];
        }
        if ($module === 'personal') {
            $rules['scenario_reduction_percent'] = ['nullable', 'numeric', 'min:0', 'max:100'];
        }

        return $rules;
    }
}
