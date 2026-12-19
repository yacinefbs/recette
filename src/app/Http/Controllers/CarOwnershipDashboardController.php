<?php

namespace App\Http\Controllers;

use App\Models\CarOwnershipExpense;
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
            ->with('maintenanceSchedules')
            ->orderByDesc('created_at')
            ->get();
        $vehicleIds = $vehicles->modelKeys();
        $totalExpenses = $vehicleIds
            ? CarOwnershipExpense::whereIn('vehicle_id', $vehicleIds)->sum('amount')
            : 0;
        $monthlyExpenses = $vehicleIds
            ? CarOwnershipExpense::whereIn('vehicle_id', $vehicleIds)
                ->whereBetween('occurred_on', [now()->startOfMonth()->toDateString(), now()->toDateString()])
                ->sum('amount')
            : 0;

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
            'totalExpenses' => (float) $totalExpenses,
            'monthlyExpenses' => (float) $monthlyExpenses,
            'reminders' => $reminders,
        ]);
    }
}
