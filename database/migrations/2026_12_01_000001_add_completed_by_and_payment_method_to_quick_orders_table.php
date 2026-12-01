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
        Schema::table('quick_orders', function (Blueprint $table) {
            $table->foreignId('completed_by_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->string('payment_method')->default('Cash')->after('task_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quick_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('completed_by_id');
            $table->dropColumn('payment_method');
        });
    }
};
