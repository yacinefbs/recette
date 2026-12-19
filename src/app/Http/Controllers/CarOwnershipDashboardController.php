<?php

namespace App\Http\Controllers;

use App\Models\CarOwnershipExpense;
use App\Models\CarOwnershipMaintenanceRecord;
use App\Models\CarOwnershipUser;
use Illuminate\Http\Request;

class CarOwnershipDashboardController extends Controller
{
    public function index(Request $request)
    {
        $owner = $request->user('car_ownership');
        abort_unless($owner instanceof CarOwnershipUser, 401);

        $vehicles = $owner->vehicles()
            ->withCount(['expenses', 'fuelRecords', 'maintenanceSchedules'])
            ->withSum('expenses', 'amount')
            ->with('maintenanceSchedules')
            ->orderByDesc('created_at')
            ->get();
        $vehicleIds = $vehicles->modelKeys();
        $monthlyExpenses = $vehicleIds
            ? CarOwnershipExpense::whereIn('vehicle_id', $vehicleIds)
                ->whereBetween('occurred_on', [now()->startOfMonth()->toDateString(), now()->toDateString()])
                ->sum('amount')
            : 0;
        $totalOwnershipCost = $vehicles->sum(
            fn ($vehicle) => (float) $vehicle->purchase_price + (float) $vehicle->expenses_sum_amount
        );
        $vehiclesWithMileage = $vehicles->filter(
            fn ($vehicle) => $vehicle->purchase_mileage !== null && $vehicle->current_mileage > $vehicle->purchase_mileage
        );
        $milesDriven = $vehiclesWithMileage->sum(fn ($vehicle) => $vehicle->current_mileage - $vehicle->purchase_mileage);
        $costPerMile = $milesDriven > 0
            ? $vehiclesWithMileage->sum(
                fn ($vehicle) => (float) $vehicle->purchase_price + (float) $vehicle->expenses_sum_amount
            ) / $milesDriven
            : null;
        $recentTransactions = $vehicleIds
            ? CarOwnershipExpense::whereIn('vehicle_id', $vehicleIds)
                ->with('vehicle')
                ->orderByDesc('occurred_on')
                ->orderByDesc('id')
                ->limit(6)
                ->get()
            : collect();
        $maintenanceHistory = $vehicleIds
            ? CarOwnershipMaintenanceRecord::whereIn('vehicle_id', $vehicleIds)
                ->with('vehicle')
                ->orderByDesc('service_date')
                ->orderByDesc('id')
                ->limit(6)
                ->get()
            : collect();

        $reminders = $vehicles->flatMap(function ($vehicle) {
            return $vehicle->maintenanceSchedules
                ->filter(function ($schedule) use ($vehicle) {
                    $dateDueSoon = $schedule->next_due_date && $schedule->next_due_date->lte(now()->addDays(30));
                    $mileageDueSoon = $schedule->next_due_mileage !== null
                        && $schedule->next_due_mileage <= $vehicle->current_mileage + 500;

                    return $dateDueSoon || $mileageDueSoon;
                })
                ->map(fn ($schedule) => [
                    'vehicle' => $vehicle,
                    'schedule' => $schedule,
                    'overdue' => ($schedule->next_due_date && $schedule->next_due_date->lt(today()))
                        || ($schedule->next_due_mileage !== null && $schedule->next_due_mileage < $vehicle->current_mileage),
                ]);
        })->sortBy(fn ($item) => $item['overdue'] ? 0 : 1)->take(8)->values();

        return view('car-ownership.dashboard', [
            'pageTitle' => 'Your Car Ownership Dashboard',
            'seo' => [
                'title' => 'Your Dashboard | Car Ownership Assistant | '.config('app.name'),
                'description' => 'Review your private vehicle costs, expenses and maintenance reminders.',
                'canonical' => route('car-ownership.dashboard'),
                'robots' => 'noindex,nofollow',
            ],
            'owner' => $owner,
            'vehicles' => $vehicles,
            'monthlyExpenses' => (float) $monthlyExpenses,
            'totalOwnershipCost' => (float) $totalOwnershipCost,
            'costPerMile' => $costPerMile,
            'reminders' => $reminders,
            'recentTransactions' => $recentTransactions,
            'maintenanceHistory' => $maintenanceHistory,
        ]);
    }
}
