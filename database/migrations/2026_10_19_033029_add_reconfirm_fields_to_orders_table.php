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
            $table->timestamp('reconfirmed_at')->nullable()->after('status')
                ->comment('Waktu pelanggan terakhir meminta konfirmasi ulang ke admin');
            $table->text('reconfirm_note')->nullable()->after('reconfirmed_at')
                ->comment('Pesan opsional pelanggan saat konfirmasi ulang');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['reconfirmed_at', 'reconfirm_note']);
        });
    }
};
