<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('fleet_id')->constrained('fleets')->cascadeOnDelete();
            $table->foreignId('inspector_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('driver_name')->nullable();
            $table->unsignedBigInteger('odometer_km')->default(0);
            $table->date('inspection_date');
            $table->unsignedTinyInteger('total_tyres')->default(12);
            $table->unsignedTinyInteger('critical_count')->default(0);
            $table->decimal('avg_rtd_mm', 5, 2)->default(0);
            $table->enum('status', ['done', 'pending', 'in_progress'])->default('done');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['fleet_id', 'inspection_date']);
            $table->index('status');
        });

        Schema::create('inspection_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_id')->constrained('inspections')->cascadeOnDelete();
            $table->foreignId('tyre_id')->nullable()->constrained('tyres')->nullOnDelete();
            $table->string('slot_position', 10);
            $table->decimal('rtd_mm', 5, 2);
            $table->unsignedSmallInteger('psi');
            $table->enum('condition', ['healthy', 'watch', 'critical'])->default('healthy');
            $table->enum('issue_type', ['alignment', 'rotation', 'pressure', 'sidewall', 'wear'])->nullable();
            $table->string('remarks')->nullable();
            $table->timestamps();

            $table->index(['inspection_id', 'slot_position']);
            $table->index('condition');
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fleet_id')->constrained('fleets')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->foreignId('tyre_id')->nullable()->constrained('tyres')->nullOnDelete();
            $table->string('slot_position', 10)->nullable();
            $table->string('title');
            $table->string('message');
            $table->enum('category', ['rtd_critical', 'pressure', 'sidewall', 'alignment', 'rotation'])->default('rtd_critical');
            $table->enum('severity', ['critical', 'warning', 'info', 'resolved'])->default('warning');
            $table->boolean('is_resolved')->default(false);
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['fleet_id', 'is_resolved', 'severity']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerts');
        Schema::dropIfExists('inspection_items');
        Schema::dropIfExists('inspections');
    }
};
