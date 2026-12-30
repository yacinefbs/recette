<?php

namespace App\Models;

use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class CarOwnershipUser extends Authenticatable implements MustVerifyEmail
{
    use HasFactory;
    use MustVerifyEmailTrait;
    use Notifiable;

    protected $table = 'car_ownership_users';

    public function vehicles()
    {
        return $this->hasMany(CarOwnershipVehicle::class, 'owner_id');
    }

    public function homeMaintenanceProperties(): HasMany
    {
        return $this->hasMany(HomeMaintenanceProperty::class, 'owner_id');
    }

    public function homeMaintenanceTasks(): HasMany
    {
        return $this->hasMany(HomeMaintenanceTask::class, 'owner_id');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
