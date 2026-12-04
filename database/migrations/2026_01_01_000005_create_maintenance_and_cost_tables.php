<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fleet_id')->constrained('fleets')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('tyre_id')->nullable()->constrained('tyres')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('task_type', ['alignment', 'rotation', 'retread', 'replacement', 'pressure_check']);
            $table->string('title');
            $table->date('due_date');
            $table->unsignedBigInteger('due_km')->nullable();
            $table->enum('priority', ['high', 'medium', 'low'])->default('medium');
            $table->enum('status', ['scheduled', 'overdue', 'in_progress', 'completed'])->default('scheduled');
            $table->timestamps();

            $table->index(['fleet_id', 'status', 'due_date']);
        });

        Schema::create('maintenance_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_schedule_id')->nullable()->constrained('maintenance_schedules')->nullOnDelete();
            $table->foreignId('fleet_id')->constrained('fleets')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('tyre_id')->nullable()->constrained('tyres')->nullOnDelete();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('task_type');
            $table->string('summary');
            $table->decimal('cost', 10, 2)->default(0);
            $table->unsignedBigInteger('odometer_km')->default(0);
            $table->date('performed_at');
            $table->timestamps();

            $table->index(['fleet_id', 'performed_at']);
        });

        Schema::create('tyre_cost_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fleet_id')->constrained('fleets')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->foreignId('tyre_id')->nullable()->constrained('tyres')->nullOnDelete();
            $table->enum('cost_type', ['purchase', 'retread', 'repair', 'alignment', 'scrap_recovery']);
            $table->decimal('amount', 10, 2)->default(0);
            $table->decimal('savings_amount', 10, 2)->default(0);
            $table->unsignedBigInteger('km_covered')->default(0);
            $table->date('logged_at');
            $table->string('description')->nullable();
            $table->timestamps();

            $table->index(['fleet_id', 'logged_at', 'cost_type']);
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('value');
            $table->string('group')->default('thresholds');
            $table->string('label');
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('tyre_cost_logs');
        Schema::dropIfExists('maintenance_histories');
        Schema::dropIfExists('maintenance_schedules');
    }
};
