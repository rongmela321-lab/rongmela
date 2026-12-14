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
        if (!Schema::hasColumn('money_transfers', 'cash_register_id')) {
            Schema::table('money_transfers', function (Blueprint $table) {
                $table->integer('cash_register_id')->nullable()->after('amount');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('money_transfers', 'cash_register_id')) {
            Schema::table('money_transfers', function (Blueprint $table) {
                $table->dropColumn('cash_register_id');
            });
        }
    }
};
