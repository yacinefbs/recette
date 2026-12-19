<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'owner_id', 'make', 'model', 'year', 'trim', 'engine_type', 'fuel_type', 'transmission',
    'vin', 'license_plate', 'current_mileage', 'purchase_date', 'purchase_price',
    'purchase_mileage', 'condition',
])]
class CarOwnershipVehicle extends Model
{
    protected $table = 'car_ownership_vehicles';

    public function owner(): BelongsTo
    {
        return $this->belongsTo(CarOwnershipUser::class, 'owner_id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(CarOwnershipExpense::class, 'vehicle_id');
    }

    public function maintenanceSchedules(): HasMany
    {
        return $this->hasMany(CarOwnershipMaintenanceSchedule::class, 'vehicle_id');
    }

    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(CarOwnershipMaintenanceRecord::class, 'vehicle_id');
    }

    public function fuelRecords(): HasMany
    {
        return $this->hasMany(CarOwnershipFuelRecord::class, 'vehicle_id');
    }

    protected function casts(): array
    {
        return [
            'vin' => 'encrypted',
            'license_plate' => 'encrypted',
            'year' => 'integer',
            'current_mileage' => 'integer',
            'purchase_mileage' => 'integer',
            'purchase_date' => 'date',
            'purchase_price' => 'decimal:2',
        ];
    }
}
