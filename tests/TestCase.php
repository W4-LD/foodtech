<?php

namespace Tests;

use App\Enums\RoleName;
use App\Models\Meal;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = DatabaseSeeder::class;

    protected function user(RoleName|string $role): User
    {
        $email = ['admin' => 'admin@foodtech.test', 'chef' => 'chef@foodtech.test', 'driver' => 'driver@foodtech.test', 'customer' => 'customer@foodtech.test'][$role instanceof RoleName ? $role->value : $role];

        return User::query()->where('email', $email)->firstOrFail();
    }

    protected function plate(string $mealSlug = 'classic-chicken-rice-bowl', int $qty = 1): array
    {
        $meal = Meal::query()->where('slug', $mealSlug)->with('ingredients')->firstOrFail();

        return ['meal_id' => $meal->id, 'name' => $meal->name, 'quantity' => $qty, 'ingredients' => $meal->recipe(), 'notes' => null];
    }

    protected function customerData(array $over = []): array
    {
        return array_merge([
            'customer_name' => 'Guest Tester', 'customer_phone' => '0612345678', 'customer_email' => null,
            'delivery_address' => '10 Rue Test, Maarif', 'delivery_lat' => 33.5850, 'delivery_lng' => -7.6300,
        ], $over);
    }
}
