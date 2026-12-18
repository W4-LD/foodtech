<?php

namespace App\Livewire\Admin;

use App\Models\Meal;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.staff')]
#[Title('Meals')]
class Meals extends Component
{
    public string $search = '';

    public function toggle(int $id, string $field): void
    {
        abort_unless(in_array($field, ['is_active', 'is_featured', 'in_standard_plan'], true), 422);
        $m = Meal::query()->findOrFail($id);
        $m->update([$field => ! $m->{$field}]);
    }

    public function render()
    {
        $meals = Meal::query()->with(['category', 'ingredients'])->withCount('ingredients')
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', "%{$this->search}%"))->orderBy('sort_order')->get();

        return view('livewire.admin.meals', ['meals' => $meals]);
    }
}
