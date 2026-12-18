<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The three 30-meal packages: customize | standard | athlete.
        Schema::create('meal_packages', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->unique();
            $table->string('name', 80);
            $table->string('tagline', 160)->nullable();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('meals_count')->default(30);
            $table->unsignedInteger('price_cents');
            $table->unsignedSmallInteger('duration_days')->default(45);   // window to use the 30 meals
            $table->json('features')->nullable();
            $table->text('customization')->nullable();
            $table->text('delivery_conditions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Package 2: three meal options offered for each calendar date.
        Schema::create('daily_menu_options', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->unsignedTinyInteger('position');                    // 1..3
            $table->foreignId('meal_id')->constrained()->cascadeOnDelete();
            $table->unique(['date', 'position']);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meal_package_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('active');            // active | completed | cancelled
            $table->unsignedSmallInteger('meals_total');
            $table->unsignedInteger('price_cents');                      // snapshot at purchase
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('delivery_address');
            $table->decimal('delivery_lat', 10, 7)->nullable();
            $table->decimal('delivery_lng', 10, 7)->nullable();
            $table->string('delivery_instructions', 500)->nullable();
            $table->string('phone', 30);
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        // One scheduled meal. Ingredients are always stored, so every slot has
        // exact grams, price and nutrition (snapshotted when saved).
        Schema::create('subscription_meals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->date('delivery_date');
            $table->string('time_slot', 20)->default('lunch');            // lunch | dinner
            $table->foreignId('meal_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100)->nullable();                      // null = not chosen yet
            $table->string('status', 20)->default('scheduled');           // scheduled | ordered | delivered | skipped
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->decimal('calories', 8, 2)->default(0);
            $table->decimal('protein', 8, 2)->default(0);
            $table->decimal('carbs', 8, 2)->default(0);
            $table->decimal('fat', 8, 2)->default(0);
            $table->decimal('weight_g', 8, 2)->default(0);
            $table->timestamps();
            $table->index(['delivery_date', 'time_slot']);
        });

        Schema::create('subscription_meal_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_meal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 8, 2);
        });

        // Saved meal configurations ("my meals") for registered customers.
        Schema::create('saved_meals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->json('ingredients');                                  // [{ingredient_id, amount}]
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_meals');
        Schema::dropIfExists('subscription_meal_ingredients');
        Schema::dropIfExists('subscription_meals');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('daily_menu_options');
        Schema::dropIfExists('meal_packages');
    }
};
