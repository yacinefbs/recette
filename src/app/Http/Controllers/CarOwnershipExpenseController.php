<?php

namespace App\Http\Controllers;

use App\Models\CarOwnershipExpense;
use App\Models\CarOwnershipUser;
use App\Models\CarOwnershipVehicle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CarOwnershipExpenseController extends Controller
{
    public function index(Request $request, int $vehicle)
    {
        $car = $this->ownedVehicle($request, $vehicle);

        return view('car-ownership.expenses.index', [
            'pageTitle' => 'Expenses | '.$car->year.' '.$car->make.' '.$car->model,
            'seo' => $this->seo('Vehicle expenses'),
            'vehicle' => $car,
            'expenses' => $car->expenses()->orderByDesc('occurred_on')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function store(Request $request, int $vehicle)
    {
        $car = $this->ownedVehicle($request, $vehicle);
        $data = $this->validatedExpense($request);
        $data['source'] = 'manual';
        $car->expenses()->create($data);

        if (! empty($data['mileage']) && $data['mileage'] > $car->current_mileage) {
            $car->update(['current_mileage' => $data['mileage']]);
        }

        return redirect()->route('car-ownership.vehicles.expenses.index', $car)->with('status', 'Expense recorded.');
    }

    public function update(Request $request, int $vehicle, int $expense)
    {
        $car = $this->ownedVehicle($request, $vehicle);
        $record = $car->expenses()->whereKey($expense)->where('source', 'manual')->firstOrFail();
        $record->update($this->validatedExpense($request));

        return redirect()->route('car-ownership.vehicles.expenses.index', $car)->with('status', 'Expense updated.');
    }

    public function destroy(Request $request, int $vehicle, int $expense)
    {
        $car = $this->ownedVehicle($request, $vehicle);
        $car->expenses()->whereKey($expense)->where('source', 'manual')->firstOrFail()->delete();

        return redirect()->route('car-ownership.vehicles.expenses.index', $car)->with('status', 'Expense deleted.');
    }

    private function validatedExpense(Request $request): array
    {
        return $request->validate([
            'category' => ['required', Rule::in(['fuel', 'maintenance', 'repairs', 'insurance', 'registration', 'tires', 'parking', 'tolls', 'cleaning', 'financing', 'other'])],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'mileage' => ['nullable', 'integer', 'min:0', 'max:2000000'],
            'description' => ['nullable', 'string', 'max:255'],
            'service_provider' => ['nullable', 'string', 'max:160'],
        ]);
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
            'description' => 'Track and manage your private vehicle records.',
            'canonical' => url()->current(),
            'robots' => 'noindex,nofollow',
        ];
    }
}
