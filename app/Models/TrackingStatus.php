<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A custom tracking update (e.g. "Held at customs") that is logged without changing the parcel's core status. */
class TrackingStatus extends Model
{
    protected $fillable = ['name', 'description', 'is_public', 'notify_customer', 'rider_can_use', 'is_active', 'sort_order'];

    protected $attributes = ['is_public' => true, 'notify_customer' => false, 'rider_can_use' => false, 'is_active' => true, 'sort_order' => 0];

    protected $casts = [
        'is_public' => 'boolean',
        'notify_customer' => 'boolean',
        'rider_can_use' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function scopeAvailableTo(Builder $query, User $user): Builder
    {
        return $query->where('is_active', true)
            ->when($user->role === \App\Enums\Role::Rider, fn ($q) => $q->where('rider_can_use', true))
            ->orderBy('sort_order')->orderBy('name');
    }
}
