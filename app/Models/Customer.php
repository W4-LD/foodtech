<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Customer extends Model
{
    protected $fillable = [
        'user_id', 'default_address', 'default_lat', 'default_lng', 'delivery_instructions',
        'calorie_goal', 'protein_goal', 'carbs_goal', 'fat_goal', 'preferred_proteins', 'excluded_ingredient_ids',
    ];

    protected function casts(): array
    {
        return [
            'default_lat' => 'float',
            'default_lng' => 'float',
            'preferred_proteins' => 'array',
            'excluded_ingredient_ids' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
