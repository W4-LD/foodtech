<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Customer-only data: delivery defaults, nutrition goals, preferences.
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('default_address')->nullable();
            $table->decimal('default_lat', 10, 7)->nullable();
            $table->decimal('default_lng', 10, 7)->nullable();
            $table->string('delivery_instructions', 500)->nullable();
            $table->unsignedInteger('calorie_goal')->nullable();     // kcal per meal
            $table->unsignedInteger('protein_goal')->nullable();     // g per meal
            $table->unsignedInteger('carbs_goal')->nullable();
            $table->unsignedInteger('fat_goal')->nullable();
            $table->json('preferred_proteins')->nullable();          // ["chicken","fish"]
            $table->json('excluded_ingredient_ids')->nullable();     // allergies / dislikes
            $table->timestamps();
        });

        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('vehicle_type', 30)->default('scooter');
            $table->string('vehicle_plate', 30)->nullable();
            $table->boolean('is_available')->default(true);
            $table->decimal('last_lat', 10, 7)->nullable();
            $table->decimal('last_lng', 10, 7)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('drivers');
        Schema::dropIfExists('customers');
    }
};
