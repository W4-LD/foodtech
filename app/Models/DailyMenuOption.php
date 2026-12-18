<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyMenuOption extends Model
{
    protected $fillable = ['date', 'position', 'meal_id'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function meal(): BelongsTo
    {
        return $this->belongsTo(Meal::class);
    }
}
