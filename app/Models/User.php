<?php

namespace App\Models;

use App\Enums\ParcelStatus;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'password', 'role', 'branch_id', 'merchant_id', 'commission_type', 'commission_value', 'dashboard_widgets', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['is_active' => true];


    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'commission_value' => 'decimal:2',
            'dashboard_widgets' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function riderParcels(): HasMany
    {
        return $this->hasMany(Parcel::class, 'rider_id');
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /** Commission earned for delivering the given parcel. */
    public function commissionFor(Parcel $parcel): float
    {
        $type = $this->commission_type ?: Setting::get('rider_commission_type', 'flat');
        $value = (float) ($this->commission_value ?? Setting::get('rider_commission_value', 2));

        $amount = $type === 'percent'
            ? round((float) $parcel->delivery_charge * $value / 100, 2)
            : $value;

        return $amount;
    }

    /** Delivered commission not yet attached to a payout. */
    public function unpaidCommission(): float
    {
        return (float) $this->riderParcels()
            ->where('status', ParcelStatus::Delivered)
            ->whereNull('rider_payout_id')
            ->sum('rider_commission');
    }

    public function commissionLabel(): string
    {
        $type = $this->commission_type ?: Setting::get('rider_commission_type', 'flat');
        $value = $this->commission_value ?? Setting::get('rider_commission_value', 2);

        return $type === 'percent' ? rtrim(rtrim(number_format((float) $value, 2), '0'), '.').'% of charge' : money($value).' / delivery';
    }
}
