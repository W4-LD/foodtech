<?php

namespace App\Livewire\Admin;

use App\Models\MealPackage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.staff')]
#[Title('Subscription packages')]
class Packages extends Component
{
    use \App\Livewire\Concerns\EditsTranslations;

    public array $packages = [];

    public function mount(): void
    {
        $this->packages = MealPackage::query()->orderBy('sort_order')->get()->mapWithKeys(fn ($p) => [$p->id => [
            'type' => $p->type->label(), 'name' => $p->name, 'tagline' => (string) $p->tagline, 'description' => (string) $p->description,
            'meals_count' => $p->meals_count, 'price' => $p->price_cents / 100, 'duration_days' => $p->duration_days,
            'features' => implode("\n", $p->features ?? []), 'customization' => (string) $p->customization,
            'delivery_conditions' => (string) $p->delivery_conditions, 'is_active' => $p->is_active, 'sort_order' => $p->sort_order,
            'tr' => $this->translationsOf($p, ['name', 'tagline', 'description', 'features', 'customization', 'delivery_conditions']),
        ]])->all();
    }

    public function save(int $id): void
    {
        $this->validate([
            "packages.$id.name" => 'required|string|max:100',
            "packages.$id.tagline" => 'nullable|string|max:150',
            "packages.$id.description" => 'nullable|string|max:2000',
            "packages.$id.meals_count" => 'required|integer|min:1|max:200',
            "packages.$id.price" => 'required|numeric|min:0|max:100000',
            "packages.$id.duration_days" => 'required|integer|min:1|max:365',
            "packages.$id.features" => 'nullable|string|max:2000',
            "packages.$id.customization" => 'nullable|string|max:500',
            "packages.$id.delivery_conditions" => 'nullable|string|max:1000',
            "packages.$id.is_active" => 'boolean',
            "packages.$id.sort_order" => 'integer|min:0',
            ...$this->translationRules("packages.$id.tr", ['name', 'tagline', 'description', 'features', 'customization', 'delivery_conditions']),
        ], [], ["packages.$id.duration_days" => 'duration']);
        $p = $this->packages[$id];
        $package = MealPackage::query()->findOrFail($id);
        $this->applyTranslations($package, $p['tr'] ?? [], ['features']);
        $package->update([
            'name' => $p['name'], 'tagline' => $p['tagline'] ?: null, 'description' => $p['description'] ?: null,
            'meals_count' => (int) $p['meals_count'], 'price_cents' => (int) round($p['price'] * 100), 'duration_days' => (int) $p['duration_days'],
            'features' => array_values(array_filter(array_map('trim', explode("\n", (string) $p['features'])))),
            'customization' => $p['customization'] ?: null, 'delivery_conditions' => $p['delivery_conditions'] ?: null,
            'is_active' => (bool) $p['is_active'], 'sort_order' => (int) $p['sort_order'],
        ]);
        $this->dispatch('toast', message: __(':name saved. Existing subscriptions keep their purchase price.', ['name' => $p['name']]));
    }

    public function render()
    {
        return view('livewire.admin.packages');
    }
}
