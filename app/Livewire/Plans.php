<?php

namespace App\Livewire;

use App\Models\MealPackage;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Meal plans')]
class Plans extends Component
{
    public function render()
    {
        return view('livewire.plans', ['packages' => MealPackage::query()->where('is_active', true)->orderBy('sort_order')->get()]);
    }
}
