<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\DailyMenuOption;
use App\Models\Meal;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RoleSeeder::class, CatalogSeeder::class, PackageSeeder::class, TranslationSeeder::class]);

        foreach (config('foodtech.defaults') as $key => $value) {
            Setting::put($key, $value);
        }

        // Demo accounts (password: "password"). Change or disable them in production.
        $accounts = [
            ['Admin', 'admin@foodtech.test', RoleName::Admin],
            ['Youssef Alami', 'chef@foodtech.test', RoleName::Chef],
            ['Amine Idrissi', 'driver@foodtech.test', RoleName::Driver],
            ['Sara Bennani', 'driver2@foodtech.test', RoleName::Driver],
            ['Salma Tazi', 'customer@foodtech.test', RoleName::Customer],
        ];
        foreach ($accounts as $i => [$name, $email, $role]) {
            $user = User::query()->updateOrCreate(['email' => $email], [
                'name' => $name, 'phone' => '0600000'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                'password' => Hash::make('password'), 'role_id' => Role::idFor($role), 'is_active' => true,
            ]);
            if ($role === RoleName::Driver) {
                $user->driver()->updateOrCreate([], ['vehicle_type' => 'scooter', 'vehicle_plate' => '12345-A-'.($i + 1), 'is_available' => true]);
            }
            if ($role === RoleName::Customer) {
                $user->customer()->updateOrCreate([], [
                    'default_address' => '12 Boulevard Mohammed V, Tanger', 'default_lat' => 35.7712, 'default_lng' => -5.8060,
                    'calorie_goal' => 2200, 'protein_goal' => 160, 'carbs_goal' => 220, 'fat_goal' => 70,
                    'preferred_proteins' => ['chicken', 'fish'],
                ]);
            }
        }

        // Next 7 days of "Chef's Daily Choice" options (admins can edit them; later days rotate automatically).
        $pool = Meal::query()->where('in_standard_plan', true)->orderBy('id')->pluck('id')->values();
        for ($d = 0; $d < 7; $d++) {
            $date = today()->addDays($d);
            for ($p = 1; $p <= 3; $p++) {
                DailyMenuOption::query()->updateOrCreate(['date' => $date->toDateString(), 'position' => $p], ['meal_id' => $pool[($d * 3 + $p - 1) % $pool->count()]]);
            }
        }
    }
}
