<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('measurement_id')->nullable()->after('customer_id')->constrained('measurements')->nullOnDelete();
            $table->json('measurement_snapshot')->nullable()->after('description');
        });
    }
    public function down(): void {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('measurement_id');
            $table->dropColumn('measurement_snapshot');
        });
    }
};
