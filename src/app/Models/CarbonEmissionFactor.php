<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarbonEmissionFactor extends Model
{
    protected $fillable = [
        'country_id',
        'source_id',
        'category',
        'activity_type',
        'fuel_type',
        'unit',
        'factor_value',
        'factor_unit',
        'co2_value',
        'ch4_value',
        'n2o_value',
        'reference_year',
        'valid_from',
        'valid_until',
    ];

    protected function casts(): array
    {
        return [
            'factor_value' => 'float',
            'co2_value' => 'float',
            'ch4_value' => 'float',
            'n2o_value' => 'float',
            'reference_year' => 'integer',
            'valid_from' => 'date',
            'valid_until' => 'date',
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(CarbonCountry::class, 'country_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(CarbonEmissionSource::class, 'source_id');
    }
}
