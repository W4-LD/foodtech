<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();                         // public reference, e.g. FT-7K3P9Q
            $table->string('tracking_token_hash', 64)->unique();          // sha256 of the guest tracking token
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20)->default('single');               // single | subscription
            $table->string('status', 30)->default('pending');
            $table->string('customer_name', 100);
            $table->string('customer_phone', 30);
            $table->string('customer_email')->nullable();
            $table->string('delivery_address');
            $table->decimal('delivery_lat', 10, 7)->nullable();
            $table->decimal('delivery_lng', 10, 7)->nullable();
            $table->string('delivery_instructions', 500)->nullable();
            $table->timestamp('preferred_delivery_at')->nullable();
            $table->string('time_slot', 20)->nullable();
            // Money (cents) and nutrition totals are snapshots taken at checkout.
            $table->unsignedInteger('subtotal_cents');
            $table->unsignedInteger('delivery_fee_cents')->default(0);
            $table->unsignedInteger('total_cents');
            $table->string('currency', 3)->default('MAD');
            $table->decimal('total_calories', 10, 2)->default(0);
            $table->decimal('total_protein', 10, 2)->default(0);
            $table->decimal('total_carbs', 10, 2)->default(0);
            $table->decimal('total_fat', 10, 2)->default(0);
            $table->decimal('total_weight_g', 10, 2)->default(0);
            $table->string('notes', 500)->nullable();
            $table->string('cancel_reason', 300)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('out_for_delivery_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meal_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->unsignedSmallInteger('quantity');                      // identical plates
            $table->unsignedInteger('unit_price_cents');                   // per plate
            $table->unsignedInteger('line_total_cents');
            $table->decimal('calories', 8, 2);                             // per plate
            $table->decimal('protein', 8, 2);
            $table->decimal('carbs', 8, 2);
            $table->decimal('fat', 8, 2);
            $table->decimal('weight_g', 8, 2);
            $table->string('notes', 300)->nullable();
            $table->timestamps();
        });

        Schema::create('order_item_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 80);
            $table->string('unit', 10);
            $table->decimal('amount', 8, 2);                               // per plate
            $table->unsignedInteger('price_cents');                        // per plate
            $table->decimal('calories', 8, 2);
            $table->decimal('protein', 8, 2);
            $table->decimal('carbs', 8, 2);
            $table->decimal('fat', 8, 2);
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note', 300)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('delivery_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('assigned');            // assigned | accepted | started | delivered | failed
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->text('problem_report')->nullable();
            $table->timestamp('problem_reported_at')->nullable();
            $table->timestamps();
            $table->index(['driver_id', 'status']);
        });

        // Real GPS fixes posted by the driver app during an active delivery.
        Schema::create('driver_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->foreignId('delivery_assignment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->decimal('accuracy', 8, 2)->nullable();
            $table->decimal('heading', 6, 2)->nullable();
            $table->decimal('speed', 8, 2)->nullable();               // m/s
            $table->timestamp('recorded_at')->useCurrent();
            $table->index(['delivery_assignment_id', 'recorded_at']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->string('method', 30);                              // cash_on_delivery | bank_transfer | online
            $table->unsignedInteger('amount_cents');
            $table->string('currency', 3)->default('MAD');
            $table->string('status', 20)->default('pending');          // pending | paid | failed | refunded
            $table->string('reference', 100)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('chatbot_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('session_id', 100)->nullable()->index();
            $table->json('criteria')->nullable();                      // last understood nutrition filters
            $table->timestamps();
        });

        Schema::create('chatbot_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chatbot_conversation_id')->constrained()->cascadeOnDelete();
            $table->string('role', 10);                                // user | assistant
            $table->text('content');
            $table->json('payload')->nullable();                       // recommendations, quick replies
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_messages');
        Schema::dropIfExists('chatbot_conversations');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('driver_locations');
        Schema::dropIfExists('delivery_assignments');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_item_ingredients');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
