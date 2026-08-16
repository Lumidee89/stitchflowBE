<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('order_expenses', function (Blueprint $table) {
            $table->id(); $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('category'); $table->string('description');
            $table->decimal('amount', 12, 2); $table->date('expense_date'); $table->timestamps();
        });
        Schema::create('fit_feedback', function (Blueprint $table) {
            $table->id(); $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('rating'); $table->json('alteration_areas')->nullable();
            $table->text('notes')->nullable(); $table->json('measurement_adjustments')->nullable(); $table->timestamps();
        });
        Schema::create('wardrobe_items', function (Blueprint $table) {
            $table->id(); $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('title'); $table->string('image_url')->nullable(); $table->string('fabric')->nullable();
            $table->string('color')->nullable(); $table->string('occasion')->nullable();
            $table->text('care_instructions')->nullable(); $table->date('delivered_at'); $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wardrobe_items'); Schema::dropIfExists('fit_feedback'); Schema::dropIfExists('order_expenses');
    }
};
