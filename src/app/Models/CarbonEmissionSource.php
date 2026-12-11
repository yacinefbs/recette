<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarbonEmissionSource extends Model
{
    protected $fillable = ['name', 'provider', 'url', 'license', 'methodology'];

    public function emissionFactors(): HasMany
    {
        return $this->hasMany(CarbonEmissionFactor::class, 'source_id');
    }
}
