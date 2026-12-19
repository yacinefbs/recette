<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'vehicle_id', 'expense_id', 'fuel_type', 'filled_on', 'mileage', 'quantity',
    'quantity_unit', 'price_per_unit', 'total_cost', 'full_tank', 'station',
])]
class CarOwnershipFuelRecord extends Model
{
    protected $table = 'car_ownership_fuel_records';

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(CarOwnershipVehicle::class, 'vehicle_id');
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(CarOwnershipExpense::class, 'expense_id');
    }

    protected function casts(): array
    {
        return [
            'filled_on' => 'date',
            'mileage' => 'integer',
            'quantity' => 'decimal:3',
            'price_per_unit' => 'decimal:4',
            'total_cost' => 'decimal:2',
            'full_tank' => 'boolean',
        ];
    }
}
