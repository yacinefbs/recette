<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'vehicle_id', 'task_name', 'last_service_date', 'last_service_mileage', 'interval_days',
    'interval_miles', 'next_due_date', 'next_due_mileage', 'notes',
])]
class CarOwnershipMaintenanceSchedule extends Model
{
    protected $table = 'car_ownership_maintenance_schedules';

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(CarOwnershipVehicle::class, 'vehicle_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(CarOwnershipMaintenanceRecord::class, 'schedule_id');
    }

    protected function casts(): array
    {
        return [
            'last_service_date' => 'date',
            'last_service_mileage' => 'integer',
            'interval_days' => 'integer',
            'interval_miles' => 'integer',
            'next_due_date' => 'date',
            'next_due_mileage' => 'integer',
        ];
    }
}
