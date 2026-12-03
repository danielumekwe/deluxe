<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{

    protected $attributes = ['is_active' => true];

    protected $fillable = ['name', 'code', 'city', 'address', 'phone', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function parcels(): HasMany
    {
        return $this->hasMany(Parcel::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function riders(): HasMany
    {
        return $this->users()->where('role', Role::Rider);
    }

    public function merchants(): HasMany
    {
        return $this->hasMany(Merchant::class);
    }
}
