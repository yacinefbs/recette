<?php

namespace App\Http\Controllers;

use App\Support\HomeMaintenanceContent;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HomeMaintenanceController extends Controller
{
    public function landing()
    {
        return view('home-maintenance.landing', [
            'pageTitle' => 'Home Maintenance Assistant',
            'seo' => $this->seo(
                'Home Maintenance Assistant | TopicTrail',
                'Simple home maintenance checklists, seasonal plans and a transparent cost planner based on your own estimates.',
                route('home-maintenance.landing'),
            ),
        ]);
    }

    public function checklist()
    {
        return view('home-maintenance.checklist', [
            'pageTitle' => 'Home Maintenance Checklist',
            'groups' => HomeMaintenanceContent::CHECKLIST,
            'seo' => $this->seo(
                'Free Home Maintenance Checklist | TopicTrail',
                'Use a practical, printable home maintenance checklist to track routine checks across your HVAC, plumbing, safety and exterior.',
                route('home-maintenance.checklist'),
            ),
        ]);
    }

    public function seasonal(Request $request)
    {
        $seasons = array_keys(HomeMaintenanceContent::SEASONAL_TASKS);
        $defaultSeason = match (now()->month) {
            3, 4, 5 => 'spring',
            6, 7, 8 => 'summer',
            9, 10, 11 => 'fall',
            default => 'winter',
        };
        $filters = $request->validate([
            'season' => ['nullable', Rule::in($seasons)],
            'climate' => ['nullable', Rule::in(array_keys(HomeMaintenanceContent::CLIMATE_REGIONS))],
        ]);
        $season = $filters['season'] ?? $defaultSeason;
        $climate = $filters['climate'] ?? 'mixed';
        $tasks = array_merge(
            HomeMaintenanceContent::SEASONAL_TASKS[$season],
            HomeMaintenanceContent::seasonalAdditions($season, $climate),
        );

        return view('home-maintenance.seasonal', [
            'pageTitle' => 'Seasonal Home Maintenance Planner',
            'season' => $season,
            'climate' => $climate,
            'climateRegions' => HomeMaintenanceContent::CLIMATE_REGIONS,
            'tasks' => $tasks,
            'seo' => $this->seo(
                'Seasonal Home Maintenance Planner | TopicTrail',
                'Build a practical seasonal home maintenance plan with optional climate-aware reminders and a printable checklist.',
                route('home-maintenance.seasonal'),
            ),
        ]);
    }

    public function costCalculator()
    {
        return view('home-maintenance.cost-calculator', [
            'pageTitle' => 'Home Maintenance Cost Calculator',
            'categories' => HomeMaintenanceContent::COST_CATEGORIES,
            'inputs' => [],
            'result' => null,
            'seo' => $this->seo(
                'Home Maintenance Cost Calculator | TopicTrail',
                'Estimate an annual home maintenance budget using your own property details and cost assumptions. No market prices are invented.',
                route('home-maintenance.cost-calculator'),
            ),
        ]);
    }

    public function calculateCost(Request $request)
    {
        $validated = $request->validate([
            'property_type' => ['required', Rule::in(['single_family', 'apartment', 'townhouse', 'multi_family', 'other'])],
            'property_age' => ['required', 'integer', 'min:0', 'max:500'],
            'home_size' => ['required', 'integer', 'min:100', 'max:1000000'],
            'home_size_unit' => ['required', Rule::in(['sq ft', 'm²'])],
            'condition' => ['required', Rule::in(['excellent', 'good', 'fair', 'needs_attention'])],
            'heating_cooling' => ['nullable', 'string', 'max:100'],
            'roof_condition' => ['required', Rule::in(['good', 'fair', 'needs_attention', 'unknown'])],
            'reserve_months' => ['required', 'integer', 'min:0', 'max:24'],
            'annual_costs' => ['required', 'array'],
            'annual_costs.*' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ]);

        $costs = [];
        foreach (HomeMaintenanceContent::COST_CATEGORIES as $key => $label) {
            $costs[$key] = round((float) ($validated['annual_costs'][$key] ?? 0), 2);
        }

        $annualTotal = round(array_sum($costs), 2);
        if ($annualTotal <= 0) {
            return back()
                ->withErrors(['annual_costs' => 'Enter at least one annual cost greater than zero to calculate an estimate.'])
                ->withInput();
        }

        $breakdown = [];
        foreach ($costs as $key => $amount) {
            if ($amount > 0) {
                $breakdown[] = [
                    'label' => HomeMaintenanceContent::COST_CATEGORIES[$key],
                    'amount' => $amount,
                    'share' => round(($amount / $annualTotal) * 100, 1),
                ];
            }
        }

        return view('home-maintenance.cost-calculator', [
            'pageTitle' => 'Home Maintenance Cost Calculator',
            'categories' => HomeMaintenanceContent::COST_CATEGORIES,
            'inputs' => $validated,
            'result' => [
                'annual_total' => $annualTotal,
                'monthly_average' => round($annualTotal / 12, 2),
                'per_square_foot' => round($annualTotal / $validated['home_size'], 2),
                'reserve_amount' => round(($annualTotal / 12) * $validated['reserve_months'], 2),
                'breakdown' => $breakdown,
            ],
            'seo' => $this->seo(
                'Home Maintenance Cost Calculator | TopicTrail',
                'Estimate an annual home maintenance budget using your own property details and cost assumptions. No market prices are invented.',
                route('home-maintenance.cost-calculator'),
            ),
        ]);
    }

    private function seo(string $title, string $description, string $canonical): array
    {
        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'image' => asset('assets/images/social/home-maintenance-og.jpg'),
            'image_width' => 1200,
            'image_height' => 630,
            'image_type' => 'image/jpeg',
            'type' => 'website',
        ];
    }
}
