<?php

namespace Tests\Feature;

use App\Models\Fleet;
use App\Models\MaintenanceSchedule;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\Tmc;
use App\Models\Tyre;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\VehicleHealthService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FleetAndVehicleCrudTest extends TestCase
{
    use RefreshDatabase;

    private Role $adminRole;

    private Role $fleetManagerRole;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $allCrud = ['create' => true, 'read' => true, 'update' => true, 'delete' => true];
        $readOnly = ['create' => false, 'read' => true, 'update' => false, 'delete' => false];

        $this->adminRole = Role::create([
            'name' => 'Admin',
            'slug' => 'admin',
            'permissions' => [
                'dashboard' => $allCrud,
                'alerts' => $allCrud,
                'fleets' => $allCrud,
                'vehicles' => $allCrud,
            ],
        ]);

        $this->fleetManagerRole = Role::create([
            'name' => 'Fleet Manager',
            'slug' => 'fleet-manager',
            'permissions' => [
                'dashboard' => $readOnly,
                'alerts' => $readOnly,
                'fleets' => $readOnly,
                'vehicles' => $allCrud,
            ],
        ]);

        $this->admin = User::create([
            'name' => 'Musfiq',
            'email' => 'admin@ats.in',
            'password' => Hash::make('password'),
            'role_id' => $this->adminRole->id,
            'status' => 'active',
        ]);

        SystemSetting::create(['key' => 'critical_rtd_mm', 'value' => '3.0', 'group' => 'thresholds', 'label' => 'Critical RTD']);
        SystemSetting::create(['key' => 'watchlist_rtd_max_mm', 'value' => '6.0', 'group' => 'thresholds', 'label' => 'Watchlist RTD']);
        SystemSetting::create(['key' => 'min_psi', 'value' => '80', 'group' => 'thresholds', 'label' => 'Min PSI']);
        SystemSetting::create(['key' => 'max_psi', 'value' => '100', 'group' => 'thresholds', 'label' => 'Max PSI']);
    }

    public function test_admin_can_crud_fleets_and_auto_create_fleet_manager_account(): void
    {
        $tmc = Tmc::create([
            'name' => 'ATS Madurai TMC',
            'code' => 'TMC-MDU',
            'contact_person' => 'Karthikeyan S',
            'phone' => '+91 98421 33440',
            'location' => 'Madurai',
            'status' => 'active',
        ]);

        $this->actingAs($this->admin)
            ->get(route('fleets.index'))
            ->assertOk()
            ->assertSee('Fleet Management')
            ->assertSee('Select TMC');

        // Create fleet with password -> auto-creates Fleet Manager user
        $createRes = $this->actingAs($this->admin)->postJson(route('fleets.store'), [
            'tmc_id' => $tmc->id,
            'name' => 'Kaveri Cargo Movers',
            'branch_city' => 'Trichy',
            'contact_person' => 'Raja K',
            'contact_phone' => '9876543210',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'status' => 'on_hold',
        ]);

        $createRes->assertCreated()->assertJson(['ok' => true]);

        $fleet = Fleet::where('name', 'Kaveri Cargo Movers')->firstOrFail();
        $this->assertSame('on_hold', $fleet->status);
        $this->assertSame('Trichy', $fleet->branch_city);

        $manager = User::where('fleet_id', $fleet->id)->first();
        $this->assertNotNull($manager);
        $this->assertSame($this->fleetManagerRole->id, $manager->role_id);
        $this->assertSame('Trichy', $manager->branch);

        // AJAX search
        $this->actingAs($this->admin)
            ->getJson(route('fleets.index', ['search' => 'Kaveri']))
            ->assertOk()
            ->assertJsonPath('totalFleets', 1)
            ->assertJsonPath('filteredCount', 1);

        // Update fleet
        $this->actingAs($this->admin)->putJson(route('fleets.update', $fleet), [
            'tmc_id' => $tmc->id,
            'name' => 'Kaveri Logistics',
            'branch_city' => 'Madurai',
            'contact_person' => 'Raja K',
            'contact_phone' => '9876500000',
            'status' => 'active',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('fleets', [
            'id' => $fleet->id,
            'name' => 'Kaveri Logistics',
            'branch_city' => 'Madurai',
            'status' => 'active',
        ]);

        // Delete fleet
        $this->actingAs($this->admin)
            ->deleteJson(route('fleets.destroy', $fleet))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseMissing('fleets', ['id' => $fleet->id]);
    }

    public function test_fleet_validation_returns_422_on_password_mismatch(): void
    {
        $tmc = Tmc::create([
            'name' => 'ATS Chennai TMC',
            'code' => 'TMC-CHN',
            'location' => 'Chennai',
            'status' => 'active',
        ]);

        $this->actingAs($this->admin)->postJson(route('fleets.store'), [
            'tmc_id' => $tmc->id,
            'name' => 'Test Fleet',
            'branch_city' => 'Chennai',
            'contact_person' => 'Anand',
            'contact_phone' => '9999999999',
            'password' => 'secret123',
            'password_confirmation' => 'different',
            'status' => 'active',
        ])->assertStatus(422)->assertJsonValidationErrors(['password']);
    }

    public function test_admin_can_crud_vehicles_filter_and_view_details(): void
    {
        $fleet = Fleet::create([
            'name' => 'Sri Murugan Logistics',
            'code' => 'SML',
            'branch_city' => 'Madurai',
            'vehicle_types' => 'HCV / Trailer',
            'status' => 'active',
        ]);

        $this->actingAs($this->admin)
            ->get(route('vehicles.index'))
            ->assertOk()
            ->assertSee('Vehicles');

        // Store vehicle
        $res = $this->actingAs($this->admin)->postJson(route('vehicles.store'), [
            'registration_no' => 'TN 38 AC 2341',
            'fleet_id' => $fleet->id,
            'vehicle_type' => 'HCV',
            'axle_layout' => '6x4',
            'driver_name' => 'Ramesh K',
            'driver_phone' => '9842100001',
            'branch' => 'Madurai',
            'odometer_km' => 124502,
            'status' => 'running',
        ]);

        $res->assertCreated()->assertJson(['ok' => true]);

        $vehicle = Vehicle::where('registration_no', 'TN 38 AC 2341')->firstOrFail();
        $this->assertSame(12, $vehicle->tyre_slots_count);
        $this->assertSame(100, $vehicle->health_score);
        $this->assertSame('1,24,502', $vehicle->formatted_odometer);

        // Live filters via AJAX
        $this->actingAs($this->admin)
            ->getJson(route('vehicles.index', [
                'fleet_id' => $fleet->id,
                'status' => 'running',
                'inspection_status' => 'due',
                'search' => '2341',
            ]))
            ->assertOk()
            ->assertJsonPath('filteredCount', 1)
            ->assertJsonPath('activeVehiclesCount', 1);

        // View detail JSON
        $this->actingAs($this->admin)
            ->getJson(route('vehicles.show', $vehicle))
            ->assertOk()
            ->assertJsonPath('vehicle.registration_no', 'TN 38 AC 2341')
            ->assertJsonPath('vehicle.total_tyre_slots', 12);

        // Update vehicle
        $this->actingAs($this->admin)->putJson(route('vehicles.update', $vehicle), [
            'registration_no' => 'TN 38 AC 2341',
            'fleet_id' => $fleet->id,
            'vehicle_type' => 'Trailer',
            'axle_layout' => '8x2',
            'driver_name' => 'Dinesh P',
            'driver_phone' => '9842100002',
            'branch' => 'Chennai',
            'odometer_km' => 130000,
            'status' => 'maintenance',
        ])->assertOk()->assertJson(['ok' => true]);

        $vehicle->refresh();
        $this->assertSame(14, $vehicle->tyre_slots_count);
        $this->assertSame('maintenance', $vehicle->status);

        // Delete vehicle
        $this->actingAs($this->admin)
            ->deleteJson(route('vehicles.destroy', $vehicle))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseMissing('vehicles', ['id' => $vehicle->id]);
    }

    public function test_fleet_manager_is_scoped_to_own_fleet(): void
    {
        $fleetA = Fleet::create([
            'name' => 'Fleet A',
            'code' => 'FA',
            'branch_city' => 'Madurai',
            'vehicle_types' => 'HCV / Trailer',
            'status' => 'active',
        ]);
        $fleetB = Fleet::create([
            'name' => 'Fleet B',
            'code' => 'FB',
            'branch_city' => 'Chennai',
            'vehicle_types' => 'LCV / MCV',
            'status' => 'active',
        ]);

        $managerA = User::create([
            'name' => 'Manager A',
            'email' => 'managera@ats.in',
            'password' => Hash::make('password'),
            'role_id' => $this->fleetManagerRole->id,
            'fleet_id' => $fleetA->id,
            'branch' => 'Madurai',
            'status' => 'active',
        ]);

        $vehicleB = Vehicle::create([
            'fleet_id' => $fleetB->id,
            'registration_no' => 'TN 09 ZZ 9999',
            'category' => 'MCV 4x2',
            'vehicle_type' => 'MCV',
            'axle_layout' => '4x2',
            'odometer_km' => 50000,
            'tyre_slots_count' => 6,
            'status' => 'running',
            'inspection_status' => 'done',
        ]);

        // Cannot view or delete Fleet B's vehicle
        $this->actingAs($managerA)
            ->getJson(route('vehicles.show', $vehicleB))
            ->assertStatus(403);

        $this->actingAs($managerA)
            ->deleteJson(route('vehicles.destroy', $vehicleB))
            ->assertStatus(403);
    }

    public function test_vehicle_health_service_calculates_score_and_slots_from_tyres_and_maintenance(): void
    {
        $fleet = Fleet::create([
            'name' => 'Health Fleet',
            'code' => 'HF',
            'branch_city' => 'Salem',
            'vehicle_types' => 'HCV / Trailer',
            'status' => 'active',
        ]);

        $vehicle = Vehicle::create([
            'fleet_id' => $fleet->id,
            'registration_no' => 'TN 30 AA 1111',
            'category' => 'HCV 6x2',
            'vehicle_type' => 'HCV',
            'axle_layout' => '6x2',
            'odometer_km' => 95000,
            'tyre_slots_count' => 10,
            'status' => 'running',
            'inspection_status' => 'done',
        ]);

        // 1 critical RTD (-18) + 1 low PSI (-10) = -28
        Tyre::create([
            'serial_no' => 'ATS-TEST-01',
            'brand' => 'Apollo',
            'fleet_id' => $fleet->id,
            'vehicle_id' => $vehicle->id,
            'slot_position' => 'P1',
            'lifecycle_stage' => 'running',
            'current_rtd_mm' => 2.5,
            'initial_rtd_mm' => 16.0,
            'current_psi' => 70,
        ]);

        // 1 watchlist RTD (-7)
        Tyre::create([
            'serial_no' => 'ATS-TEST-02',
            'brand' => 'MRF',
            'fleet_id' => $fleet->id,
            'vehicle_id' => $vehicle->id,
            'slot_position' => 'P2',
            'lifecycle_stage' => 'running',
            'current_rtd_mm' => 5.0,
            'initial_rtd_mm' => 16.0,
            'current_psi' => 90,
        ]);

        // 1 overdue maintenance (-12) -> total deduction 47 => score 53 (warning)
        MaintenanceSchedule::create([
            'fleet_id' => $fleet->id,
            'vehicle_id' => $vehicle->id,
            'task_type' => 'alignment',
            'title' => 'Front axle alignment',
            'due_date' => Carbon::yesterday(),
            'priority' => 'high',
            'status' => 'overdue',
        ]);

        $service = app(VehicleHealthService::class);
        $updated = $service->syncVehicle($vehicle);

        $this->assertSame(53, $updated->health_score);
        $this->assertSame('warning', $updated->health_status);
        $this->assertSame(10, $updated->tyre_slots_count);
    }
}
