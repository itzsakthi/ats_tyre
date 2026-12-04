<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Fleet;
use App\Models\MaintenanceHistory;
use App\Models\MaintenanceSchedule;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MaintenanceModuleTest extends TestCase
{
    use RefreshDatabase;

    private Role $adminRole;

    private Role $fleetManagerRole;

    private User $admin;

    private Fleet $fleetA;

    private Fleet $fleetB;

    private Vehicle $vehicleA;

    private Vehicle $vehicleB;

    protected function setUp(): void
    {
        parent::setUp();

        $allCrud = ['create' => true, 'read' => true, 'update' => true, 'delete' => true];

        $this->adminRole = Role::create([
            'name' => 'Admin',
            'slug' => 'admin',
            'permissions' => [
                'dashboard' => $allCrud,
                'alerts' => $allCrud,
                'maintenance' => $allCrud,
            ],
        ]);

        $this->fleetManagerRole = Role::create([
            'name' => 'Fleet Manager',
            'slug' => 'fleet-manager',
            'permissions' => [
                'dashboard' => $allCrud,
                'alerts' => $allCrud,
                'maintenance' => $allCrud,
            ],
        ]);

        $this->fleetA = Fleet::create([
            'name' => 'Fleet Alpha',
            'code' => 'FLA',
            'branch_city' => 'Madurai',
            'vehicle_types' => 'HCV',
            'status' => 'active',
        ]);

        $this->fleetB = Fleet::create([
            'name' => 'Fleet Beta',
            'code' => 'FLB',
            'branch_city' => 'Chennai',
            'vehicle_types' => 'MCV',
            'status' => 'active',
        ]);

        $this->admin = User::create([
            'name' => 'Musfiq',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role_id' => $this->adminRole->id,
            'status' => 'active',
        ]);

        $this->vehicleA = Vehicle::create([
            'fleet_id' => $this->fleetA->id,
            'registration_no' => 'TN 38 AC 2341',
            'category' => 'HCV 6x2',
            'make_model' => 'Ashok Leyland 3520',
            'odometer_km' => 135000,
            'tyre_slots_count' => 10,
            'health_status' => 'healthy',
        ]);

        $this->vehicleB = Vehicle::create([
            'fleet_id' => $this->fleetB->id,
            'registration_no' => 'TN 22 AK 7701',
            'category' => 'MCV 4x2',
            'make_model' => 'Eicher Pro 3015',
            'odometer_km' => 98500,
            'tyre_slots_count' => 6,
            'health_status' => 'healthy',
        ]);

        SystemSetting::updateOrCreate(
            ['key' => 'due_soon_km_buffer'],
            [
                'value' => '2000',
                'group' => 'thresholds',
                'label' => 'Maintenance Due Soon Buffer (KM)',
            ]
        );
    }

    public function test_admin_can_create_update_and_delete_maintenance_schedule_with_km_due_calculation(): void
    {
        $this->actingAs($this->admin);

        // 1. Create an overdue task (122,000 + 10,000 = 132,000 <= vehicle odometer 135,000)
        $response = $this->postJson(route('maintenance.store'), [
            'vehicle_id' => $this->vehicleA->id,
            'task_type' => 'alignment',
            'last_done_km' => 122000,
            'last_done_date' => '2026-03-15',
            'interval_km' => 10000,
            'notes' => 'Front axle alignment',
            'scheduled_at' => '2026-04-01T14:30',
        ]);

        $response->assertOk()->assertJson(['ok' => true]);

        $schedule = MaintenanceSchedule::firstOrFail();
        $this->assertSame(132000, $schedule->due_km);
        $this->assertSame('overdue', $schedule->status);

        // Overdue alert should have been automatically generated
        $this->assertDatabaseHas('alerts', [
            'vehicle_id' => $this->vehicleA->id,
            'category' => 'alignment',
            'is_resolved' => false,
        ]);

        // 2. Update to Due Soon (126,000 + 10,000 = 136,000; 136,000 - 135,000 = 1,000 <= buffer 2,000)
        $updateResponse = $this->putJson(route('maintenance.update', $schedule), [
            'vehicle_id' => $this->vehicleA->id,
            'task_type' => 'alignment',
            'last_done_km' => 126000,
            'last_done_date' => '2026-03-20',
            'interval_km' => 10000,
            'notes' => 'Updated interval check',
            'scheduled_at' => '2026-04-10T10:00',
        ]);

        $updateResponse->assertOk()->assertJson(['ok' => true]);
        $schedule->refresh();
        $this->assertSame(136000, $schedule->due_km);
        $this->assertSame('due_soon', $schedule->status);

        // 3. Delete schedule
        $deleteResponse = $this->deleteJson(route('maintenance.destroy', $schedule));
        $deleteResponse->assertOk()->assertJson(['ok' => true]);
        $this->assertDatabaseMissing('maintenance_schedules', ['id' => $schedule->id]);
    }

    public function test_completing_task_logs_history_rolls_forward_km_logs_cost_and_resolves_alert(): void
    {
        $this->actingAs($this->admin);

        // Create overdue task -> generates overdue alert
        $this->postJson(route('maintenance.store'), [
            'vehicle_id' => $this->vehicleA->id,
            'task_type' => 'powdering',
            'last_done_km' => 120000,
            'last_done_date' => '2026-02-01',
            'interval_km' => 10000,
            'notes' => 'Rim powdering due',
        ])->assertOk();

        $schedule = MaintenanceSchedule::firstOrFail();
        $this->assertSame('overdue', $schedule->status);
        $this->assertSame(1, Alert::where('vehicle_id', $this->vehicleA->id)->where('is_resolved', false)->count());

        // Complete task at 135,200 KM with cost 3,500
        $completeResponse = $this->postJson(route('maintenance.complete', $schedule), [
            'odometer_km' => 135200,
            'performed_at' => '2026-03-25',
            'technician_name' => 'Rajan M',
            'cost' => 3500,
            'notes' => 'Completed rim powdering and balancing',
        ]);

        $completeResponse->assertOk()->assertJson(['ok' => true]);

        // History inserted
        $this->assertDatabaseHas('maintenance_histories', [
            'maintenance_schedule_id' => $schedule->id,
            'vehicle_id' => $this->vehicleA->id,
            'task_type' => 'powdering',
            'odometer_km' => 135200,
            'next_due_km' => 145200,
            'technician_name' => 'Rajan M',
            'notes' => 'Completed rim powdering and balancing',
        ]);

        // Schedule rolled forward & status became on_track (145,200 - 135,200 = 10,000 > 2,000)
        $schedule->refresh();
        $this->assertSame(135200, $schedule->last_done_km);
        $this->assertSame('2026-03-25', $schedule->last_done_date->format('Y-m-d'));
        $this->assertSame(145200, $schedule->due_km);
        $this->assertSame('on_track', $schedule->status);

        // Cost logged in tyre_cost_logs
        $this->assertDatabaseHas('tyre_cost_logs', [
            'vehicle_id' => $this->vehicleA->id,
            'cost_type' => 'retread',
            'amount' => 3500.00,
            'km_covered' => 15200,
        ]);

        // Overdue alert resolved
        $this->assertSame(0, Alert::where('vehicle_id', $this->vehicleA->id)->where('is_resolved', false)->count());
        $this->assertSame(1, Alert::where('vehicle_id', $this->vehicleA->id)->where('is_resolved', true)->count());
    }

    public function test_maintenance_and_history_pages_render_and_filter_with_fleet_scoping(): void
    {
        $managerA = User::create([
            'name' => 'Manager A',
            'email' => 'managera@example.com',
            'password' => Hash::make('password'),
            'role_id' => $this->fleetManagerRole->id,
            'fleet_id' => $this->fleetA->id,
            'status' => 'active',
        ]);

        MaintenanceSchedule::create([
            'fleet_id' => $this->fleetA->id,
            'vehicle_id' => $this->vehicleA->id,
            'task_type' => 'alignment',
            'last_done_km' => 122000,
            'last_done_date' => '2026-03-15',
            'interval_km' => 10000,
            'due_km' => 132000,
            'status' => 'overdue',
        ]);

        MaintenanceSchedule::create([
            'fleet_id' => $this->fleetB->id,
            'vehicle_id' => $this->vehicleB->id,
            'task_type' => 'rotation',
            'last_done_km' => 95000,
            'last_done_date' => '2026-03-15',
            'interval_km' => 15000,
            'due_km' => 110000,
            'status' => 'on_track',
        ]);

        MaintenanceHistory::create([
            'fleet_id' => $this->fleetA->id,
            'vehicle_id' => $this->vehicleA->id,
            'performed_by' => $managerA->id,
            'technician_name' => 'Rajan M',
            'task_type' => 'alignment',
            'summary' => 'All axles aligned',
            'notes' => 'All axles aligned',
            'odometer_km' => 122000,
            'next_due_km' => 132000,
            'performed_at' => '2026-03-15',
        ]);

        MaintenanceHistory::create([
            'fleet_id' => $this->fleetB->id,
            'vehicle_id' => $this->vehicleB->id,
            'technician_name' => 'Kumar A',
            'task_type' => 'rotation',
            'summary' => 'Cross rotation done',
            'notes' => 'Cross rotation done',
            'odometer_km' => 95000,
            'next_due_km' => 110000,
            'performed_at' => '2026-03-15',
        ]);

        // Fleet Manager A only sees Fleet A vehicles on /maintenance and /maintenance/history
        $this->actingAs($managerA);

        $this->get(route('maintenance.index'))
            ->assertOk()
            ->assertSee('TN 38 AC 2341')
            ->assertDontSee('TN 22 AK 7701');

        $this->get(route('maintenance.history'))
            ->assertOk()
            ->assertSee('TN 38 AC 2341')
            ->assertSee('Rajan M')
            ->assertSee('All axles aligned')
            ->assertDontSee('TN 22 AK 7701');

        // Admin sees both and can filter by task_type
        $this->actingAs($this->admin);

        $this->getJson(route('maintenance.history', ['task_type' => 'rotation']))
            ->assertOk()
            ->assertJsonPath('filteredCount', 1);
    }
}
