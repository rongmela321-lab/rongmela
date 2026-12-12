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
        if (!Schema::hasColumn('pos_setting', 'card_account_id')) {
            Schema::table('pos_setting', function (Blueprint $table) {
                $table->integer('card_account_id')->nullable()->after('biller_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('pos_setting', 'card_account_id')) {
            Schema::table('pos_setting', function (Blueprint $table) {
                $table->dropColumn('card_account_id');
            });
        }
    }
};
