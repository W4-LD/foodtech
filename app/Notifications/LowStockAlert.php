<?php

namespace App\Notifications;

use App\Enums\RoleName;
use App\Models\Ingredient;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class LowStockAlert extends Notification
{
    use Queueable;

    public function __construct(public Ingredient $ingredient) {}

    /** @param  list<int>  $ingredientIds */
    public static function sendFor(array $ingredientIds): void
    {
        $staff = User::query()->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->whereIn('name', [RoleName::Admin->value, RoleName::Chef->value]))->get();
        foreach (Ingredient::query()->with('stock')->whereIn('id', $ingredientIds)->get() as $ing) {
            NotificationFacade::send($staff, new self($ing));
        }
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $qty = (float) ($this->ingredient->stock?->quantity ?? 0);

        return [
            'ingredient_id' => $this->ingredient->id,
            'title' => "Low stock: {$this->ingredient->name}",
            'body' => rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.').' '.$this->ingredient->unitLabel().' left.',
        ];
    }
}
