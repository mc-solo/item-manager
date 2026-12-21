<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 11, 7);
            $table->unsignedInteger('radius_meters')->default(50);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attendance_location_id')->nullable()
                ->constrained('attendance_locations')->nullOnDelete();
            // Attendance day in the shop timezone, even though the
            // timestamps themselves are stored in UTC like the rest
            // of the app.
            $table->date('attendance_date');
            $table->timestamp('clock_in_at');
            $table->timestamp('clock_out_at')->nullable();
            $table->decimal('clock_in_latitude', 10, 7)->nullable();
            $table->decimal('clock_in_longitude', 11, 7)->nullable();
            $table->decimal('clock_in_accuracy_meters', 8, 2)->nullable();
            $table->decimal('clock_in_distance_meters', 10, 2)->nullable();
            $table->string('clock_in_ip', 45)->nullable();
            $table->text('clock_in_user_agent')->nullable();
            $table->decimal('clock_out_latitude', 10, 7)->nullable();
            $table->decimal('clock_out_longitude', 11, 7)->nullable();
            $table->decimal('clock_out_accuracy_meters', 8, 2)->nullable();
            $table->decimal('clock_out_distance_meters', 10, 2)->nullable();
            $table->string('clock_out_ip', 45)->nullable();
            $table->text('clock_out_user_agent')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            // Schedule snapshot taken at clock in, so later schedule
            // changes never rewrite the basis of an existing record.
            $table->boolean('is_working_day')->nullable();
            $table->timestamp('expected_start_at')->nullable();
            $table->timestamp('expected_end_at')->nullable();
            $table->unsignedInteger('late_grace_minutes')->nullable();
            $table->unsignedInteger('late_minutes')->nullable();
            $table->unsignedInteger('early_arrival_minutes')->nullable();
            $table->unsignedInteger('early_leave_minutes')->nullable();
            $table->unsignedInteger('overtime_minutes')->nullable();
            $table->json('flags')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'attendance_date']);
            $table->index('clock_out_at');
        });

        Schema::create('attendance_settings', function (Blueprint $table) {
            $table->id();
            // ISO day numbers: 1 Monday to 7 Sunday.
            $table->json('working_days');
            $table->string('start_time', 5)->default('08:30');
            $table->string('end_time', 5)->default('18:30');
            $table->unsignedInteger('late_grace_minutes')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Every clock attempt and admin change, including blocked
        // attempts that never become an attendance record.
        Schema::create('attendance_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('attendance_record_id')->nullable()
                ->constrained('attendance_records')->nullOnDelete();
            $table->foreignId('attendance_location_id')->nullable()
                ->constrained('attendance_locations')->nullOnDelete();
            $table->string('event_type');
            $table->string('result');
            $table->text('reason')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 11, 7)->nullable();
            $table->decimal('accuracy_meters', 8, 2)->nullable();
            $table->decimal('distance_meters', 10, 2)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['event_type', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('corrected_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('original_clock_in_at');
            $table->timestamp('corrected_clock_in_at');
            $table->timestamp('original_clock_out_at')->nullable();
            $table->timestamp('corrected_clock_out_at')->nullable();
            $table->string('reason');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_corrections');
        Schema::dropIfExists('attendance_events');
        Schema::dropIfExists('attendance_settings');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('attendance_locations');
    }
};
