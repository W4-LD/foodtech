<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedMeal extends Model
{
    protected $fillable = ['user_id', 'name', 'ingredients'];

    protected function casts(): array
    {
        return ['ingredients' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
