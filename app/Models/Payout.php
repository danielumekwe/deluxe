<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Payout extends Model
{
    public const METHODS = [
        'bank' => 'Bank Transfer',
        'mobile_money' => 'Mobile Money',
        'cash' => 'Cash',
    ];

    protected $fillable = [
        'reference', 'type', 'merchant_id', 'rider_id', 'amount', 'parcel_count', 'method',
        'status', 'transaction_ref', 'note', 'created_by', 'paid_by', 'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public static function generateReference(string $type): string
    {
        return ($type === 'merchant' ? 'MP' : 'RP').now()->format('ymd').strtoupper(Str::random(6));
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function rider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rider_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function parcels(): HasMany
    {
        return $this->hasMany(Parcel::class, $this->type === 'merchant' ? 'merchant_payout_id' : 'rider_payout_id');
    }

    public function payeeName(): string
    {
        return $this->type === 'merchant'
            ? ($this->merchant?->business_name ?? '—')
            : ($this->rider?->name ?? '—');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isAdmin() => $query,
            $user->role->isBranch() => $query->where('type', 'rider')->whereHas('rider', fn ($q) => $q->where('branch_id', $user->branch_id)),
            $user->role === \App\Enums\Role::Merchant => $query->where('merchant_id', $user->merchant_id),
            $user->role === \App\Enums\Role::Rider => $query->where('rider_id', $user->id),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
