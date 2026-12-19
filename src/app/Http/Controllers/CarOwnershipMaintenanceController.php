<?php

namespace App\Http\Controllers;

use App\Models\CarOwnershipMaintenanceSchedule;
use App\Models\CarOwnershipUser;
use App\Models\CarOwnershipVehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CarOwnershipMaintenanceController extends Controller
{
    public function index(Request $request, int $vehicle)
    {
        $car = $this->ownedVehicle($request, $vehicle);

        return view('car-ownership.maintenance.index', [
            'pageTitle' => 'Maintenance | '.$car->year.' '.$car->make.' '.$car->model,
            'seo' => $this->seo('Vehicle maintenance'),
            'vehicle' => $car,
            'schedules' => $car->maintenanceSchedules()->orderByRaw('next_due_date IS NULL')->orderBy('next_due_date')->get(),
            'records' => $car->maintenanceRecords()->orderByDesc('service_date')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function storeSchedule(Request $request, int $vehicle)
    {
        $car = $this->ownedVehicle($request, $vehicle);
        $car->maintenanceSchedules()->create($this->scheduleData($request));

        return redirect()->route('car-ownership.vehicles.maintenance.index', $car)->with('status', 'Maintenance schedule saved.');
    }

    public function updateSchedule(Request $request, int $vehicle, int $schedule)
    {
        $car = $this->ownedVehicle($request, $vehicle);
        $record = $car->maintenanceSchedules()->whereKey($schedule)->firstOrFail();
        $record->update($this->scheduleData($request));

        return redirect()->route('car-ownership.vehicles.maintenance.index', $car)->with('status', 'Maintenance schedule updated.');
    }

    public function destroySchedule(Request $request, int $vehicle, int $schedule)
    {
        $car = $this->ownedVehicle($request, $vehicle);
        $car->maintenanceSchedules()->whereKey($schedule)->firstOrFail()->delete();

        return redirect()->route('car-ownership.vehicles.maintenance.index', $car)->with('status', 'Maintenance schedule deleted. Service history is kept.');
    }

    public function storeRecord(Request $request, int $vehicle)
    {
        $car = $this->ownedVehicle($request, $vehicle);
        $data = $request->validate([
            'schedule_id' => ['nullable', 'integer'],
            'task_name' => ['required', 'string', 'max:160'],
            'service_date' => ['required', 'date', 'before_or_equal:today'],
            'mileage' => ['nullable', 'integer', 'min:0', 'max:2000000'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $schedule = null;
        if (! empty($data['schedule_id'])) {
            $schedule = $car->maintenanceSchedules()->whereKey($data['schedule_id'])->firstOrFail();
            $data['task_name'] = $schedule->task_name;
        }

        DB::transaction(function () use ($car, $data, $schedule) {
            $record = $car->maintenanceRecords()->create([
                'schedule_id' => $schedule?->id,
                'task_name' => $data['task_name'],
                'service_date' => $data['service_date'],
                'mileage' => $data['mileage'] ?? null,
                'cost' => $data['cost'] ?? 0,
                'notes' => $data['notes'] ?? null,
            ]);

            if ((float) ($data['cost'] ?? 0) > 0) {
                $car->expenses()->create([
                    'category' => 'maintenance',
                    'amount' => $data['cost'],
                    'occurred_on' => $data['service_date'],
                    'mileage' => $data['mileage'] ?? null,
                    'description' => 'Maintenance: '.$data['task_name'],
                    'source' => 'maintenance_tracker',
                ]);
            }

            if ($schedule) {
                $schedule->update([
                    'last_service_date' => $data['service_date'],
                    'last_service_mileage' => $data['mileage'] ?? $schedule->last_service_mileage,
                    'next_due_date' => $schedule->interval_days
                        ? \Illuminate\Support\Carbon::parse($data['service_date'])->addDays($schedule->interval_days)->toDateString()
                        : $schedule->next_due_date,
                    'next_due_mileage' => $schedule->interval_miles && isset($data['mileage'])
                        ? (int) $data['mileage'] + $schedule->interval_miles
                        : $schedule->next_due_mileage,
                ]);
            }

            if (! empty($data['mileage']) && $data['mileage'] > $car->current_mileage) {
                $car->update(['current_mileage' => $data['mileage']]);
            }
        });

        return redirect()->route('car-ownership.vehicles.maintenance.index', $car)->with('status', 'Service record saved.');
    }

    private function scheduleData(Request $request): array
    {
        $data = $request->validate([
            'task_name' => ['required', 'string', 'max:160'],
            'last_service_date' => ['nullable', 'date', 'before_or_equal:today'],
            'last_service_mileage' => ['nullable', 'integer', 'min:0', 'max:2000000'],
            'interval_days' => ['nullable', 'integer', 'min:1', 'max:36500'],
            'interval_miles' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'next_due_date' => ['nullable', 'date'],
            'next_due_mileage' => ['nullable', 'integer', 'min:0', 'max:2000000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if (empty($data['next_due_date']) && ! empty($data['interval_days']) && ! empty($data['last_service_date'])) {
            $data['next_due_date'] = \Illuminate\Support\Carbon::parse($data['last_service_date'])
                ->addDays($data['interval_days'])->toDateString();
        }
        if (empty($data['next_due_mileage']) && ! empty($data['interval_miles']) && isset($data['last_service_mileage'])) {
            $data['next_due_mileage'] = $data['last_service_mileage'] + $data['interval_miles'];
        }

        if (empty($data['next_due_date']) && empty($data['next_due_mileage'])) {
            throw ValidationException::withMessages([
                'next_due_date' => 'Enter a next due date or mileage, or provide a service date/mileage and interval.',
            ]);
        }

        return $data;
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
            'description' => 'Manage maintenance intervals and service history for your private vehicle.',
            'canonical' => url()->current(),
            'robots' => 'noindex,nofollow',
        ];
    }
}
