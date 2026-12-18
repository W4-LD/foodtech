<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredient_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('slug', 80)->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Nutrition and price are stored per `base_amount` of `unit`:
        // per 100 g for unit "g", per 1 piece for unit "piece".
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_category_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);
            $table->string('slug', 100)->unique();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->string('unit', 10)->default('g');                 // g | piece
            $table->decimal('base_amount', 8, 2)->default(100);
            $table->decimal('grams_per_piece', 8, 2)->nullable();      // weight of one piece (unit "piece")
            $table->unsignedInteger('price_cents');                   // per base_amount
            $table->decimal('calories', 8, 2);
            $table->decimal('protein', 8, 2);
            $table->decimal('carbs', 8, 2);
            $table->decimal('fat', 8, 2);
            $table->decimal('default_amount', 8, 2)->default(100);    // e.g. 150 g
            $table->decimal('min_amount', 8, 2)->default(10);
            $table->decimal('max_amount', 8, 2)->default(400);
            $table->decimal('step', 8, 2)->default(10);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Stock in the ingredient's unit (grams or pieces).
        Schema::create('ingredient_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('quantity', 12, 2)->default(0);
            $table->decimal('low_stock_threshold', 12, 2)->default(1000);
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->decimal('change', 12, 2);                         // negative = consumed
            $table->string('reason', 30);                             // order | order_cancelled | restock | adjustment
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('meal_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('slug', 80)->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Meal price = sum of its ingredient prices + price_adjustment_cents.
        Schema::create('meals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meal_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->integer('price_adjustment_cents')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->boolean('in_standard_plan')->default(true);       // eligible for Package 2 daily options
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('meal_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 8, 2);
            $table->unique(['meal_id', 'ingredient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meal_ingredients');
        Schema::dropIfExists('meals');
        Schema::dropIfExists('meal_categories');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('ingredient_stocks');
        Schema::dropIfExists('ingredients');
        Schema::dropIfExists('ingredient_categories');
    }
};
