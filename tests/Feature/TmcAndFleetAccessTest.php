<?php

namespace Tests\Feature;

use App\Models\Fleet;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\Tmc;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\DataScopeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TmcAndFleetAccessTest extends TestCase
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
                'tmcs' => $allCrud,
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
            'email' => 'admin@eats.in',
            'password' => Hash::make('password'),
            'role_id' => $this->adminRole->id,
            'status' => 'active',
        ]);

        SystemSetting::create(['key' => 'critical_rtd_mm', 'value' => '3.0', 'group' => 'thresholds', 'label' => 'Critical RTD']);
        SystemSetting::create(['key' => 'watchlist_rtd_max_mm', 'value' => '6.0', 'group' => 'thresholds', 'label' => 'Watchlist RTD']);
        SystemSetting::create(['key' => 'min_psi', 'value' => '80', 'group' => 'thresholds', 'label' => 'Min PSI']);
        SystemSetting::create(['key' => 'max_psi', 'value' => '100', 'group' => 'thresholds', 'label' => 'Max PSI']);
    }

    public function test_admin_can_crud_tmcs_and_map_fleet_to_tmc(): void
    {
        $this->actingAs($this->admin)
            ->get(route('tmcs.index'))
            ->assertOk()
            ->assertSee('TMC Management')
            ->assertSee('Add TMC');

        $createRes = $this->actingAs($this->admin)->postJson(route('tmcs.store'), [
            'name' => 'EATS Trichy TMC',
            'code' => 'TMC-TRY',
            'location' => 'Trichy',
            'contact_person' => 'Bala V',
            'phone' => '+91 98421 99880',
            'status' => 'active',
        ]);

        $createRes->assertCreated()->assertJson(['ok' => true]);
        $tmc = Tmc::where('code', 'TMC-TRY')->firstOrFail();

        $this->actingAs($this->admin)->putJson(route('tmcs.update', $tmc), [
            'name' => 'EATS Tiruchirappalli TMC',
            'code' => 'TMC-TRY',
            'location' => 'Tiruchirappalli',
            'contact_person' => 'Bala V',
            'phone' => '+91 98421 99881',
            'status' => 'active',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('tmcs', [
            'id' => $tmc->id,
            'name' => 'EATS Tiruchirappalli TMC',
            'location' => 'Tiruchirappalli',
        ]);

        // Fleet creation requires tmc_id
        $this->actingAs($this->admin)->postJson(route('fleets.store'), [
            'name' => 'Missing TMC Fleet',
            'branch_city' => 'Trichy',
            'contact_person' => 'Raja',
            'contact_phone' => '9876543210',
            'status' => 'active',
        ])->assertStatus(422)->assertJsonValidationErrors(['tmc_id']);

        $this->actingAs($this->admin)->deleteJson(route('tmcs.destroy', $tmc))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseMissing('tmcs', ['id' => $tmc->id]);
    }

    public function test_non_admin_cannot_access_fleets_or_tmcs_and_sidebar_hides_links(): void
    {
        $tmc = Tmc::create([
            'name' => 'EATS Madurai TMC',
            'code' => 'TMC-MDU',
            'location' => 'Madurai',
            'status' => 'active',
        ]);

        $fleet = Fleet::create([
            'tmc_id' => $tmc->id,
            'name' => 'Sri Murugan Logistics',
            'code' => 'SML',
            'branch_city' => 'Madurai',
            'vehicle_types' => 'HCV / Trailer',
            'status' => 'active',
        ]);

        $manager = User::create([
            'name' => 'Mani T',
            'email' => 'mani@eats.in',
            'password' => Hash::make('password'),
            'role_id' => $this->fleetManagerRole->id,
            'fleet_id' => $fleet->id,
            'tmc_id' => $tmc->id,
            'branch' => 'Madurai',
            'status' => 'active',
        ]);

        $this->actingAs($manager)->get(route('fleets.index'))->assertForbidden();
        $this->actingAs($manager)->postJson(route('fleets.store'), [])->assertForbidden();
        $this->actingAs($manager)->putJson(route('fleets.update', $fleet), [])->assertForbidden();
        $this->actingAs($manager)->deleteJson(route('fleets.destroy', $fleet))->assertForbidden();

        $this->actingAs($manager)->get(route('tmcs.index'))->assertForbidden();
        $this->actingAs($manager)->postJson(route('tmcs.store'), [])->assertForbidden();

        $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('fleets.index'))
            ->assertDontSee(route('tmcs.index'));
    }

    public function test_tmc_user_is_scoped_to_mapped_tmc_fleets(): void
    {
        $tmcA = Tmc::create(['name' => 'TMC A', 'code' => 'TMC-A', 'location' => 'Chennai', 'status' => 'active']);
        $tmcB = Tmc::create(['name' => 'TMC B', 'code' => 'TMC-B', 'location' => 'Madurai', 'status' => 'active']);

        $fleetA = Fleet::create(['tmc_id' => $tmcA->id, 'name' => 'Fleet A', 'code' => 'FA', 'branch_city' => 'Chennai', 'vehicle_types' => 'HCV', 'status' => 'active']);
        $fleetB = Fleet::create(['tmc_id' => $tmcB->id, 'name' => 'Fleet B', 'code' => 'FB', 'branch_city' => 'Madurai', 'vehicle_types' => 'HCV', 'status' => 'active']);

        Vehicle::create(['fleet_id' => $fleetA->id, 'registration_no' => 'TN 01 AA 1111', 'category' => 'HCV 6x2', 'odometer_km' => 10000]);
        Vehicle::create(['fleet_id' => $fleetB->id, 'registration_no' => 'TN 58 BB 2222', 'category' => 'HCV 6x2', 'odometer_km' => 20000]);

        $tmcUser = User::create([
            'name' => 'TMC User A',
            'email' => 'tmc.a@eats.in',
            'password' => Hash::make('password'),
            'role_id' => $this->fleetManagerRole->id,
            'fleet_id' => null,
            'tmc_id' => $tmcA->id,
            'status' => 'active',
        ]);

        $scope = app(DataScopeService::class);
        $this->assertSame([$fleetA->id], $scope->accessibleFleetIds($tmcUser));
        $this->assertNull($scope->accessibleFleetIds($this->admin));

        $this->actingAs($tmcUser)
            ->get(route('vehicles.index'))
            ->assertOk()
            ->assertSee('TN 01 AA 1111')
            ->assertDontSee('TN 58 BB 2222');
    }
}
