<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tmcs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 30)->unique();
            $table->string('contact_person')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('location', 120)->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index('status');
            $table->index('location');
        });

        Schema::table('fleets', function (Blueprint $table) {
            $table->foreignId('tmc_id')->nullable()->after('id')->constrained('tmcs')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tmc_id')->nullable()->after('fleet_id')->constrained('tmcs')->nullOnDelete();
            $table->index('tmc_id');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('route', 120)->nullable()->after('branch');
            $table->string('inspection_location', 120)->nullable()->after('route');
            $table->index('route');
            $table->index('inspection_location');
        });

        Schema::table('inspections', function (Blueprint $table) {
            $table->string('route', 120)->nullable()->after('location');
            $table->string('inspection_location', 120)->nullable()->after('route');
            $table->index('route');
            $table->index('inspection_location');
        });

        Schema::table('tyres', function (Blueprint $table) {
            $table->string('lifecycle_stage', 40)->default('running')->change();
            $table->string('stock_category', 40)->nullable()->after('lifecycle_stage');
            $table->index('stock_category');
        });

        Schema::table('alerts', function (Blueprint $table) {
            $table->string('alert_category', 40)->default('problem_rectification')->after('category');
            $table->string('rectification_status', 20)->default('Open')->after('is_resolved');
            $table->index(['alert_category', 'rectification_status']);
        });

        Schema::table('inspection_items', function (Blueprint $table) {
            $table->string('alert_category', 40)->nullable()->after('damage_type');
            $table->string('rectification_status', 20)->default('Open')->after('alert_category');
            $table->index(['alert_category', 'rectification_status']);
        });

        $this->backfillExistingData();
    }

    public function down(): void
    {
        Schema::table('inspection_items', function (Blueprint $table) {
            $table->dropIndex(['alert_category', 'rectification_status']);
            $table->dropColumn(['alert_category', 'rectification_status']);
        });

        Schema::table('alerts', function (Blueprint $table) {
            $table->dropIndex(['alert_category', 'rectification_status']);
            $table->dropColumn(['alert_category', 'rectification_status']);
        });

        Schema::table('tyres', function (Blueprint $table) {
            $table->dropIndex(['stock_category']);
            $table->dropColumn('stock_category');
        });

        Schema::table('inspections', function (Blueprint $table) {
            $table->dropIndex(['route']);
            $table->dropIndex(['inspection_location']);
            $table->dropColumn(['route', 'inspection_location']);
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropIndex(['route']);
            $table->dropIndex(['inspection_location']);
            $table->dropColumn(['route', 'inspection_location']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['tmc_id']);
            $table->dropConstrainedForeignId('tmc_id');
        });

        Schema::table('fleets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tmc_id');
        });

        Schema::dropIfExists('tmcs');
    }

    private function backfillExistingData(): void
    {
        $hasExistingFleets = DB::table('fleets')->exists();
        if (! $hasExistingFleets) {
            return;
        }

        $now = now();
        $tmcs = [
            [
                'name' => 'EATS Chennai TMC',
                'code' => 'TMC-CHN',
                'contact_person' => 'Aravind Raj',
                'phone' => '+91 98401 11220',
                'location' => 'Chennai',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'EATS Madurai TMC',
                'code' => 'TMC-MDU',
                'contact_person' => 'Karthikeyan S',
                'phone' => '+91 98421 33440',
                'location' => 'Madurai',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'EATS Coimbatore TMC',
                'code' => 'TMC-CBE',
                'contact_person' => 'Senthil Kumar',
                'phone' => '+91 98940 55660',
                'location' => 'Coimbatore',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($tmcs as $tmc) {
            DB::table('tmcs')->updateOrInsert(['code' => $tmc['code']], $tmc);
        }

        $tmcByCode = DB::table('tmcs')->pluck('id', 'code');

        foreach (DB::table('fleets')->get() as $fleet) {
            $city = strtolower((string) $fleet->branch_city);
            $tmcId = match (true) {
                str_contains($city, 'chennai') => $tmcByCode['TMC-CHN'] ?? null,
                str_contains($city, 'madurai') => $tmcByCode['TMC-MDU'] ?? null,
                default => $tmcByCode['TMC-CBE'] ?? null,
            };

            if ($tmcId && ! $fleet->tmc_id) {
                DB::table('fleets')->where('id', $fleet->id)->update(['tmc_id' => $tmcId]);
            }
        }

        $fleetTmcMap = DB::table('fleets')->pluck('tmc_id', 'id');
        foreach (DB::table('users')->whereNotNull('fleet_id')->get() as $user) {
            $tmcId = $fleetTmcMap[$user->fleet_id] ?? null;
            if ($tmcId && ! $user->tmc_id) {
                DB::table('users')->where('id', $user->id)->update(['tmc_id' => $tmcId]);
            }
        }

        $routeMap = [
            'Madurai' => 'Madurai — Chennai NH44',
            'Chennai' => 'Chennai — Bengaluru NH48',
            'Coimbatore' => 'Coimbatore — Kochi NH544',
            'Salem' => 'Salem — Madurai NH44',
        ];

        foreach (DB::table('vehicles')->get() as $vehicle) {
            $branch = $vehicle->branch ?: 'Madurai';
            $route = $vehicle->route ?: ($routeMap[$branch] ?? "{$branch} — Regional Corridor");
            $inspLoc = $vehicle->inspection_location ?: "{$branch} Hub";
            DB::table('vehicles')->where('id', $vehicle->id)->update([
                'route' => $route,
                'inspection_location' => $inspLoc,
            ]);
        }

        $vehicleRoutes = DB::table('vehicles')->select('id', 'route', 'inspection_location')->get()->keyBy('id');
        foreach (DB::table('inspections')->get() as $inspection) {
            $v = $vehicleRoutes[$inspection->vehicle_id] ?? null;
            DB::table('inspections')->where('id', $inspection->id)->update([
                'route' => $inspection->route ?: ($v?->route ?? 'Madurai — Chennai NH44'),
                'inspection_location' => $inspection->inspection_location ?: ($inspection->location ?: ($v?->inspection_location ?? 'Madurai Hub')),
            ]);
        }

        foreach (DB::table('tyres')->get() as $tyre) {
            $stockCategory = match ($tyre->lifecycle_stage) {
                'new', 'New' => 'New',
                'retread', 'Retread' => 'Retread',
                'awaiting_retread', 'Worn Out-Good casing' => 'Worn Out-Good casing',
                'Damaged-Repairable' => 'Damaged-Repairable',
                'scrap', 'Scrap' => 'Scrap',
                default => ($tyre->tyre_type === 'Retread' ? 'Retread' : 'New'),
            };
            DB::table('tyres')->where('id', $tyre->id)->update(['stock_category' => $stockCategory]);
        }

        foreach (DB::table('alerts')->get() as $alert) {
            $alertCategory = in_array($alert->category, ['alignment', 'rotation'], true)
                ? 'periodical_maintenance'
                : 'problem_rectification';
            $rectificationStatus = $alert->is_resolved ? 'Rectified' : 'Open';
            DB::table('alerts')->where('id', $alert->id)->update([
                'alert_category' => $alertCategory,
                'rectification_status' => $rectificationStatus,
            ]);
        }

        foreach (DB::table('inspection_items')->whereNotNull('issue_type')->get() as $item) {
            $alertCategory = in_array($item->issue_type, ['alignment', 'rotation'], true)
                ? 'periodical_maintenance'
                : 'problem_rectification';
            DB::table('inspection_items')->where('id', $item->id)->update([
                'alert_category' => $alertCategory,
                'rectification_status' => 'Open',
            ]);
        }
    }
};
