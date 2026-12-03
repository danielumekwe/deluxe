<?php

namespace App\Models;

use App\Enums\ParcelStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParcelEvent extends Model
{
    protected $fillable = ['parcel_id', 'status', 'title', 'location', 'note', 'is_public', 'user_id'];

    protected $casts = [
        'status' => ParcelStatus::class,
        'is_public' => 'boolean',
    ];

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
