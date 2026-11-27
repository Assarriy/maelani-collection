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
        Schema::table('shipments', function (Blueprint $table) {
            // Estimasi ongkir khusus tujuan/alamat ini (dijumlahkan ke orders.shipping_cost).
            $table->decimal('shipping_cost', 12, 2)->default(0);
            // ID kecamatan tujuan dari API RajaOngkir, untuk estimasi ulang/lacak kiriman.
            $table->unsignedInteger('destination_district_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn(['shipping_cost', 'destination_district_id']);
        });
    }
};
