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
            // Ekspedisi pilihan pembeli (misal: jne, jnt, sicepat).
            $table->string('courier')->nullable();
            // Layanan/lane pada ekspedisi (misal: REG, YES, EZ).
            $table->string('courier_service')->nullable();
            // Estimasi ongkir yang dipilih pembeli; total bila pesanan dibagi ke beberapa alamat.
            $table->decimal('shipping_cost', 12, 2)->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['courier', 'courier_service', 'shipping_cost']);
        });
    }
};
