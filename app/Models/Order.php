<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'code', 'tracking_token_hash', 'user_id', 'subscription_id', 'type', 'status', 'customer_name',
        'customer_phone', 'customer_email', 'delivery_address', 'delivery_lat', 'delivery_lng',
        'delivery_instructions', 'preferred_delivery_at', 'time_slot', 'subtotal_cents', 'delivery_fee_cents',
        'total_cents', 'currency', 'total_calories', 'total_protein', 'total_carbs', 'total_fat', 'total_weight_g',
        'notes', 'cancel_reason', 'confirmed_at', 'ready_at', 'out_for_delivery_at', 'delivered_at', 'cancelled_at',
    ];

    protected $hidden = ['tracking_token_hash'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'delivery_lat' => 'float',
            'delivery_lng' => 'float',
            'preferred_delivery_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'ready_at' => 'datetime',
            'out_for_delivery_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'subtotal_cents' => 'integer',
            'delivery_fee_cents' => 'integer',
            'total_cents' => 'integer',
            'total_calories' => 'float',
            'total_protein' => 'float',
            'total_carbs' => 'float',
            'total_fat' => 'float',
            'total_weight_g' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    public function assignment(): HasOne
    {
        return $this->hasOne(DeliveryAssignment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function plateCount(): int
    {
        return (int) $this->items->sum('quantity');
    }

    public function isGuest(): bool
    {
        return $this->user_id === null;
    }

    /** Public channel name for live updates; derived from the secret token hash. */
    public function trackingChannel(): string
    {
        return 'tracking.'.$this->tracking_token_hash;
    }
}
