<?php

namespace Database\Factories;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '06'.fake()->numerify('########'),
            'password' => static::$password ??= Hash::make('password'),
            'role_id' => fn () => Role::idFor(RoleName::Customer),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function role(RoleName $role): static
    {
        return $this->state(fn () => ['role_id' => Role::idFor($role)])->afterCreating(function (User $u) use ($role) {
            match ($role) {
                RoleName::Customer => $u->customer()->firstOrCreate([]),
                RoleName::Driver => $u->driver()->firstOrCreate([], ['vehicle_type' => 'scooter', 'is_available' => true]),
                default => null,
            };
        });
    }

    public function customer(): static { return $this->role(RoleName::Customer); }
    public function chef(): static { return $this->role(RoleName::Chef); }
    public function driver(): static { return $this->role(RoleName::Driver); }
    public function admin(): static { return $this->role(RoleName::Admin); }
}
