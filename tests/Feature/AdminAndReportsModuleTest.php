<?php

namespace Tests\Feature;

use App\Models\Fleet;
use App\Models\Inspection;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAndReportsModuleTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();

        return User::query()->where('role_id', $adminRole->id)->firstOrFail();
    }

    public function test_reports_all_six_tabs_and_exports_work(): void
    {
        $admin = $this->adminUser();
        $fleet = Fleet::query()->firstOrFail();
        $date = now()->toDateString();

        $tabs = ['daily', 'weekly', 'monthly', 'brand', 'retread', 'cost'];
        foreach ($tabs as $tab) {
            $response = $this->actingAs($admin)->get(route('reports.index', [
                'tab' => $tab,
                'date' => $date,
                'fleet_id' => $fleet->id,
            ]));
            $response->assertOk();

            $pdfResponse = $this->actingAs($admin)->get(route('reports.export.pdf', [
                'tab' => $tab,
                'date' => $date,
                'fleet_id' => $fleet->id,
            ]));
            $pdfResponse->assertOk();

            $csvResponse = $this->actingAs($admin)->get(route('reports.export.csv', [
                'tab' => $tab,
                'date' => $date,
                'fleet_id' => $fleet->id,
            ]));
            $csvResponse->assertOk();
            $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('Content-Type'));
        }
    }

    public function test_admin_can_crud_users_with_optional_password_on_edit(): void
    {
        $admin = $this->adminUser();
        $role = Role::query()->where('slug', 'inspector')->firstOrFail();
        $fleet = Fleet::query()->firstOrFail();

        $this->actingAs($admin)->get(route('users.index'))->assertOk();

        $createRes = $this->actingAs($admin)->postJson(route('users.store'), [
            'name' => 'Test Inspector QA',
            'email' => 'qa.inspector@ats.in',
            'role_id' => $role->id,
            'phone' => '+91 90000 11111',
            'fleet_id' => $fleet->id,
            'branch' => 'Madurai',
            'status' => 'active',
            'password' => 'secret123',
        ]);
        $createRes->assertOk()->assertJson(['ok' => true]);

        $created = User::query()->where('email', 'qa.inspector@ats.in')->firstOrFail();
        $this->assertSame('+91 90000 11111', $created->phone);

        // Update without password
        $updateRes = $this->actingAs($admin)->putJson(route('users.update', $created), [
            'name' => 'Test Inspector Updated',
            'email' => 'qa.inspector@ats.in',
            'role_id' => $role->id,
            'phone' => '+91 90000 22222',
            'fleet_id' => $fleet->id,
            'branch' => 'Chennai',
            'status' => 'inactive',
            'password' => '',
        ]);
        $updateRes->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('Test Inspector Updated', $created->fresh()->name);
        $this->assertSame('inactive', $created->fresh()->status);

        // Cannot delete self
        $this->actingAs($admin)->deleteJson(route('users.destroy', $admin))->assertStatus(422);

        // Delete created user
        $this->actingAs($admin)->deleteJson(route('users.destroy', $created))
            ->assertOk()
            ->assertJson(['ok' => true]);
    }

    public function test_roles_matrix_crud_and_live_middleware_enforcement(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)->get(route('roles.index'))->assertOk();

        $createRes = $this->actingAs($admin)->postJson(route('roles.store'), [
            'name' => 'QA Auditor',
            'created_by' => 'Admin',
            'status' => 'active',
            'permissions' => [
                'dashboard' => ['read' => '1'],
                'reports' => ['read' => '1'],
                'inspections' => ['read' => '1', 'approve' => '1'],
            ],
        ]);
        $createRes->assertOk()->assertJson(['ok' => true]);

        $role = Role::query()->where('name', 'QA Auditor')->firstOrFail();
        $auditor = User::create([
            'name' => 'Auditor User',
            'email' => 'auditor.qa@ats.in',
            'password' => Hash::make('password'),
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        // Allowed on reports, denied on users
        $this->actingAs($auditor)->get(route('reports.index'))->assertOk();
        $this->actingAs($auditor)->get(route('users.index'))->assertForbidden();

        // Revoke reports permission live
        $this->actingAs($admin)->putJson(route('roles.update', $role), [
            'name' => 'QA Auditor',
            'created_by' => 'Admin',
            'status' => 'active',
            'permissions' => [
                'dashboard' => ['read' => '1'],
            ],
        ])->assertOk();

        $this->actingAs($auditor->fresh())->get(route('reports.index'))->assertForbidden();

        $auditor->delete();
        $this->actingAs($admin)->deleteJson(route('roles.destroy', $role))->assertOk();
    }

    public function test_system_settings_update_and_reflect_on_inspection_report(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)->get(route('settings.index'))->assertOk();

        $this->actingAs($admin)->postJson(route('settings.update'), [
            'settings' => [
                'critical_rtd_mm' => '3.5',
                'watchlist_rtd_max_mm' => '6.5',
                'min_psi' => '82',
                'max_psi' => '105',
                'recommended_psi' => '96',
                'due_soon_km_buffer' => '2500',
                'company_name' => 'ATS Global Fleet Care',
            ],
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertSame('3.5', SystemSetting::getValue('critical_rtd_mm'));
        $this->assertSame('96', SystemSetting::getValue('recommended_psi'));
        $this->assertSame('ATS Global Fleet Care', SystemSetting::getValue('company_name'));

        $inspection = Inspection::query()->first();
        if ($inspection) {
            $this->actingAs($admin)
                ->get(route('inspections.report', $inspection))
                ->assertOk()
                ->assertSee('ATS Global Fleet Care');
        }
    }
}
