<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fleets', function (Blueprint $table) {
            $table->string('status', 20)->default('active')->change();
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('vehicle_type', 30)->nullable()->after('category');
            $table->string('axle_layout', 20)->nullable()->after('vehicle_type');
            $table->string('make_model')->nullable()->change();
            $table->string('driver_phone', 30)->nullable()->after('driver_name');
            $table->string('branch')->nullable()->after('driver_phone');
            $table->unsignedTinyInteger('health_score')->default(100)->after('health_status');
            $table->string('status', 20)->default('running')->after('health_score');
            $table->string('inspection_status', 20)->default('done')->after('status');

            $table->index('status');
            $table->index('inspection_status');
        });

        // Backfill existing seeded vehicles so filters & table columns work out of the box
        $fleetsById = DB::table('fleets')->pluck('branch_city', 'id');
        foreach (DB::table('vehicles')->get() as $vehicle) {
            $parts = preg_split('/\s+/', trim((string) $vehicle->category), 2);
            $type = $parts[0] ?? 'HCV';
            $layout = $parts[1] ?? '6x2';

            $score = match ($vehicle->health_status) {
                'healthy' => 87,
                'warning' => 64,
                'critical' => 42,
                default => 80,
            };

            $status = match ($vehicle->health_status) {
                'critical' => 'breakdown',
                'warning' => 'maintenance',
                default => 'running',
            };

            $inspectionStatus = match ($vehicle->health_status) {
                'critical' => 'overdue',
                'warning' => 'due',
                default => 'done',
            };

            DB::table('vehicles')
                ->where('id', $vehicle->id)
                ->update([
                    'vehicle_type' => $type,
                    'axle_layout' => $layout,
                    'branch' => $fleetsById[$vehicle->fleet_id] ?? null,
                    'health_score' => $score,
                    'status' => $status,
                    'inspection_status' => $inspectionStatus,
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['inspection_status']);
            $table->dropColumn([
                'vehicle_type',
                'axle_layout',
                'driver_phone',
                'branch',
                'health_score',
                'status',
                'inspection_status',
            ]);
        });

        Schema::table('fleets', function (Blueprint $table) {
            $table->string('status', 20)->default('active')->change();
        });
    }
};
