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
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('is_dropship')->default(false);
            $table->string('dropshipper_name')->nullable();
            $table->string('dropshipper_phone')->nullable();
            $table->decimal('dropship_fee', 15, 2)->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'is_dropship',
                'dropshipper_name',
                'dropshipper_phone',
                'dropship_fee',
            ]);
        });
    }
};
