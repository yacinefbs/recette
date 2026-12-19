<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['vehicle_id', 'category', 'amount', 'occurred_on', 'mileage', 'description', 'service_provider', 'source'])]
class CarOwnershipExpense extends Model
{
    protected $table = 'car_ownership_expenses';

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(CarOwnershipVehicle::class, 'vehicle_id');
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'occurred_on' => 'date',
            'mileage' => 'integer',
        ];
    }
}
