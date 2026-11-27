<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('minimum_dp_percentage', 5, 2)->default(50)->after('pre_order_close_at');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('original_unit_price', 12, 2)->nullable()->after('unit_price');
            $table->decimal('minimum_dp_percentage', 5, 2)->nullable()->after('original_unit_price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['original_unit_price', 'minimum_dp_percentage']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('minimum_dp_percentage');
        });
    }
};
