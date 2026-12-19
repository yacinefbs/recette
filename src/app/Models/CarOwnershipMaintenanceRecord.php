<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['vehicle_id', 'schedule_id', 'task_name', 'service_date', 'mileage', 'cost', 'notes'])]
class CarOwnershipMaintenanceRecord extends Model
{
    protected $table = 'car_ownership_maintenance_records';

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(CarOwnershipVehicle::class, 'vehicle_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(CarOwnershipMaintenanceSchedule::class, 'schedule_id');
    }

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'mileage' => 'integer',
            'cost' => 'decimal:2',
        ];
    }
}
