<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('order_group_id')->nullable()->after('customer_id')->constrained()->nullOnDelete();
            $table->string('complexity')->default('standard')->after('description');
            $table->string('delivery_risk')->nullable()->after('due_date');
            $table->json('delivery_prediction')->nullable()->after('delivery_risk');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_group_id');
            $table->dropColumn(['complexity', 'delivery_risk', 'delivery_prediction']);
        });
    }
};
