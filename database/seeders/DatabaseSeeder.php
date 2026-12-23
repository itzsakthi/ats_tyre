<?php

namespace Database\Seeders;

use App\Models\Alert;
use App\Models\Fleet;
use App\Models\Inspection;
use App\Models\InspectionItem;
use App\Models\MaintenanceHistory;
use App\Models\MaintenanceSchedule;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\Tmc;
use App\Models\Tyre;
use App\Models\TyreCostLog;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. System Settings
        $settings = [
            ['key' => 'critical_rtd_mm', 'value' => '3.0', 'group' => 'thresholds', 'label' => 'Critical RTD Threshold (mm)', 'description' => 'Tyres at or below this tread depth trigger a critical replacement alert.'],
            ['key' => 'watchlist_rtd_max_mm', 'value' => '6.0', 'group' => 'thresholds', 'label' => 'Watchlist RTD Max (mm)', 'description' => 'Tyres between critical RTD and this value are flagged for close monitoring.'],
            ['key' => 'min_psi', 'value' => '80', 'group' => 'thresholds', 'label' => 'Minimum Tyre Pressure (PSI)', 'description' => 'Pressure below this value triggers a low-pressure violation alert.'],
            ['key' => 'max_psi', 'value' => '100', 'group' => 'thresholds', 'label' => 'Maximum Tyre Pressure (PSI)', 'description' => 'Pressure above this value triggers an over-inflation violation alert.'],
            ['key' => 'due_soon_km_buffer', 'value' => '2000', 'group' => 'thresholds', 'label' => 'Maintenance Due Soon Buffer (KM)', 'description' => 'Remaining KM threshold before due KM at which a maintenance task is marked Due Soon.'],
            ['key' => 'company_name', 'value' => 'ATS — Engineering & Tyre Solutions', 'group' => 'general', 'label' => 'Organization Name', 'description' => 'Displayed across reports and admin header.'],
        ];
        foreach ($settings as $setting) {
            SystemSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }

        // 2. Roles with JSON CRUD permissions per module
        $allCrud = ['create' => true, 'read' => true, 'update' => true, 'delete' => true];
        $readOnly = ['create' => false, 'read' => true, 'update' => false, 'delete' => false];
        $noAccess = ['create' => false, 'read' => false, 'update' => false, 'delete' => false];

        $adminRole = Role::updateOrCreate(['slug' => 'admin'], [
            'name' => 'Admin',
            'description' => 'Full system access across all fleets, branches, users, and threshold settings.',
            'permissions' => [
                'dashboard' => $allCrud,
                'alerts' => $allCrud,
                'tmcs' => $allCrud,
                'fleets' => $allCrud,
                'vehicles' => $allCrud,
                'inspections' => $allCrud,
                'tyres' => $allCrud,
                'maintenance' => $allCrud,
                'reports' => $allCrud,
                'users' => $allCrud,
                'roles' => $allCrud,
                'settings' => $allCrud,
            ],
        ]);

        $fleetManagerRole = Role::updateOrCreate(['slug' => 'fleet-manager'], [
            'name' => 'Fleet Manager',
            'description' => 'Manages vehicles, tyres, inspections, and maintenance within assigned fleet.',
            'permissions' => [
                'dashboard' => $readOnly,
                'alerts' => ['create' => true, 'read' => true, 'update' => true, 'delete' => false],
                'fleets' => $readOnly,
                'vehicles' => $allCrud,
                'inspections' => ['create' => true, 'read' => true, 'update' => true, 'delete' => false],
                'tyres' => $allCrud,
                'maintenance' => $allCrud,
                'reports' => $readOnly,
                'users' => $noAccess,
                'roles' => $noAccess,
                'settings' => $noAccess,
            ],
        ]);

        $inspectorRole = Role::updateOrCreate(['slug' => 'inspector'], [
            'name' => 'Inspector',
            'description' => 'Conducts tyre RTD/PSI inspections and raises field alerts for assigned fleet.',
            'permissions' => [
                'dashboard' => $readOnly,
                'alerts' => ['create' => true, 'read' => true, 'update' => true, 'delete' => false],
                'fleets' => $readOnly,
                'vehicles' => $readOnly,
                'inspections' => ['create' => true, 'read' => true, 'update' => true, 'delete' => false],
                'tyres' => $readOnly,
                'maintenance' => $readOnly,
                'reports' => $readOnly,
                'users' => $noAccess,
                'roles' => $noAccess,
                'settings' => $noAccess,
            ],
        ]);

        $maintenanceRole = Role::updateOrCreate(['slug' => 'maintenance'], [
            'name' => 'Maintenance',
            'description' => 'Executes alignment, rotation, retread, and tyre replacement work orders.',
            'permissions' => [
                'dashboard' => $readOnly,
                'alerts' => ['create' => false, 'read' => true, 'update' => true, 'delete' => false],
                'fleets' => $readOnly,
                'vehicles' => $readOnly,
                'inspections' => $readOnly,
                'tyres' => ['create' => false, 'read' => true, 'update' => true, 'delete' => false],
                'maintenance' => $allCrud,
                'reports' => $readOnly,
                'users' => $noAccess,
                'roles' => $noAccess,
                'settings' => $noAccess,
            ],
        ]);

        // 2b. TMCs
        $tmcsData = [
            ['name' => 'ATS Chennai TMC', 'code' => 'TMC-CHN', 'contact_person' => 'Aravind Raj', 'phone' => '+91 98401 11220', 'location' => 'Chennai', 'status' => 'active'],
            ['name' => 'ATS Madurai TMC', 'code' => 'TMC-MDU', 'contact_person' => 'Karthikeyan S', 'phone' => '+91 98421 33440', 'location' => 'Madurai', 'status' => 'active'],
            ['name' => 'ATS Coimbatore TMC', 'code' => 'TMC-CBE', 'contact_person' => 'Senthil Kumar', 'phone' => '+91 98940 55660', 'location' => 'Coimbatore', 'status' => 'active'],
        ];

        $tmcs = [];
        foreach ($tmcsData as $t) {
            $tmcs[$t['code']] = Tmc::updateOrCreate(['code' => $t['code']], $t);
        }

        // 3. Fleets
        $fleetsData = [
            ['tmc_id' => $tmcs['TMC-MDU']->id, 'name' => 'Sri Murugan Logistics', 'code' => 'SML', 'branch_city' => 'Madurai', 'vehicle_types' => 'HCV / Trailer', 'contact_person' => 'Mani T', 'contact_phone' => '+91 98421 44120', 'status' => 'active'],
            ['tmc_id' => $tmcs['TMC-CHN']->id, 'name' => 'Lakshmi Transport', 'code' => 'LKT', 'branch_city' => 'Chennai', 'vehicle_types' => 'LCV / MCV', 'contact_person' => 'Kumar A', 'contact_phone' => '+91 98402 77310', 'status' => 'active'],
            ['tmc_id' => $tmcs['TMC-CBE']->id, 'name' => 'Velu Brothers', 'code' => 'VLB', 'branch_city' => 'Coimbatore', 'vehicle_types' => 'Bus / Coach', 'contact_person' => 'Velu S', 'contact_phone' => '+91 98940 55218', 'status' => 'active'],
            ['tmc_id' => $tmcs['TMC-CBE']->id, 'name' => 'PR Logistics', 'code' => 'PRL', 'branch_city' => 'Salem', 'vehicle_types' => 'HCV / Trailer', 'contact_person' => 'Prakash R', 'contact_phone' => '+91 94431 88902', 'status' => 'active'],
        ];

        $fleets = [];
        foreach ($fleetsData as $f) {
            $fleets[$f['code']] = Fleet::updateOrCreate(['code' => $f['code']], $f);
        }

        // 4. Users
        $musfiq = User::updateOrCreate(['email' => 'esteban_schiller@gmail.com'], [
            'name' => 'Musfiq',
            'password' => Hash::make('password'),
            'role_id' => $adminRole->id,
            'fleet_id' => null,
            'branch' => 'Head Office',
            'status' => 'active',
        ]);

        $mani = User::updateOrCreate(['email' => 'mani.t@ats.in'], [
            'name' => 'Mani T',
            'password' => Hash::make('password'),
            'role_id' => $fleetManagerRole->id,
            'fleet_id' => $fleets['SML']->id,
            'tmc_id' => $fleets['SML']->tmc_id,
            'branch' => 'Madurai',
            'status' => 'active',
        ]);

        $suresh = User::updateOrCreate(['email' => 'suresh.m@ats.in'], [
            'name' => 'Suresh M',
            'password' => Hash::make('password'),
            'role_id' => $inspectorRole->id,
            'fleet_id' => $fleets['SML']->id,
            'tmc_id' => $fleets['SML']->tmc_id,
            'branch' => 'Madurai',
            'status' => 'active',
        ]);

        $kumar = User::updateOrCreate(['email' => 'kumar.a@ats.in'], [
            'name' => 'Kumar A',
            'password' => Hash::make('password'),
            'role_id' => $maintenanceRole->id,
            'fleet_id' => $fleets['LKT']->id,
            'tmc_id' => $fleets['LKT']->tmc_id,
            'branch' => 'Chennai',
            'status' => 'active',
        ]);

        // 5. Vehicles (Exact UI vehicles + supporting operational fleet)
        $vehiclesData = [
            ['fleet' => 'SML', 'registration_no' => 'TN 38 AC 2341', 'category' => 'HCV 6x2', 'make_model' => 'Ashok Leyland 3520', 'odometer_km' => 124502, 'driver_name' => 'Ramesh K', 'tyre_slots_count' => 12, 'health_status' => 'critical'],
            ['fleet' => 'SML', 'registration_no' => 'TN 59 BK 9102', 'category' => 'Trailer 8x2', 'make_model' => 'Tata Prima 5530.S', 'odometer_km' => 198420, 'driver_name' => 'Karthik R', 'tyre_slots_count' => 14, 'health_status' => 'warning'],
            ['fleet' => 'LKT', 'registration_no' => 'TN 22 AK 7701', 'category' => 'MCV 4x2', 'make_model' => 'Eicher Pro 3015', 'odometer_km' => 84210, 'driver_name' => 'Senthil P', 'tyre_slots_count' => 6, 'health_status' => 'warning'],
            ['fleet' => 'PRL', 'registration_no' => 'TN 45 GH 3310', 'category' => 'HCV 6x4', 'make_model' => 'BharatBenz 3528C', 'odometer_km' => 156780, 'driver_name' => 'Murugan V', 'tyre_slots_count' => 12, 'health_status' => 'critical'],
            ['fleet' => 'VLB', 'registration_no' => 'TN 12 DF 5523', 'category' => 'Bus Coach', 'make_model' => 'Volvo B8R 13.5m', 'odometer_km' => 210450, 'driver_name' => 'Arjun S', 'tyre_slots_count' => 6, 'health_status' => 'healthy'],
            // Additional operational vehicles
            ['fleet' => 'SML', 'registration_no' => 'TN 58 CD 4419', 'category' => 'HCV 6x2', 'make_model' => 'Ashok Leyland 2820', 'odometer_km' => 92340, 'driver_name' => 'Bala M', 'tyre_slots_count' => 10, 'health_status' => 'healthy'],
            ['fleet' => 'SML', 'registration_no' => 'TN 59 AX 1184', 'category' => 'Trailer 8x2', 'make_model' => 'Tata Signa 4825.T', 'odometer_km' => 145800, 'driver_name' => 'Dinesh K', 'tyre_slots_count' => 12, 'health_status' => 'healthy'],
            ['fleet' => 'LKT', 'registration_no' => 'TN 09 EF 6620', 'category' => 'LCV 4x2', 'make_model' => 'Ashok Leyland Dost+', 'odometer_km' => 54120, 'driver_name' => 'Prabhu N', 'tyre_slots_count' => 4, 'health_status' => 'healthy'],
            ['fleet' => 'LKT', 'registration_no' => 'TN 11 JK 8832', 'category' => 'MCV 4x2', 'make_model' => 'Eicher Pro 2110', 'odometer_km' => 76400, 'driver_name' => 'Vijay T', 'tyre_slots_count' => 6, 'health_status' => 'healthy'],
            ['fleet' => 'VLB', 'registration_no' => 'TN 37 LM 2094', 'category' => 'Bus Coach', 'make_model' => 'Scania Metrolink HD', 'odometer_km' => 182300, 'driver_name' => 'Selvam R', 'tyre_slots_count' => 6, 'health_status' => 'warning'],
            ['fleet' => 'VLB', 'registration_no' => 'TN 38 PQ 7745', 'category' => 'Bus Coach', 'make_model' => 'Ashok Leyland Oyster', 'odometer_km' => 112900, 'driver_name' => 'Gopi K', 'tyre_slots_count' => 6, 'health_status' => 'healthy'],
            ['fleet' => 'PRL', 'registration_no' => 'TN 30 RS 9012', 'category' => 'HCV 6x4', 'make_model' => 'Tata Prima 3530.K', 'odometer_km' => 138500, 'driver_name' => 'Naveen S', 'tyre_slots_count' => 12, 'health_status' => 'healthy'],
        ];

        $vehicles = [];
        foreach ($vehiclesData as $v) {
            $fleet = $fleets[$v['fleet']];
            $vehicles[$v['registration_no']] = Vehicle::updateOrCreate(
                ['registration_no' => $v['registration_no']],
                [
                    'fleet_id' => $fleet->id,
                    'branch' => $fleet->branch_city,
                    'route' => match ($fleet->branch_city) {
                        'Chennai' => 'Chennai — Bengaluru NH48',
                        'Coimbatore' => 'Coimbatore — Kochi NH544',
                        'Salem' => 'Salem — Madurai NH44',
                        default => 'Madurai — Chennai NH44',
                    },
                    'inspection_location' => $fleet->branch_city.' Hub',
                    'category' => $v['category'],
                    'make_model' => $v['make_model'],
                    'odometer_km' => $v['odometer_km'],
                    'driver_name' => $v['driver_name'],
                    'tyre_slots_count' => $v['tyre_slots_count'],
                    'health_status' => $v['health_status'],
                    'last_inspection_at' => Carbon::now()->subDays(rand(1, 10)),
                ]
            );
        }

        // 6. Tyres (mounted + stock across Apollo, Bridgestone, CEAT, MRF, JK Tyre, BKT)
        $brands = [
            ['brand' => 'Apollo', 'model' => 'EnduRace LD', 'size' => '295/80R22.5', 'cost' => 24500],
            ['brand' => 'Bridgestone', 'model' => 'R150 II', 'size' => '295/80R22.5', 'cost' => 28900],
            ['brand' => 'CEAT', 'model' => 'Winmile X3', 'size' => '10.00R20', 'cost' => 22800],
            ['brand' => 'MRF', 'model' => 'S3C8+ Steel', 'size' => '295/80R22.5', 'cost' => 25200],
            ['brand' => 'JK Tyre', 'model' => 'Jetway JUH5', 'size' => '10.00R20', 'cost' => 21900],
            ['brand' => 'BKT', 'model' => 'Earthmax SR', 'size' => '11.00R20', 'cost' => 26400],
        ];

        $tyreCounter = 1;
        $mountedTyresByVehicle = [];

        foreach ($vehicles as $regNo => $vehicle) {
            $mountedTyresByVehicle[$regNo] = [];
            for ($slot = 1; $slot <= $vehicle->tyre_slots_count; $slot++) {
                $slotName = 'P'.$slot;
                $brandInfo = $brands[($tyreCounter - 1) % count($brands)];
                $serial = sprintf('ATS-%s-%04d', strtoupper(substr($brandInfo['brand'], 0, 3)), $tyreCounter);

                // Deterministic critical/warning slots matching UI alerts
                $rtd = 11.2;
                $psi = 92;
                $stage = 'running';

                if ($regNo === 'TN 38 AC 2341' && $slot === 3) {
                    $rtd = 2.1;
                    $psi = 88;
                } elseif ($regNo === 'TN 38 AC 2341' && $slot === 8) {
                    $rtd = 2.6;
                    $psi = 84;
                } elseif ($regNo === 'TN 59 BK 9102' && $slot === 7) {
                    $rtd = 5.2;
                    $psi = 68;
                } elseif ($regNo === 'TN 45 GH 3310' && $slot === 4) {
                    $rtd = 2.8;
                    $psi = 74;
                } elseif ($regNo === 'TN 22 AK 7701' && $slot === 2) {
                    $rtd = 4.5;
                    $psi = 104;
                } elseif ($slot % 7 === 0) {
                    $rtd = 4.8;
                    $psi = 77;
                } elseif ($slot % 5 === 0) {
                    $rtd = 8.4;
                    $psi = 90;
                    $stage = 'retread';
                }

                $tyre = Tyre::updateOrCreate(['serial_no' => $serial], [
                    'brand' => $brandInfo['brand'],
                    'model' => $brandInfo['model'],
                    'size' => $brandInfo['size'],
                    'fleet_id' => $vehicle->fleet_id,
                    'vehicle_id' => $vehicle->id,
                    'slot_position' => $slotName,
                    'lifecycle_stage' => $stage,
                    'stock_category' => $stage === 'retread' ? 'Retread' : 'New',
                    'current_rtd_mm' => $rtd,
                    'initial_rtd_mm' => 16.0,
                    'current_psi' => $psi,
                    'purchase_cost' => $brandInfo['cost'],
                    'total_km_run' => rand(18000, 95000),
                    'installed_at' => Carbon::now()->subMonths(rand(2, 14)),
                ]);

                $mountedTyresByVehicle[$regNo][$slotName] = $tyre;
                $tyreCounter++;
            }
        }

        // Unmounted inventory stock tyres (5 stock categories)
        $stockStages = [
            'new' => 14,
            'retread' => 10,
            'awaiting_retread' => 6,
            'Damaged-Repairable' => 4,
            'scrap' => 8,
        ];
        $fleetList = array_values($fleets);
        foreach ($stockStages as $stage => $count) {
            for ($i = 0; $i < $count; $i++) {
                $brandInfo = $brands[($tyreCounter - 1) % count($brands)];
                $fleet = $fleetList[$i % count($fleetList)];
                $serial = sprintf('ATS-STK-%04d', $tyreCounter);
                $rtd = match ($stage) {
                    'new' => 16.0,
                    'retread' => 13.5,
                    'awaiting_retread' => 3.2,
                    'Damaged-Repairable' => 4.5,
                    'scrap' => 1.4,
                };
                $stockCategory = match ($stage) {
                    'new' => 'New',
                    'retread' => 'Retread',
                    'awaiting_retread' => 'Worn Out-Good casing',
                    'Damaged-Repairable' => 'Damaged-Repairable',
                    'scrap' => 'Scrap',
                };

                Tyre::updateOrCreate(['serial_no' => $serial], [
                    'brand' => $brandInfo['brand'],
                    'model' => $brandInfo['model'],
                    'size' => $brandInfo['size'],
                    'fleet_id' => $fleet->id,
                    'vehicle_id' => null,
                    'slot_position' => null,
                    'lifecycle_stage' => $stage,
                    'stock_category' => $stockCategory,
                    'current_rtd_mm' => $rtd,
                    'initial_rtd_mm' => 16.0,
                    'current_psi' => $stage === 'new' ? 0 : 85,
                    'purchase_cost' => $brandInfo['cost'],
                    'total_km_run' => $stage === 'new' ? 0 : rand(65000, 140000),
                    'installed_at' => null,
                ]);
                $tyreCounter++;
            }
        }

        // 7. Inspections & Inspection Items
        if (Inspection::count() === 0) {
            $inspectionTargets = [
                ['reg' => 'TN 38 AC 2341', 'inspector' => $suresh, 'date' => '2026-04-23', 'status' => 'done', 'notes' => 'P3 & P8 below 3.0mm critical threshold. Immediate replacement scheduled.'],
                ['reg' => 'TN 59 BK 9102', 'inspector' => $suresh, 'date' => Carbon::now()->subDays(1)->toDateString(), 'status' => 'done', 'notes' => 'P7 low pressure detected (68 PSI).'],
                ['reg' => 'TN 22 AK 7701', 'inspector' => $kumar, 'date' => Carbon::now()->subDays(2)->toDateString(), 'status' => 'done', 'notes' => 'Front axle alignment overdue by 2,300 KM.'],
                ['reg' => 'TN 45 GH 3310', 'inspector' => $musfiq, 'date' => Carbon::now()->subDays(2)->toDateString(), 'status' => 'in_progress', 'notes' => 'Sidewall bulge observed on P4.'],
                ['reg' => 'TN 12 DF 5523', 'inspector' => $musfiq, 'date' => Carbon::now()->subDays(3)->toDateString(), 'status' => 'done', 'notes' => 'All coach tyres healthy and balanced.'],
            ];

            foreach ($inspectionTargets as $target) {
                $vehicle = $vehicles[$target['reg']];
                $slotTyres = $mountedTyresByVehicle[$target['reg']];
                $criticalCount = 0;
                $rtdSum = 0;

                foreach ($slotTyres as $tyre) {
                    if ($tyre->current_rtd_mm <= 3.0) {
                        $criticalCount++;
                    }
                    $rtdSum += (float) $tyre->current_rtd_mm;
                }

                $inspection = Inspection::create([
                    'vehicle_id' => $vehicle->id,
                    'fleet_id' => $vehicle->fleet_id,
                    'inspector_id' => $target['inspector']->id,
                    'driver_name' => $vehicle->driver_name,
                    'odometer_km' => $vehicle->odometer_km,
                    'route' => $vehicle->route,
                    'inspection_location' => $vehicle->inspection_location,
                    'inspection_date' => $target['date'],
                    'total_tyres' => count($slotTyres),
                    'critical_count' => $criticalCount,
                    'avg_rtd_mm' => round($rtdSum / max(1, count($slotTyres)), 2),
                    'status' => $target['status'],
                    'notes' => $target['notes'],
                ]);

                foreach ($slotTyres as $slotName => $tyre) {
                    $rtd = (float) $tyre->current_rtd_mm;
                    $psi = (int) $tyre->current_psi;
                    $condition = $rtd <= 3.0 ? 'critical' : ($rtd <= 6.0 ? 'watch' : 'healthy');
                    $issueType = null;
                    if ($rtd <= 3.0) {
                        $issueType = $target['reg'] === 'TN 45 GH 3310' ? 'sidewall' : 'wear';
                    } elseif ($psi < 80 || $psi > 100) {
                        $issueType = 'pressure';
                    } elseif ($target['reg'] === 'TN 22 AK 7701' && $slotName === 'P2') {
                        $issueType = 'alignment';
                    }

                    InspectionItem::create([
                        'inspection_id' => $inspection->id,
                        'tyre_id' => $tyre->id,
                        'slot_position' => $slotName,
                        'rtd_mm' => $rtd,
                        'psi' => $psi,
                        'condition' => $condition,
                        'issue_type' => $issueType,
                        'alert_category' => $issueType ? (in_array($issueType, ['alignment', 'rotation'], true) ? 'periodical_maintenance' : 'problem_rectification') : null,
                        'rectification_status' => 'Open',
                        'remarks' => $issueType ? ucfirst($issueType).' attention required' : 'Normal tread & pressure',
                    ]);
                }
            }
        }

        // 8. Active Alerts (exact UI alerts + operational alerts)
        if (Alert::count() === 0) {
            Alert::insert([
                [
                    'fleet_id' => $fleets['SML']->id,
                    'vehicle_id' => $vehicles['TN 38 AC 2341']->id,
                    'tyre_id' => $mountedTyresByVehicle['TN 38 AC 2341']['P3']->id,
                    'slot_position' => 'P3',
                    'title' => 'TN 38 AC 2341 — Tyre P3',
                    'message' => 'RTD 2.1mm — Critical replacement needed',
                    'category' => 'rtd_critical',
                    'alert_category' => 'problem_rectification',
                    'severity' => 'critical',
                    'is_resolved' => false,
                    'rectification_status' => 'Open',
                    'created_at' => Carbon::now()->subMinutes(18),
                    'updated_at' => Carbon::now()->subMinutes(18),
                ],
                [
                    'fleet_id' => $fleets['SML']->id,
                    'vehicle_id' => $vehicles['TN 59 BK 9102']->id,
                    'tyre_id' => $mountedTyresByVehicle['TN 59 BK 9102']['P7']->id,
                    'slot_position' => 'P7',
                    'title' => 'TN 59 BK 9102 — Tyre P7',
                    'message' => 'Low pressure 68 PSI',
                    'category' => 'pressure',
                    'alert_category' => 'problem_rectification',
                    'severity' => 'warning',
                    'is_resolved' => false,
                    'rectification_status' => 'Open',
                    'created_at' => Carbon::now()->subMinutes(42),
                    'updated_at' => Carbon::now()->subMinutes(42),
                ],
                [
                    'fleet_id' => $fleets['PRL']->id,
                    'vehicle_id' => $vehicles['TN 45 GH 3310']->id,
                    'tyre_id' => $mountedTyresByVehicle['TN 45 GH 3310']['P4']->id,
                    'slot_position' => 'P4',
                    'title' => 'TN 45 GH 3310 — Sidewall damage',
                    'message' => 'Immediate removal advised',
                    'category' => 'sidewall',
                    'alert_category' => 'problem_rectification',
                    'severity' => 'critical',
                    'is_resolved' => false,
                    'rectification_status' => 'Open',
                    'created_at' => Carbon::now()->subHours(2),
                    'updated_at' => Carbon::now()->subHours(2),
                ],
                [
                    'fleet_id' => $fleets['SML']->id,
                    'vehicle_id' => $vehicles['TN 38 AC 2341']->id,
                    'tyre_id' => $mountedTyresByVehicle['TN 38 AC 2341']['P8']->id,
                    'slot_position' => 'P8',
                    'title' => 'TN 38 AC 2341 — Tyre P8',
                    'message' => 'Uneven shoulder wear (RTD 2.6mm) — Check camber & replace',
                    'category' => 'wear',
                    'alert_category' => 'problem_rectification',
                    'severity' => 'critical',
                    'is_resolved' => false,
                    'rectification_status' => 'Open',
                    'created_at' => Carbon::now()->subHours(3),
                    'updated_at' => Carbon::now()->subHours(3),
                ],
                [
                    'fleet_id' => $fleets['LKT']->id,
                    'vehicle_id' => $vehicles['TN 22 AK 7701']->id,
                    'tyre_id' => $mountedTyresByVehicle['TN 22 AK 7701']['P2']->id,
                    'slot_position' => 'P2',
                    'title' => 'TN 22 AK 7701 — Over-inflation',
                    'message' => 'High pressure 104 PSI detected (Max 100 PSI) — Bleed to 92 PSI',
                    'category' => 'pressure',
                    'alert_category' => 'problem_rectification',
                    'severity' => 'warning',
                    'is_resolved' => false,
                    'rectification_status' => 'Open',
                    'created_at' => Carbon::now()->subHours(5),
                    'updated_at' => Carbon::now()->subHours(5),
                ],
                [
                    'fleet_id' => $fleets['VLB']->id,
                    'vehicle_id' => $vehicles['TN 12 DF 5523']->id,
                    'tyre_id' => $mountedTyresByVehicle['TN 12 DF 5523']['P3']->id,
                    'slot_position' => 'P3',
                    'title' => 'TN 12 DF 5523 — Tread puncture',
                    'message' => 'Embedded nail found on crown area — Patch repair required',
                    'category' => 'damage',
                    'alert_category' => 'problem_rectification',
                    'severity' => 'warning',
                    'is_resolved' => false,
                    'rectification_status' => 'Open',
                    'created_at' => Carbon::now()->subHours(7),
                    'updated_at' => Carbon::now()->subHours(7),
                ],
                [
                    'fleet_id' => $fleets['LKT']->id,
                    'vehicle_id' => $vehicles['TN 11 JK 8832']->id,
                    'tyre_id' => $mountedTyresByVehicle['TN 11 JK 8832']['P1']->id,
                    'slot_position' => 'P1',
                    'title' => 'TN 11 JK 8832 — Valve cap missing',
                    'message' => 'Missing brass valve extension cap on steer axle P1',
                    'category' => 'vehicle_parts',
                    'alert_category' => 'problem_rectification',
                    'severity' => 'info',
                    'is_resolved' => false,
                    'rectification_status' => 'Open',
                    'created_at' => Carbon::now()->subHours(9),
                    'updated_at' => Carbon::now()->subHours(9),
                ],
                [
                    'fleet_id' => $fleets['PRL']->id,
                    'vehicle_id' => $vehicles['TN 30 RS 9012']->id,
                    'tyre_id' => $mountedTyresByVehicle['TN 30 RS 9012']['P6']->id,
                    'slot_position' => 'P6',
                    'title' => 'TN 30 RS 9012 — Dual mating mismatch',
                    'message' => '2.4mm RTD difference between inner P5 & outer P6 duals',
                    'category' => 'wear',
                    'alert_category' => 'problem_rectification',
                    'severity' => 'warning',
                    'is_resolved' => false,
                    'rectification_status' => 'Open',
                    'created_at' => Carbon::now()->subHours(11),
                    'updated_at' => Carbon::now()->subHours(11),
                ],
                [
                    'fleet_id' => $fleets['LKT']->id,
                    'vehicle_id' => $vehicles['TN 22 AK 7701']->id,
                    'tyre_id' => $mountedTyresByVehicle['TN 22 AK 7701']['P2']->id,
                    'slot_position' => 'P2',
                    'title' => 'TN 22 AK 7701 — Alignment due',
                    'message' => 'Overdue by 2,300 KM',
                    'category' => 'alignment',
                    'alert_category' => 'periodical_maintenance',
                    'severity' => 'info',
                    'is_resolved' => false,
                    'rectification_status' => 'Open',
                    'created_at' => Carbon::now()->subHours(4),
                    'updated_at' => Carbon::now()->subHours(4),
                ],
                [
                    'fleet_id' => $fleets['VLB']->id,
                    'vehicle_id' => $vehicles['TN 37 LM 2094']->id,
                    'tyre_id' => $mountedTyresByVehicle['TN 37 LM 2094']['P5']->id,
                    'slot_position' => 'P5',
                    'title' => 'TN 37 LM 2094 — Rotation due',
                    'message' => 'Scheduled 40,000 KM axle rotation',
                    'category' => 'rotation',
                    'alert_category' => 'periodical_maintenance',
                    'severity' => 'warning',
                    'is_resolved' => false,
                    'rectification_status' => 'Open',
                    'created_at' => Carbon::now()->subHours(6),
                    'updated_at' => Carbon::now()->subHours(6),
                ],
            ]);
        }

        // 9. Maintenance Schedules & Histories
        if (MaintenanceSchedule::count() === 0) {
            $sched1 = MaintenanceSchedule::create([
                'fleet_id' => $fleets['SML']->id,
                'vehicle_id' => $vehicles['TN 38 AC 2341']->id,
                'tyre_id' => $mountedTyresByVehicle['TN 38 AC 2341']['P3']->id,
                'assigned_to' => $mani->id,
                'task_type' => 'tyre_replacement',
                'last_done_km' => 115000,
                'last_done_date' => Carbon::now()->subDays(25),
                'interval_km' => 10000,
                'title' => 'Replace critical P3 tyre (RTD 2.1mm)',
                'due_date' => Carbon::now()->addDays(1),
                'scheduled_at' => Carbon::now()->addDays(1)->setTime(14, 30),
                'due_km' => 125000,
                'priority' => 'high',
                'status' => 'due_soon',
                'notes' => 'Replace P3 tyre at Madurai hub.',
            ]);

            $sched2 = MaintenanceSchedule::create([
                'fleet_id' => $fleets['LKT']->id,
                'vehicle_id' => $vehicles['TN 22 AK 7701']->id,
                'tyre_id' => $mountedTyresByVehicle['TN 22 AK 7701']['P2']->id,
                'assigned_to' => $kumar->id,
                'task_type' => 'alignment',
                'last_done_km' => 72000,
                'last_done_date' => Carbon::now()->subDays(32),
                'interval_km' => 10000,
                'title' => 'Front axle wheel alignment & balancing',
                'due_date' => Carbon::now()->subDays(2),
                'scheduled_at' => Carbon::now()->subDays(2)->setTime(10, 0),
                'due_km' => 82000,
                'priority' => 'high',
                'status' => 'overdue',
                'notes' => 'Front axle alignment overdue by 2,210 KM.',
            ]);

            MaintenanceSchedule::create([
                'fleet_id' => $fleets['PRL']->id,
                'vehicle_id' => $vehicles['TN 45 GH 3310']->id,
                'tyre_id' => $mountedTyresByVehicle['TN 45 GH 3310']['P4']->id,
                'assigned_to' => $musfiq->id,
                'task_type' => 'powdering',
                'last_done_km' => 142500,
                'last_done_date' => Carbon::now()->subDays(18),
                'interval_km' => 15000,
                'title' => 'Sidewall inspection & rim powdering',
                'due_date' => Carbon::now()->addDays(3),
                'scheduled_at' => Carbon::now()->addDays(3)->setTime(11, 0),
                'due_km' => 157500,
                'priority' => 'medium',
                'status' => 'due_soon',
                'notes' => 'Inspect P4 sidewall and complete rim powdering.',
            ]);

            MaintenanceSchedule::create([
                'fleet_id' => $fleets['SML']->id,
                'vehicle_id' => $vehicles['TN 59 BK 9102']->id,
                'tyre_id' => $mountedTyresByVehicle['TN 59 BK 9102']['P5']->id,
                'assigned_to' => $mani->id,
                'task_type' => 'rotation',
                'last_done_km' => 190000,
                'last_done_date' => Carbon::now()->subDays(10),
                'interval_km' => 15000,
                'title' => 'Axle tyre rotation',
                'due_date' => Carbon::now()->addDays(12),
                'scheduled_at' => Carbon::now()->addDays(12)->setTime(15, 0),
                'due_km' => 205000,
                'priority' => 'medium',
                'status' => 'on_track',
                'notes' => 'Standard 15,000 KM cross-axle rotation.',
            ]);

            MaintenanceHistory::create([
                'maintenance_schedule_id' => $sched1->id,
                'fleet_id' => $fleets['SML']->id,
                'vehicle_id' => $vehicles['TN 58 CD 4419']->id,
                'tyre_id' => $mountedTyresByVehicle['TN 58 CD 4419']['P1']->id,
                'performed_by' => $mani->id,
                'technician_name' => 'Rajan M',
                'task_type' => 'rotation',
                'summary' => 'Completed 6-wheel cross rotation and nitrogen top-up to 92 PSI.',
                'notes' => 'Completed 6-wheel cross rotation and nitrogen top-up to 92 PSI.',
                'cost' => 1850.00,
                'odometer_km' => 91800,
                'next_due_km' => 106800,
                'performed_at' => Carbon::now()->subDays(5),
            ]);

            MaintenanceHistory::create([
                'maintenance_schedule_id' => $sched2->id,
                'fleet_id' => $fleets['LKT']->id,
                'vehicle_id' => $vehicles['TN 09 EF 6620']->id,
                'tyre_id' => $mountedTyresByVehicle['TN 09 EF 6620']['P1']->id,
                'performed_by' => $kumar->id,
                'technician_name' => 'Kumar A',
                'task_type' => 'alignment',
                'summary' => 'All axles aligned at Chennai hub.',
                'notes' => 'All axles aligned at Chennai hub.',
                'cost' => 2400.00,
                'odometer_km' => 53900,
                'next_due_km' => 63900,
                'performed_at' => Carbon::now()->subDays(8),
            ]);
        }

        // 10. Tyre Cost Logs (drives Cost Per KM, Monthly Spend, Retread Savings, Replacement Cost)
        if (TyreCostLog::count() === 0) {
            $now = Carbon::now();
            TyreCostLog::insert([
                [
                    'fleet_id' => $fleets['SML']->id,
                    'vehicle_id' => $vehicles['TN 38 AC 2341']->id,
                    'tyre_id' => $mountedTyresByVehicle['TN 38 AC 2341']['P1']->id,
                    'cost_type' => 'purchase',
                    'amount' => 185000.00,
                    'savings_amount' => 0,
                    'km_covered' => 142000,
                    'logged_at' => $now->copy()->subDays(4),
                    'description' => 'Batch replacement of 8 Apollo EnduRace LD tyres',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'fleet_id' => $fleets['SML']->id,
                    'vehicle_id' => $vehicles['TN 59 BK 9102']->id,
                    'tyre_id' => $mountedTyresByVehicle['TN 59 BK 9102']['P5']->id,
                    'cost_type' => 'retread',
                    'amount' => 94000.00,
                    'savings_amount' => 112000.00,
                    'km_covered' => 118000,
                    'logged_at' => $now->copy()->subDays(6),
                    'description' => 'Hot-cure retreading batch for Trailer 8x2 casings',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'fleet_id' => $fleets['LKT']->id,
                    'vehicle_id' => $vehicles['TN 22 AK 7701']->id,
                    'tyre_id' => $mountedTyresByVehicle['TN 22 AK 7701']['P2']->id,
                    'cost_type' => 'alignment',
                    'amount' => 42000.00,
                    'savings_amount' => 18000.00,
                    'km_covered' => 64000,
                    'logged_at' => $now->copy()->subDays(3),
                    'description' => 'Monthly alignment & balancing across MCV fleet',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'fleet_id' => $fleets['VLB']->id,
                    'vehicle_id' => $vehicles['TN 12 DF 5523']->id,
                    'tyre_id' => $mountedTyresByVehicle['TN 12 DF 5523']['P1']->id,
                    'cost_type' => 'purchase',
                    'amount' => 135000.00,
                    'savings_amount' => 0,
                    'km_covered' => 98000,
                    'logged_at' => $now->copy()->subDays(2),
                    'description' => 'Bridgestone steer axle replacements for Volvo coaches',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'fleet_id' => $fleets['PRL']->id,
                    'vehicle_id' => $vehicles['TN 45 GH 3310']->id,
                    'tyre_id' => $mountedTyresByVehicle['TN 45 GH 3310']['P4']->id,
                    'cost_type' => 'retread',
                    'amount' => 68000.00,
                    'savings_amount' => 60000.00,
                    'km_covered' => 88000,
                    'logged_at' => $now->copy()->subDays(1),
                    'description' => 'Cold-process retread recovery for Salem HCV units',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }
    }
}
