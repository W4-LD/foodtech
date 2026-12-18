<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Driver extends Model
{
    protected $fillable = ['user_id', 'vehicle_type', 'vehicle_plate', 'is_available', 'last_lat', 'last_lng', 'last_seen_at'];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'last_lat' => 'float',
            'last_lng' => 'float',
            'last_seen_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(DeliveryAssignment::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(DriverLocation::class);
    }

    /** Deliveries still in progress (assigned, accepted or started). */
    public function activeAssignments(): HasMany
    {
        return $this->assignments()->whereIn('status', ['assigned', 'accepted', 'started']);
    }
}
