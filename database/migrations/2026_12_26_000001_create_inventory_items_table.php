<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Inventory is a custody log for customer items received at the
     * shop, separate from repair orders. One row per received item:
     * what it is, who owns it, when it came in, and whether it has
     * been handed back.
     */
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            // Set from the id right after insert (INV-0001 style), so
            // it starts null and is unique once filled.
            $table->string('code')->nullable()->unique();
            $table->string('item_name');
            $table->string('owner_name');
            $table->string('owner_phone')->nullable();
            $table->string('photo_path')->nullable();
            $table->dateTime('received_at');
            $table->text('notes')->nullable();
            $table->string('storage_location')->nullable();
            $table->json('accessories')->nullable();
            $table->string('status')->default('in_shop')->index();
            $table->dateTime('returned_at')->nullable();
            $table->foreignId('received_by')->constrained('users');
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('device_id')->nullable()->constrained('devices')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
