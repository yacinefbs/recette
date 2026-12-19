<?php

namespace App\Http\Controllers;

use App\Services\CarOwnership\TotalCostCalculator;
use Illuminate\Http\Request;

class CarOwnershipController extends Controller
{
    public function index()
    {
        return view('car-ownership.index', [
            'pageTitle' => 'Car Ownership Assistant',
            'seo' => [
                'title' => 'Car Ownership Assistant – Track Expenses & Manage Maintenance | '.config('app.name'),
                'description' => 'Manage your car ownership costs, track fuel expenses, schedule maintenance and calculate the real cost of owning a vehicle.',
                'canonical' => route('car-ownership.landing'),
                'type' => 'website',
            ],
        ]);
    }

    public function costCalculator()
    {
        return view('car-ownership.cost-calculator', [
            'pageTitle' => 'Car Ownership Cost Calculator',
            'seo' => $this->calculatorSeo(),
            'result' => null,
        ]);
    }

    public function calculateCost(Request $request, TotalCostCalculator $calculator)
    {
        $data = $request->validate([
            'purchase_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'financing_interest' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'fuel_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'maintenance_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'insurance_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'repairs_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'registration_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'other_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'resale_value' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'miles_driven' => ['required', 'integer', 'min:0', 'max:10000000'],
            'months_owned' => ['required', 'integer', 'min:1', 'max:1200'],
        ]);

        return view('car-ownership.cost-calculator', [
            'pageTitle' => 'Car Ownership Cost Calculator',
            'seo' => $this->calculatorSeo(),
            'inputs' => $data,
            'result' => $calculator->calculate($data),
        ]);
    }

    private function calculatorSeo(): array
    {
        return [
            'title' => 'Car Ownership Cost Calculator – Estimate Your Total Cost | '.config('app.name'),
            'description' => 'Calculate total, monthly and per-mile car ownership costs from your purchase price, interest, fuel, insurance, maintenance and resale value.',
            'canonical' => route('car-ownership.cost-calculator'),
            'type' => 'website',
            'schema' => [[
                '@context' => 'https://schema.org',
                '@type' => 'WebApplication',
                'name' => 'Car Ownership Cost Calculator',
                'applicationCategory' => 'FinanceApplication',
                'operatingSystem' => 'Any',
                'url' => route('car-ownership.cost-calculator'),
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
            ]],
        ];
    }
}
