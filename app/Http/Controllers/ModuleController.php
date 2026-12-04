<?php

namespace App\Http\Controllers;

use App\Models\Fleet;
use App\Models\Inspection;
use App\Models\MaintenanceHistory;
use App\Models\MaintenanceSchedule;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\Tyre;
use App\Models\TyreCostLog;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\DataScopeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function __construct(private readonly DataScopeService $scope) {}

    public function fleets(Request $request): View
    {
        $fleets = $this->scope->scopeFleets(Fleet::query(), $request->user())
            ->withCount(['vehicles', 'tyres'])
            ->orderBy('name')
            ->paginate(10);

        return view('modules.fleets', compact('fleets'));
    }

    public function vehicles(Request $request): View
    {
        $query = $this->scope->scopeByFleet(Vehicle::query(), $request->user())->with('fleet');
        if ($search = $request->query('search')) {
            $query->where('registration_no', 'like', "%{$search}%");
        }
        $vehicles = $query->orderBy('registration_no')->paginate(10);

        return view('modules.vehicles', compact('vehicles'));
    }

    public function inspections(Request $request): View
    {
        $inspections = $this->scope->scopeByFleet(Inspection::query(), $request->user())
            ->with(['vehicle', 'fleet', 'inspector'])
            ->latest('inspection_date')
            ->paginate(10);

        $vehicles = $this->scope->scopeByFleet(Vehicle::query(), $request->user())->orderBy('registration_no')->get();

        return view('modules.inspections', compact('inspections', 'vehicles'));
    }

    public function storeInspection(Request $request): JsonResponse
    {
        $data = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'driver_name' => ['required', 'string', 'max:120'],
            'odometer_km' => ['required', 'integer', 'min:0'],
            'inspection_date' => ['required', 'date'],
            'avg_rtd_mm' => ['required', 'numeric', 'min:0', 'max:25'],
            'critical_count' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $vehicle = Vehicle::findOrFail($data['vehicle_id']);
        $accessible = $this->scope->accessibleFleetIds($request->user());
        if ($accessible !== null && ! in_array($vehicle->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'You cannot log inspections outside your assigned fleet.'], 403);
        }

        $inspection = Inspection::create([
            'vehicle_id' => $vehicle->id,
            'fleet_id' => $vehicle->fleet_id,
            'inspector_id' => $request->user()->id,
            'driver_name' => $data['driver_name'],
            'odometer_km' => $data['odometer_km'],
            'inspection_date' => $data['inspection_date'],
            'total_tyres' => $vehicle->tyre_slots_count,
            'critical_count' => $data['critical_count'],
            'avg_rtd_mm' => $data['avg_rtd_mm'],
            'status' => 'done',
            'notes' => $data['notes'] ?? null,
        ]);

        $vehicle->update([
            'odometer_km' => $data['odometer_km'],
            'driver_name' => $data['driver_name'],
            'last_inspection_at' => now(),
            'health_status' => $data['critical_count'] > 0 ? 'critical' : 'healthy',
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Inspection logged for {$vehicle->registration_no}.",
            'inspection_id' => $inspection->id,
        ]);
    }

    public function tyres(Request $request): View
    {
        $query = $this->scope->scopeByFleet(Tyre::query(), $request->user())->with(['fleet', 'vehicle']);
        if ($search = $request->query('search')) {
            $query->where('serial_no', 'like', "%{$search}%")->orWhere('brand', 'like', "%{$search}%");
        }
        $tyres = $query->latest()->paginate(12);

        return view('modules.tyres', compact('tyres'));
    }

    public function maintenance(Request $request): View
    {
        $schedules = $this->scope->scopeByFleet(MaintenanceSchedule::query(), $request->user())
            ->with(['vehicle', 'tyre', 'assignee'])
            ->orderBy('due_date')
            ->paginate(10);

        $histories = $this->scope->scopeByFleet(MaintenanceHistory::query(), $request->user())
            ->with(['vehicle', 'performer'])
            ->latest('performed_at')
            ->take(10)
            ->get();

        return view('modules.maintenance', compact('schedules', 'histories'));
    }

    public function reports(Request $request): View
    {
        $costLogs = $this->scope->scopeByFleet(TyreCostLog::query(), $request->user())
            ->with(['fleet', 'vehicle'])
            ->latest('logged_at')
            ->paginate(10);

        return view('modules.reports', compact('costLogs'));
    }

    public function users(): View
    {
        $users = User::with(['role', 'fleet'])->orderBy('name')->paginate(10);

        return view('modules.users', compact('users'));
    }

    public function roles(): View
    {
        $roles = Role::withCount('users')->orderBy('id')->get();

        return view('modules.roles', compact('roles'));
    }

    public function settings(): View
    {
        $thresholdSettings = SystemSetting::query()
            ->where('group', 'thresholds')
            ->orderBy('id')
            ->get();

        $generalSettings = SystemSetting::query()
            ->where('group', 'general')
            ->orderBy('id')
            ->get();

        return view('modules.settings', compact('thresholdSettings', 'generalSettings'));
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.critical_rtd_mm' => ['sometimes', 'required', 'numeric', 'min:0.5', 'max:15'],
            'settings.watchlist_rtd_max_mm' => ['sometimes', 'required', 'numeric', 'min:1', 'max:20'],
            'settings.min_psi' => ['sometimes', 'required', 'integer', 'min:20', 'max:200'],
            'settings.max_psi' => ['sometimes', 'required', 'integer', 'min:20', 'max:220'],
            'settings.recommended_psi' => ['sometimes', 'required', 'integer', 'min:20', 'max:200'],
            'settings.due_soon_km_buffer' => ['sometimes', 'required', 'integer', 'min:100', 'max:50000'],
            'settings.company_name' => ['sometimes', 'required', 'string', 'max:255'],
            'settings.company_tagline' => ['sometimes', 'required', 'string', 'max:255'],
            'settings.company_phone' => ['sometimes', 'required', 'string', 'max:50'],
            'settings.company_email' => ['sometimes', 'required', 'email', 'max:150'],
            'settings.company_address' => ['sometimes', 'required', 'string', 'max:255'],
        ]);

        foreach ($validated['settings'] as $key => $value) {
            SystemSetting::where('key', $key)->update(['value' => (string) $value]);
        }

        return response()->json([
            'ok' => true,
            'message' => 'System threshold and company profile settings updated.',
        ]);
    }
}
