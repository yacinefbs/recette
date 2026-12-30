<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'owner_id', 'property_id', 'title', 'description', 'category', 'due_date', 'completed_at',
    'next_due_date', 'estimated_cost', 'priority', 'status', 'notes',
])]
class HomeMaintenanceTask extends Model
{
    protected $table = 'home_maintenance_tasks';

    public function owner(): BelongsTo
    {
        return $this->belongsTo(CarOwnershipUser::class, 'owner_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(HomeMaintenanceProperty::class, 'property_id');
    }

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
            'next_due_date' => 'date',
            'estimated_cost' => 'decimal:2',
        ];
    }
}
