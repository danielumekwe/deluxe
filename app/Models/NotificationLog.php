<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationLog extends Model
{
    protected $fillable = ['parcel_id', 'channel', 'recipient', 'message', 'status'];

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }
}
