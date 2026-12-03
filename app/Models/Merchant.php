<?php

namespace App\Models;

use App\Enums\ParcelStatus;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Merchant extends Model
{

    protected $attributes = ['is_active' => true, 'notify_email' => true, 'payout_method' => 'bank'];

    protected $fillable = [
        'business_name', 'contact_name', 'email', 'phone', 'address', 'branch_id',
        'delivery_charge', 'payout_method', 'payout_details', 'notify_email', 'is_active',
    ];

    protected $casts = [
        'delivery_charge' => 'decimal:2',
        'notify_email' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function parcels(): HasMany
    {
        return $this->hasMany(Parcel::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function owner(): HasOne
    {
        return $this->hasOne(User::class)->where('role', Role::Merchant)->oldestOfMany();
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    /** Delivered parcels not yet attached to a payout. */
    public function unpaidParcels()
    {
        return $this->parcels()->where('status', ParcelStatus::Delivered)->whereNull('merchant_payout_id')->where('delivered_at', '<=', now());
    }

    /** Net amount owed to the merchant: COD collected minus delivery charges. */
    public function unpaidBalance(): float
    {
        $row = $this->unpaidParcels()->selectRaw('COALESCE(SUM(cod_amount),0) as cod, COALESCE(SUM(delivery_charge),0) as charge')->first();

        return round((float) $row->cod - (float) $row->charge, 2);
    }

    /** Delivery charge for a parcel of the given weight. */
    public function chargeFor(float $weight): float
    {
        $base = (float) ($this->delivery_charge ?? Setting::get('delivery_base_charge', 5));
        $included = (float) Setting::get('delivery_included_kg', 1);
        $perKg = (float) Setting::get('delivery_per_kg', 1);
        $extra = max(0, ceil($weight - $included));

        return round($base + $extra * $perKg, 2);
    }
}
