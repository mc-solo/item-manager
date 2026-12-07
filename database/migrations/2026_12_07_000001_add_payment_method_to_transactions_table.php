<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Repair payments never recorded how they were paid, only whether
     * they were a deposit or a final payment, so the daily report could
     * not split them into Cash, Telebirr and CBE. New payments record
     * the method. Old rows keep their method empty, except type cash,
     * which the app always treated as a cash payment.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('payment_method')->nullable()->after('type');
        });

        DB::table('transactions')->where('type', 'cash')->update(['payment_method' => 'Cash']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('payment_method');
        });
    }
};
