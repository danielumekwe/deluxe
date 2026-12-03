<?php

namespace App\Models;

use App\Enums\ParcelStatus;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Parcel extends Model
{
    public const CATEGORIES = [
        'document' => 'Document',
        'package' => 'Package',
        'fragile' => 'Fragile',
        'electronics' => 'Electronics',
        'clothing' => 'Clothing',
        'food' => 'Food & Perishables',
    ];

    protected $fillable = [
        'tracking_code', 'merchant_id', 'branch_id', 'rider_id', 'created_by', 'merchant_reference',
        'pickup_address', 'recipient_name', 'recipient_phone', 'recipient_email', 'recipient_address',
        'recipient_city', 'category', 'weight', 'description', 'cod_amount', 'delivery_charge',
        'rider_commission', 'status', 'delivered_at', 'merchant_payout_id', 'rider_payout_id',
    ];

    protected $casts = [
        'status' => ParcelStatus::class,
        'weight' => 'decimal:2',
        'cod_amount' => 'decimal:2',
        'delivery_charge' => 'decimal:2',
        'rider_commission' => 'decimal:2',
        'delivered_at' => 'datetime',
    ];

    public static function generateTrackingCode(): string
    {
        do {
            $code = 'DLX'.now()->format('ymd').strtoupper(Str::random(5));
        } while (static::where('tracking_code', $code)->exists());

        return $code;
    }

    public function getRouteKeyName(): string
    {
        return 'tracking_code';
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function rider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rider_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ParcelEvent::class)->latest('id');
    }

    public function merchantPayout(): BelongsTo
    {
        return $this->belongsTo(Payout::class, 'merchant_payout_id');
    }

    public function riderPayout(): BelongsTo
    {
        return $this->belongsTo(Payout::class, 'rider_payout_id');
    }

    /** Limit a query to the parcels the user's panel may see. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->role === Role::Admin => $query,
            $user->role->isBranch() => $query->where('branch_id', $user->branch_id),
            $user->role->isMerchant() => $query->where('merchant_id', $user->merchant_id),
            $user->role === Role::Rider => $query->where('rider_id', $user->id),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $like = '%'.$term.'%';
            $q->where('tracking_code', 'like', $like)
                ->orWhere('merchant_reference', 'like', $like)
                ->orWhere('recipient_name', 'like', $like)
                ->orWhere('recipient_phone', 'like', $like)
                ->orWhere('recipient_city', 'like', $like);
        });
    }

    public function merchantNet(): float
    {
        return round((float) $this->cod_amount - (float) $this->delivery_charge, 2);
    }

    public function isEditableDetails(): bool
    {
        return $this->status === ParcelStatus::Pending;
    }
}
