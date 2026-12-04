<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Fleet;
use App\Models\Vehicle;
use App\Services\DataScopeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AlertController extends Controller
{
    public function __construct(private readonly DataScopeService $scope) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();

        $baseActiveQuery = $this->scope->scopeByFleet(Alert::query(), $user)
            ->where('is_resolved', false);

        $activeCount = (clone $baseActiveQuery)->count();

        $query = $this->scope->scopeByFleet(Alert::query(), $user)
            ->with(['fleet', 'vehicle', 'tyre', 'resolver']);

        // Default to active alerts unless user explicitly asks for all/resolved
        if ($request->input('status') !== 'all') {
            $query->where('is_resolved', false);
        }

        if ($request->filled('fleet_id')) {
            $query->where('fleet_id', (int) $request->input('fleet_id'));
        }

        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', (int) $request->input('vehicle_id'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        if ($request->filled('severity')) {
            $severityMap = [
                'high' => 'critical',
                'medium' => 'warning',
                'low' => 'info',
            ];
            $mapped = $severityMap[strtolower($request->input('severity'))] ?? $request->input('severity');
            $query->where('severity', $mapped);
        }

        $alerts = $query->latest()->paginate(10)->withQueryString();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'activeCount' => $activeCount,
                'filteredCount' => $alerts->total(),
                'html' => view('modules.partials.alerts-table-body', compact('alerts'))->render(),
                'pagination' => $alerts->hasPages() ? $alerts->onEachSide(1)->links()->toHtml() : '',
            ]);
        }

        $fleets = $this->scope->scopeFleets(Fleet::query(), $user)->orderBy('name')->get(['id', 'name']);
        $vehicles = $this->scope->scopeByFleet(Vehicle::query(), $user)->orderBy('registration_no')->get(['id', 'registration_no', 'fleet_id']);

        $alertTypes = [
            'rtd_critical' => 'RTD Critical',
            'pressure' => 'Pressure Violation',
            'sidewall' => 'Sidewall Damage',
            'alignment' => 'Alignment Due',
            'rotation' => 'Rotation Due',
        ];

        return view('modules.alerts', compact(
            'alerts',
            'activeCount',
            'fleets',
            'vehicles',
            'alertTypes'
        ));
    }

    public function resolve(Request $request, Alert $alert): JsonResponse
    {
        $user = $request->user();
        $accessible = $this->scope->accessibleFleetIds($user);
        if ($accessible !== null && ! in_array($alert->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for this fleet.'], 403);
        }

        $alert->update([
            'is_resolved' => true,
            'severity' => 'resolved',
            'resolved_by' => $user->id,
            'resolved_at' => now(),
        ]);

        $remainingActive = $this->scope->scopeByFleet(Alert::query(), $user)
            ->where('is_resolved', false)
            ->count();

        return response()->json([
            'ok' => true,
            'message' => 'Alert marked as resolved.',
            'remainingActive' => $remainingActive,
            'alertId' => $alert->id,
        ]);
    }
}
