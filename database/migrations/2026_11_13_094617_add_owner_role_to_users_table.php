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
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'owner', 'mitra', 'reseller', 'sub_agen', 'agen'])
                ->default('mitra')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('users')->where('role', 'owner')->exists()) {
            throw new RuntimeException('Owner accounts must be removed or reassigned before this migration can be rolled back.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'mitra', 'reseller', 'sub_agen', 'agen'])
                ->default('mitra')
                ->change();
        });
    }
};
