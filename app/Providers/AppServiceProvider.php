<?php

namespace App\Providers;

use App\Models\Customer;
use App\Models\DailyMenuOption;
use App\Models\Driver;
use App\Models\Ingredient;
use App\Models\IngredientCategory;
use App\Models\Meal;
use App\Models\MealCategory;
use App\Models\MealPackage;
use App\Models\Setting;
use App\Models\User;
use App\Observers\AuditObserver;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Every change made by a person in the app becomes a notification for the roles concerned.
        foreach ([Meal::class, MealCategory::class, Ingredient::class, IngredientCategory::class, MealPackage::class,
            DailyMenuOption::class, Setting::class, User::class, Customer::class, Driver::class] as $model) {
            $model::observe(AuditObserver::class);
        }
        Event::listen(\Illuminate\Foundation\Http\Events\RequestHandled::class, fn () => AuditObserver::flush());
    }
}
