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
        Schema::table('product_variants', function (Blueprint $table) {
            $table->decimal('mitra_price', 12, 2)->nullable()->after('price');
            $table->decimal('wholesale_price', 12, 2)->nullable()->after('mitra_price');
            $table->decimal('party_price', 12, 2)->nullable()->after('wholesale_price');
        });

        DB::table('products')
            ->select(['id', 'mitra_price', 'wholesale_price', 'party_price'])
            ->where(function ($query) {
                $query->whereNotNull('mitra_price')
                    ->orWhereNotNull('wholesale_price')
                    ->orWhereNotNull('party_price');
            })
            ->orderBy('id')
            ->chunkById(200, function ($products): void {
                foreach ($products as $product) {
                    DB::table('product_variants')
                        ->where('product_id', $product->id)
                        ->update([
                            'mitra_price' => $product->mitra_price,
                            'wholesale_price' => $product->wholesale_price,
                            'party_price' => $product->party_price,
                        ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn(['mitra_price', 'wholesale_price', 'party_price']);
        });
    }
};
