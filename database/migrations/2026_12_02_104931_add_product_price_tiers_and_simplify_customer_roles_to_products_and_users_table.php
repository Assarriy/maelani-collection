<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('mitra_price', 12, 2)->nullable()->after('base_price');
            $table->decimal('wholesale_price', 12, 2)->nullable()->after('mitra_price');
            $table->decimal('party_price', 12, 2)->nullable()->after('wholesale_price');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('price_tier')->nullable()->after('original_unit_price');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('user_role')->default('pelanggan')->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('pelanggan')->change();
        });

        DB::table('orders')
            ->where('user_role', 'mitra')
            ->update(['user_role' => 'pelanggan']);

        DB::table('orders')
            ->whereIn('user_role', ['reseller', 'sub_agen', 'agen'])
            ->update(['user_role' => 'mitra']);

        DB::table('users')
            ->where('role', 'mitra')
            ->update(['role' => 'pelanggan']);

        DB::table('orders')
            ->whereNotIn('user_role', ['pelanggan', 'mitra'])
            ->update(['user_role' => 'pelanggan']);

        DB::table('users')
            ->whereIn('role', ['reseller', 'sub_agen', 'agen'])
            ->update(['role' => 'mitra']);

        DB::table('users')
            ->whereNotIn('role', ['pelanggan', 'admin', 'owner', 'mitra'])
            ->update(['role' => 'pelanggan']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (
            DB::table('users')->whereIn('role', ['pelanggan', 'mitra'])->exists()
            || DB::table('orders')->whereIn('user_role', ['pelanggan', 'mitra'])->exists()
        ) {
            throw new RuntimeException('Customer roles must be reassigned before this migration can be rolled back.');
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->enum('user_role', ['mitra', 'reseller', 'sub_agen', 'agen'])->default('mitra')->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'owner', 'mitra', 'reseller', 'sub_agen', 'agen'])
                ->default('mitra')
                ->change();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('price_tier');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['mitra_price', 'wholesale_price', 'party_price']);
        });
    }
};
