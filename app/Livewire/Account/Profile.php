<?php

namespace App\Livewire\Account;

use App\Models\Ingredient;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Profile & goals')]
class Profile extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $address = '';

    public ?float $lat = null;

    public ?float $lng = null;

    public string $instructions = '';

    public ?int $calorieGoal = null;

    public ?int $proteinGoal = null;

    public ?int $carbsGoal = null;

    public ?int $fatGoal = null;

    public array $preferredProteins = [];

    public array $excluded = [];

    public string $currentPassword = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $u = auth()->user();
        $c = $u->customer()->firstOrCreate([]);
        $this->fill([
            'name' => $u->name, 'email' => $u->email, 'phone' => (string) $u->phone,
            'address' => (string) $c->default_address, 'lat' => $c->default_lat !== null ? (float) $c->default_lat : null, 'lng' => $c->default_lng !== null ? (float) $c->default_lng : null,
            'instructions' => (string) $c->delivery_instructions,
            'calorieGoal' => $c->calorie_goal, 'proteinGoal' => $c->protein_goal, 'carbsGoal' => $c->carbs_goal, 'fatGoal' => $c->fat_goal,
            'preferredProteins' => $c->preferred_proteins ?? [], 'excluded' => array_map('strval', $c->excluded_ingredient_ids ?? []),
        ]);
    }

    public function save(): void
    {
        $u = auth()->user();
        $this->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($u->id)],
            'phone' => ['required', 'regex:/^\+?[0-9 ]{9,15}$/'],
            'address' => 'nullable|string|max:255',
            'lat' => ['nullable', 'numeric', 'between:-90,90', ...($this->lat !== null ? [new \App\Rules\InDeliveryZone($this->lng)] : [])],
            'lng' => 'nullable|numeric|between:-180,180',
            'instructions' => 'nullable|string|max:500',
            'calorieGoal' => 'nullable|integer|between:800,6000',
            'proteinGoal' => 'nullable|integer|between:20,400',
            'carbsGoal' => 'nullable|integer|between:0,800',
            'fatGoal' => 'nullable|integer|between:10,300',
            'preferredProteins.*' => 'in:chicken,beef,fish,turkey,egg,tofu',
            'excluded.*' => 'integer|exists:ingredients,id',
        ]);
        $u->update(['name' => $this->name, 'email' => mb_strtolower($this->email), 'phone' => $this->phone]);
        $u->customer()->updateOrCreate([], [
            'default_address' => $this->address ?: null, 'default_lat' => $this->lat, 'default_lng' => $this->lng, 'delivery_instructions' => $this->instructions ?: null,
            'calorie_goal' => $this->calorieGoal ?: null, 'protein_goal' => $this->proteinGoal ?: null, 'carbs_goal' => $this->carbsGoal ?: null, 'fat_goal' => $this->fatGoal ?: null,
            'preferred_proteins' => array_values($this->preferredProteins), 'excluded_ingredient_ids' => array_map('intval', $this->excluded),
        ]);
        $this->dispatch('toast', message: __('Profile saved.'));
    }

    public function changePassword(): void
    {
        $this->validate(['currentPassword' => 'required|current_password', 'password' => ['required', 'confirmed', Password::min(8)]]);
        auth()->user()->update(['password' => Hash::make($this->password)]);
        $this->reset('currentPassword', 'password', 'password_confirmation');
        $this->dispatch('toast', message: __('Password updated.'));
    }

    public function render()
    {
        return view('livewire.account.profile', [
            'ingredients' => Ingredient::query()->orderBy('name')->get(['id', 'name']),
            'center' => config('foodtech.delivery.map_center'),
            'zone' => \App\Support\DeliveryZone::forMap(),
        ]);
    }
}
