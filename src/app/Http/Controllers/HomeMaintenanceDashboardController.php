<?php

namespace App\Http\Controllers;

use App\Models\HomeMaintenanceProperty;
use App\Models\HomeMaintenanceTask;
use App\Support\HomeMaintenanceContent;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class HomeMaintenanceDashboardController extends Controller
{
    public function index(Request $request)
    {
        $owner = $request->user('car_ownership');
        $today = Carbon::today();
        $properties = $owner->homeMaintenanceProperties()->withCount('tasks')->orderBy('name')->get();
        $tasks = $owner->homeMaintenanceTasks()
            ->with('property')
            ->orderByRaw('CASE WHEN completed_at IS NULL THEN 0 ELSE 1 END')
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_date')
            ->orderByDesc('created_at')
            ->limit(30)
            ->get();

        return view('home-maintenance.dashboard', [
            'pageTitle' => 'My Home Maintenance',
            'properties' => $properties,
            'tasks' => $tasks,
            'stats' => [
                'properties' => $properties->count(),
                'pending' => $owner->homeMaintenanceTasks()->whereNull('completed_at')->count(),
                'overdue' => $owner->homeMaintenanceTasks()
                    ->whereNull('completed_at')->whereDate('due_date', '<', $today)->count(),
                'due_soon' => $owner->homeMaintenanceTasks()
                    ->whereNull('completed_at')->whereBetween('due_date', [$today, $today->copy()->addDays(30)])->count(),
            ],
            'seo' => [
                'title' => 'My Home Maintenance | TopicTrail',
                'description' => 'Manage your properties and home maintenance tasks.',
                'canonical' => route('home-maintenance.dashboard'),
                'robots' => 'noindex,nofollow',
            ],
        ]);
    }

    public function createProperty()
    {
        return view('home-maintenance.property-form', [
            'pageTitle' => 'Add a Property',
            'property' => new HomeMaintenanceProperty,
            'formAction' => route('home-maintenance.properties.store'),
            'method' => 'POST',
            'propertyTypes' => $this->propertyTypes(),
        ]);
    }

    public function storeProperty(Request $request)
    {
        $request->user('car_ownership')->homeMaintenanceProperties()->create($this->validateProperty($request));

        return redirect()->route('home-maintenance.dashboard')->with('status', 'Property added.');
    }

    public function editProperty(Request $request, int $property)
    {
        $property = $request->user('car_ownership')->homeMaintenanceProperties()->findOrFail($property);

        return view('home-maintenance.property-form', [
            'pageTitle' => 'Edit Property',
            'property' => $property,
            'formAction' => route('home-maintenance.properties.update', $property),
            'method' => 'PATCH',
            'propertyTypes' => $this->propertyTypes(),
        ]);
    }

    public function updateProperty(Request $request, int $property)
    {
        $property = $request->user('car_ownership')->homeMaintenanceProperties()->findOrFail($property);
        $property->update($this->validateProperty($request));

        return redirect()->route('home-maintenance.dashboard')->with('status', 'Property updated.');
    }

    public function destroyProperty(Request $request, int $property)
    {
        $request->user('car_ownership')->homeMaintenanceProperties()->findOrFail($property)->delete();

        return redirect()->route('home-maintenance.dashboard')->with('status', 'Property and its tasks deleted.');
    }

    public function createTask(Request $request)
    {
        $owner = $request->user('car_ownership');
        $properties = $owner->homeMaintenanceProperties()->orderBy('name')->get();

        if ($properties->isEmpty()) {
            return redirect()->route('home-maintenance.properties.create')
                ->with('status', 'Add a property before creating maintenance tasks.');
        }

        return view('home-maintenance.task-form', [
            'pageTitle' => 'Add a Maintenance Task',
            'task' => new HomeMaintenanceTask,
            'properties' => $properties,
            'formAction' => route('home-maintenance.tasks.store'),
            'method' => 'POST',
            'categories' => HomeMaintenanceContent::CATEGORIES,
        ]);
    }

    public function storeTask(Request $request)
    {
        $owner = $request->user('car_ownership');
        $data = $this->validateTask($request);
        $owner->homeMaintenanceProperties()->findOrFail($data['property_id']);
        unset($data['completed_date']);

        $owner->homeMaintenanceTasks()->create($data + ['status' => 'pending']);

        return redirect()->route('home-maintenance.dashboard')->with('status', 'Maintenance task added.');
    }

    public function editTask(Request $request, int $task)
    {
        $owner = $request->user('car_ownership');
        $task = $owner->homeMaintenanceTasks()->with('property')->findOrFail($task);

        return view('home-maintenance.task-form', [
            'pageTitle' => 'Edit a Maintenance Task',
            'task' => $task,
            'properties' => $owner->homeMaintenanceProperties()->orderBy('name')->get(),
            'formAction' => route('home-maintenance.tasks.update', $task),
            'method' => 'PATCH',
            'categories' => HomeMaintenanceContent::CATEGORIES,
        ]);
    }

    public function updateTask(Request $request, int $task)
    {
        $owner = $request->user('car_ownership');
        $task = $owner->homeMaintenanceTasks()->findOrFail($task);
        $data = $this->validateTask($request);
        $owner->homeMaintenanceProperties()->findOrFail($data['property_id']);
        $completedDate = $data['completed_date'] ?? null;
        unset($data['completed_date']);
        $data['completed_at'] = $completedDate ? Carbon::parse($completedDate)->endOfDay() : null;
        $data['status'] = $completedDate ? 'completed' : 'pending';
        $task->update($data);

        return redirect()->route('home-maintenance.dashboard')->with('status', 'Maintenance task updated.');
    }

    public function destroyTask(Request $request, int $task)
    {
        $request->user('car_ownership')->homeMaintenanceTasks()->findOrFail($task)->delete();

        return redirect()->route('home-maintenance.dashboard')->with('status', 'Maintenance task deleted.');
    }

    private function validateProperty(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'property_type' => ['required', Rule::in(array_keys($this->propertyTypes()))],
            'address' => ['nullable', 'string', 'max:255'],
            'zip_code' => ['nullable', 'string', 'max:20'],
            'year_built' => ['nullable', 'integer', 'min:1600', 'max:'.(now()->year + 1)],
            'square_feet' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'floors' => ['nullable', 'integer', 'min:1', 'max:100'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'bathrooms' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'heating_type' => ['nullable', 'string', 'max:60'],
            'cooling_type' => ['nullable', 'string', 'max:60'],
            'roof_type' => ['nullable', 'string', 'max:60'],
            'ownership_type' => ['required', Rule::in(['owner', 'tenant', 'landlord'])],
            'garage_available' => ['sometimes', 'boolean'],
        ]) + ['garage_available' => $request->boolean('garage_available')];
    }

    private function validateTask(Request $request): array
    {
        return $request->validate([
            'property_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', Rule::in(array_keys(HomeMaintenanceContent::CATEGORIES))],
            'due_date' => ['nullable', 'date'],
            'completed_date' => ['nullable', 'date', 'before_or_equal:today'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'priority' => ['required', Rule::in(['low', 'normal', 'high'])],
            'notes' => ['nullable', 'string', 'max:4000'],
        ]);
    }

    private function propertyTypes(): array
    {
        return [
            'single_family' => 'Single-family home',
            'apartment' => 'Apartment / condo',
            'townhouse' => 'Townhouse',
            'duplex' => 'Duplex / multi-family',
            'mobile_home' => 'Mobile / manufactured home',
            'other' => 'Other',
        ];
    }
}
