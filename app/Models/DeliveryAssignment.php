<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DeliveryAssignment extends Model
{
    protected $fillable = [
        'order_id', 'driver_id', 'assigned_by', 'status', 'accepted_at', 'started_at', 'delivered_at',
        'problem_report', 'problem_reported_at',
    ];

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
            'started_at' => 'datetime',
            'delivered_at' => 'datetime',
            'problem_reported_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(DriverLocation::class)->orderBy('recorded_at');
    }

    public function latestLocation(): HasOne
    {
        return $this->hasOne(DriverLocation::class)->latestOfMany('recorded_at');
    }

    public function isSharingLocation(): bool
    {
        return $this->status === 'started';
    }
}
