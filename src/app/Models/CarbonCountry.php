<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarbonCountry extends Model
{
    protected $fillable = ['iso_code', 'name', 'slug', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function emissionFactors(): HasMany
    {
        return $this->hasMany(CarbonEmissionFactor::class, 'country_id');
    }
}
