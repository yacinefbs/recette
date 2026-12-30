<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'owner_id', 'name', 'property_type', 'address', 'zip_code', 'year_built', 'square_feet',
    'floors', 'bedrooms', 'bathrooms', 'heating_type', 'cooling_type', 'roof_type',
    'garage_available', 'ownership_type',
])]
class HomeMaintenanceProperty extends Model
{
    protected $table = 'home_maintenance_properties';

    public function owner(): BelongsTo
    {
        return $this->belongsTo(CarOwnershipUser::class, 'owner_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(HomeMaintenanceTask::class, 'property_id');
    }

    protected function casts(): array
    {
        return [
            'year_built' => 'integer',
            'square_feet' => 'integer',
            'floors' => 'integer',
            'bedrooms' => 'integer',
            'bathrooms' => 'decimal:1',
            'garage_available' => 'boolean',
        ];
    }
}
