<?php

namespace App\Http\Controllers;

use App\Models\CarOwnershipUser;
use App\Models\CarOwnershipVehicle;
use App\Services\CarOwnership\NhtsaVinDecoder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class CarOwnershipVehicleController extends Controller
{
    public function index(Request $request)
    {
        $owner = $this->owner($request);
        $vehicles = $owner->vehicles()->orderByDesc('created_at')->get();

        return view('car-ownership.vehicles.index', [
            'pageTitle' => 'My Vehicles',
            'seo' => $this->seo('My Vehicles'),
            'vehicles' => $vehicles,
        ]);
    }

    public function create()
    {
        return view('car-ownership.vehicles.form', [
            'pageTitle' => 'Add a Vehicle',
            'seo' => $this->seo('Add a Vehicle'),
            'vehicle' => null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedVehicle($request);
        $data['owner_id'] = $this->owner($request)->id;
        $data['vin'] = isset($data['vin']) ? strtoupper(trim($data['vin'])) : null;

        $vehicle = CarOwnershipVehicle::create($data);

        return redirect()->route('car-ownership.vehicles.show', $vehicle)->with('status', 'Vehicle added.');
    }

    public function show(Request $request, int $vehicle)
    {
        $car = $this->ownedVehicle($request, $vehicle);
        $car->load(['expenses' => fn ($query) => $query->orderByDesc('occurred_on')->limit(10), 'maintenanceSchedules', 'fuelRecords']);
        $totalExpenses = (float) $car->expenses()->sum('amount');
        $purchasePrice = (float) ($car->purchase_price ?? 0);
        $purchaseDate = $car->purchase_date;
        $monthsOwned = $purchaseDate ? max(1, (int) $purchaseDate->diffInMonths(today())) : null;
        $milesDriven = $car->purchase_mileage === null ? null : max(0, $car->current_mileage - $car->purchase_mileage);

        return view('car-ownership.vehicles.show', [
            'pageTitle' => $car->year.' '.$car->make.' '.$car->model,
            'seo' => $this->seo('Vehicle dashboard'),
            'vehicle' => $car,
            'totalExpenses' => $totalExpenses,
            'monthlyExpenses' => (float) $car->expenses()
                ->whereBetween('occurred_on', [now()->startOfMonth()->toDateString(), now()->toDateString()])
                ->sum('amount'),
            'annualExpenses' => (float) $car->expenses()
                ->whereBetween('occurred_on', [now()->startOfYear()->toDateString(), now()->toDateString()])
                ->sum('amount'),
            'totalOwnershipCost' => $purchasePrice + $totalExpenses,
            'monthsOwned' => $monthsOwned,
            'monthlyOwnershipCost' => $monthsOwned ? ($purchasePrice + $totalExpenses) / $monthsOwned : null,
            'annualOwnershipCost' => $monthsOwned ? ($purchasePrice + $totalExpenses) * 12 / $monthsOwned : null,
            'costPerMile' => $milesDriven > 0 ? ($purchasePrice + $totalExpenses) / $milesDriven : null,
            'milesDriven' => $milesDriven,
            'upcomingMaintenance' => $this->upcomingMaintenance($car),
        ]);
    }

    public function edit(Request $request, int $vehicle)
    {
        return view('car-ownership.vehicles.form', [
            'pageTitle' => 'Edit Vehicle',
            'seo' => $this->seo('Edit Vehicle'),
            'vehicle' => $this->ownedVehicle($request, $vehicle),
        ]);
    }

    public function update(Request $request, int $vehicle)
    {
        $car = $this->ownedVehicle($request, $vehicle);
        $data = $this->validatedVehicle($request);
        $data['vin'] = isset($data['vin']) ? strtoupper(trim($data['vin'])) : null;
        $car->update($data);

        return redirect()->route('car-ownership.vehicles.show', $car)->with('status', 'Vehicle details updated.');
    }

    public function destroy(Request $request, int $vehicle)
    {
        $car = $this->ownedVehicle($request, $vehicle);
        $car->delete();

        return redirect()->route('car-ownership.vehicles.index')->with('status', 'Vehicle and its records deleted.');
    }

    public function decodeVin(Request $request, NhtsaVinDecoder $decoder)
    {
        $data = $request->validate([
            'vin' => ['required', 'string', 'regex:/^[A-HJ-NPR-Z0-9]{17}$/i'],
        ]);

        try {
            return response()->json([
                'vehicle' => $decoder->decode(strtoupper($data['vin'])),
                'message' => 'Available specifications decoded. This is not a vehicle history report.',
            ]);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (ConnectionException|RequestException $exception) {
            Log::warning('NHTSA VIN lookup failed.', ['exception' => $exception::class]);

            return response()->json([
                'message' => 'VIN lookup is temporarily unavailable. You can enter the vehicle details manually.',
            ], 503);
        }
    }

    private function validatedVehicle(Request $request): array
    {
        $data = $request->validate([
            'make' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'year' => ['required', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'trim' => ['nullable', 'string', 'max:100'],
            'engine_type' => ['nullable', 'string', 'max:100'],
            'fuel_type' => ['required', Rule::in(['gasoline', 'diesel', 'hybrid', 'electric', 'plug_in_hybrid', 'other'])],
            'transmission' => ['nullable', 'string', 'max:50'],
            'vin' => ['nullable', 'string', 'regex:/^[A-HJ-NPR-Z0-9]{17}$/i'],
            'license_plate' => ['nullable', 'string', 'max:20'],
            'current_mileage' => ['required', 'integer', 'min:0', 'max:2000000'],
            'purchase_date' => ['nullable', 'date', 'before_or_equal:today'],
            'purchase_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'purchase_mileage' => ['nullable', 'integer', 'min:0', 'max:2000000'],
            'condition' => ['nullable', Rule::in(['excellent', 'good', 'fair', 'poor'])],
        ]);

        if (isset($data['purchase_mileage']) && $data['current_mileage'] < $data['purchase_mileage']) {
            throw ValidationException::withMessages([
                'current_mileage' => 'Current mileage cannot be lower than mileage at purchase.',
            ]);
        }

        return $data;
    }

    private function owner(Request $request): CarOwnershipUser
    {
        $owner = $request->user('car_ownership');
        abort_unless($owner instanceof CarOwnershipUser, 401);

        return $owner;
    }

    private function ownedVehicle(Request $request, int $id): CarOwnershipVehicle
    {
        return $this->owner($request)->vehicles()->whereKey($id)->firstOrFail();
    }

    private function upcomingMaintenance(CarOwnershipVehicle $vehicle)
    {
        return $vehicle->maintenanceSchedules()
            ->where(function ($query) use ($vehicle) {
                $query->where('next_due_date', '<=', now()->addDays(30)->toDateString())
                    ->orWhere('next_due_mileage', '<=', $vehicle->current_mileage + 500);
            })
            ->orderBy('next_due_date')
            ->get();
    }

    private function seo(string $title): array
    {
        return [
            'title' => $title.' | Car Ownership Assistant | '.config('app.name'),
            'description' => 'Manage your vehicle ownership records securely.',
            'canonical' => url()->current(),
            'robots' => 'noindex,nofollow',
        ];
    }
}
