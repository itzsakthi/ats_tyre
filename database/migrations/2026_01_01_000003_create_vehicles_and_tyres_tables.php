<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fleet_id')->constrained('fleets')->cascadeOnDelete();
            $table->string('registration_no')->unique();
            $table->string('category'); // HCV 6x2, Trailer 8x2, MCV 4x2, HCV 6x4, Bus Coach
            $table->string('make_model');
            $table->unsignedBigInteger('odometer_km')->default(0);
            $table->string('driver_name')->nullable();
            $table->unsignedTinyInteger('tyre_slots_count')->default(12);
            $table->enum('health_status', ['healthy', 'warning', 'critical'])->default('healthy');
            $table->timestamp('last_inspection_at')->nullable();
            $table->timestamps();

            $table->index(['fleet_id', 'health_status']);
            $table->index('category');
        });

        Schema::create('tyres', function (Blueprint $table) {
            $table->id();
            $table->string('serial_no')->unique();
            $table->string('brand'); // Apollo, Bridgestone, CEAT, MRF, JK Tyre, BKT
            $table->string('model')->nullable();
            $table->string('size')->default('295/80R22.5');
            $table->foreignId('fleet_id')->constrained('fleets')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->string('slot_position', 10)->nullable(); // P1..P12
            $table->enum('lifecycle_stage', ['new', 'running', 'retread', 'awaiting_retread', 'scrap'])->default('running');
            $table->decimal('current_rtd_mm', 5, 2)->default(12.00);
            $table->decimal('initial_rtd_mm', 5, 2)->default(16.00);
            $table->unsignedSmallInteger('current_psi')->default(90);
            $table->decimal('purchase_cost', 10, 2)->default(0);
            $table->unsignedBigInteger('total_km_run')->default(0);
            $table->date('installed_at')->nullable();
            $table->timestamps();

            $table->index(['fleet_id', 'lifecycle_stage']);
            $table->index(['vehicle_id', 'slot_position']);
            $table->index('brand');
            $table->index('current_rtd_mm');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tyres');
        Schema::dropIfExists('vehicles');
    }
};
