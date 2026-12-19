<?php

namespace App\Http\Controllers;

use App\Models\CarOwnershipExpense;
use App\Models\CarOwnershipUser;
use App\Models\CarOwnershipVehicle;
use App\Services\CarOwnership\FuelConsumptionCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CarOwnershipFuelController extends Controller
{
    public function index(Request $request, int $vehicle, FuelConsumptionCalculator $calculator)
    {
        $car = $this->ownedVehicle($request, $vehicle);
        $records = $car->fuelRecords()->orderByDesc('filled_on')->orderByDesc('id')->paginate(20);
        $allRecords = $car->fuelRecords()->orderBy('mileage')->orderBy('filled_on')->get();
        $metrics = $calculator->calculate($allRecords);
        $intervalsByRecord = collect($metrics['intervals'])->keyBy('record_id');

        return view('car-ownership.fuel.index', [
            'pageTitle' => 'Fuel Tracker | '.$car->year.' '.$car->make.' '.$car->model,
            'seo' => $this->seo('Vehicle fuel tracker'),
            'vehicle' => $car,
            'records' => $records,
            'totalFuelCost' => (float) $car->fuelRecords()->sum('total_cost'),
            'monthlyFuelCost' => (float) CarOwnershipExpense::where('vehicle_id', $car->id)
                ->where('source', 'fuel_tracker')
                ->whereBetween('occurred_on', [now()->startOfMonth()->toDateString(), now()->toDateString()])
                ->sum('amount'),
            'averages' => $metrics['averages'],
            'intervalsByRecord' => $intervalsByRecord,
        ]);
    }

    public function store(Request $request, int $vehicle)
    {
        $car = $this->ownedVehicle($request, $vehicle);
        $data = $request->validate([
            'fuel_type' => ['required', 'in:gasoline,diesel,electricity,other'],
            'filled_on' => ['required', 'date', 'before_or_equal:today'],
            'mileage' => ['required', 'integer', 'min:0', 'max:2000000'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'quantity_unit' => ['required', 'in:gallons,kwh'],
            'price_per_unit' => ['required', 'numeric', 'min:0', 'max:10000'],
            'full_tank' => ['nullable', 'boolean'],
            'station' => ['nullable', 'string', 'max:160'],
        ]);

        if (($data['fuel_type'] === 'electricity') !== ($data['quantity_unit'] === 'kwh')) {
            throw ValidationException::withMessages([
                'quantity_unit' => 'Use kWh for electricity records and gallons for liquid fuel records.',
            ]);
        }

        $totalCost = round((float) $data['quantity'] * (float) $data['price_per_unit'], 2);
        DB::transaction(function () use ($car, $data, $totalCost) {
            $expense = $car->expenses()->create([
                'category' => 'fuel',
                'amount' => $totalCost,
                'occurred_on' => $data['filled_on'],
                'mileage' => $data['mileage'],
                'description' => ucfirst($data['fuel_type']).' fill-up / charge',
                'service_provider' => $data['station'] ?? null,
                'source' => 'fuel_tracker',
            ]);

            $car->fuelRecords()->create([
                'expense_id' => $expense->id,
                'fuel_type' => $data['fuel_type'],
                'filled_on' => $data['filled_on'],
                'mileage' => $data['mileage'],
                'quantity' => $data['quantity'],
                'quantity_unit' => $data['quantity_unit'],
                'price_per_unit' => $data['price_per_unit'],
                'total_cost' => $totalCost,
                'full_tank' => in_array($data['full_tank'] ?? false, [true, 1, '1'], true),
                'station' => $data['station'] ?? null,
            ]);

            if ($data['mileage'] > $car->current_mileage) {
                $car->update(['current_mileage' => $data['mileage']]);
            }
        });

        return redirect()->route('car-ownership.vehicles.fuel.index', $car)->with('status', 'Fuel or charging record saved.');
    }

    public function destroy(Request $request, int $vehicle, int $record)
    {
        $car = $this->ownedVehicle($request, $vehicle);
        $fuelRecord = $car->fuelRecords()->with('expense')->whereKey($record)->firstOrFail();

        DB::transaction(function () use ($fuelRecord) {
            $fuelRecord->expense?->delete();
            $fuelRecord->delete();
        });

        return redirect()->route('car-ownership.vehicles.fuel.index', $car)->with('status', 'Fuel or charging record deleted.');
    }

    private function ownedVehicle(Request $request, int $id): CarOwnershipVehicle
    {
        $owner = $request->user('car_ownership');
        abort_unless($owner instanceof CarOwnershipUser, 401);

        return $owner->vehicles()->whereKey($id)->firstOrFail();
    }

    private function seo(string $title): array
    {
        return [
            'title' => $title.' | Car Ownership Assistant | '.config('app.name'),
            'description' => 'Track private fuel and charging transactions using US gallons, kWh, miles and USD.',
            'canonical' => url()->current(),
            'robots' => 'noindex,nofollow',
        ];
    }
}
