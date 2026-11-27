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
            // ID kelurahan/desa tujuan dari API RajaOngkir. Dipakai untuk estimasi
            // ulang ongkir dan pengiriman, karena tarif POS/ekspedisi tertentu
            // hanya tersedia di level kelurahan (bukan kecamatan).
            $table->unsignedInteger('destination_subdistrict_id')->nullable()->after('destination_district_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn('destination_subdistrict_id');
        });
    }
};
