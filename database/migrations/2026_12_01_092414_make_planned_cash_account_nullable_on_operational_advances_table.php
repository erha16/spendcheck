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
        Schema::table('operational_advances', function (Blueprint $table) {
            $table->unsignedBigInteger('planned_cash_account_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('operational_advances')->whereNull('planned_cash_account_id')->exists()) {
            throw new RuntimeException('Cannot require a planned cash account while operational advances have none.');
        }

        Schema::table('operational_advances', function (Blueprint $table) {
            $table->unsignedBigInteger('planned_cash_account_id')->nullable(false)->change();
        });
    }
};
