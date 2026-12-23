<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_settings', function (Blueprint $table) {
            // Allowed lunch length. Default one hour; admin can
            // change it, and each record snapshots the value.
            $table->unsignedInteger('lunch_allowed_minutes')->default(60);
        });

        Schema::table('attendance_records', function (Blueprint $table) {
            // One lunch break per record. duration_minutes stays the
            // net worked minutes (gross minus lunch); the gross
            // figure is kept separately for reporting.
            $table->unsignedInteger('gross_duration_minutes')->nullable();
            $table->unsignedInteger('lunch_allowed_minutes')->nullable();
            $table->timestamp('lunch_out_at')->nullable();
            $table->timestamp('lunch_in_at')->nullable();
            $table->decimal('lunch_out_latitude', 10, 7)->nullable();
            $table->decimal('lunch_out_longitude', 11, 7)->nullable();
            $table->decimal('lunch_out_accuracy_meters', 8, 2)->nullable();
            $table->decimal('lunch_out_distance_meters', 10, 2)->nullable();
            $table->string('lunch_out_ip', 45)->nullable();
            $table->text('lunch_out_user_agent')->nullable();
            $table->decimal('lunch_in_latitude', 10, 7)->nullable();
            $table->decimal('lunch_in_longitude', 11, 7)->nullable();
            $table->decimal('lunch_in_accuracy_meters', 8, 2)->nullable();
            $table->decimal('lunch_in_distance_meters', 10, 2)->nullable();
            $table->string('lunch_in_ip', 45)->nullable();
            $table->text('lunch_in_user_agent')->nullable();
            $table->unsignedInteger('lunch_duration_minutes')->nullable();
            $table->unsignedInteger('lunch_late_minutes')->nullable();

            $table->index('lunch_out_at');
        });

        Schema::table('attendance_corrections', function (Blueprint $table) {
            $table->timestamp('original_lunch_out_at')->nullable();
            $table->timestamp('corrected_lunch_out_at')->nullable();
            $table->timestamp('original_lunch_in_at')->nullable();
            $table->timestamp('corrected_lunch_in_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('attendance_corrections', function (Blueprint $table) {
            $table->dropColumn([
                'original_lunch_out_at',
                'corrected_lunch_out_at',
                'original_lunch_in_at',
                'corrected_lunch_in_at',
            ]);
        });

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropIndex(['lunch_out_at']);
            $table->dropColumn([
                'gross_duration_minutes',
                'lunch_allowed_minutes',
                'lunch_out_at',
                'lunch_in_at',
                'lunch_out_latitude',
                'lunch_out_longitude',
                'lunch_out_accuracy_meters',
                'lunch_out_distance_meters',
                'lunch_out_ip',
                'lunch_out_user_agent',
                'lunch_in_latitude',
                'lunch_in_longitude',
                'lunch_in_accuracy_meters',
                'lunch_in_distance_meters',
                'lunch_in_ip',
                'lunch_in_user_agent',
                'lunch_duration_minutes',
                'lunch_late_minutes',
            ]);
        });

        Schema::table('attendance_settings', function (Blueprint $table) {
            $table->dropColumn('lunch_allowed_minutes');
        });
    }
};
