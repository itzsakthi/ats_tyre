<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Fleet;
use App\Models\Tmc;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\DataScopeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AlertController extends Controller
{
    private const MAINTENANCE_CATEGORIES = [
        'alignment',
        'rotation',
        'powdering',
        'retread',
        'tyre_replacement',
        'replacement',
    ];

    public function __construct(private readonly DataScopeService $scope) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $activeTab = $request->input('tab') === 'periodical_maintenance'
            ? 'periodical_maintenance'
            : 'problem_rectification';

        $filteredBase = $this->scope->scopeByFleet(Alert::query(), $user)
            ->where('is_resolved', false);

        $this->applyFilters($filteredBase, $request, $user);

        $problemCount = $this->applyTabScope(clone $filteredBase, 'problem_rectification')->count();
        $maintenanceCount = $this->applyTabScope(clone $filteredBase, 'periodical_maintenance')->count();
        $activeCount = $problemCount + $maintenanceCount;

        $query = (clone $filteredBase)
            ->with(['fleet.tmc', 'vehicle', 'tyre', 'resolver']);

        $this->applyTabScope($query, $activeTab);

        $alerts = $query->latest()->paginate(10)->withQueryString();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'activeTab' => $activeTab,
                'activeCount' => $activeCount,
                'problemCount' => $problemCount,
                'maintenanceCount' => $maintenanceCount,
                'filteredCount' => $alerts->total(),
                'html' => view('modules.partials.alerts-table-body', compact('alerts'))->render(),
                'pagination' => $alerts->hasPages() ? $alerts->onEachSide(1)->links()->toHtml() : '',
            ]);
        }

        $scopedVehicles = $this->scope->scopeByFleet(Vehicle::query(), $user);

        $tmcs = $user->isAdmin()
            ? Tmc::query()->orderBy('name')->get(['id', 'name'])
            : collect();

        $fleets = $user->isAdmin()
            ? Fleet::query()->orderBy('name')->get(['id', 'name', 'tmc_id'])
            : collect();

        $locations = (clone $scopedVehicles)
            ->get(['inspection_location', 'branch'])
            ->flatMap(fn (Vehicle $v) => [$v->inspection_location, $v->branch])
            ->filter(fn ($v) => is_string($v) && trim($v) !== '')
            ->unique()
            ->sort()
            ->values();

        $vehicleTypes = (clone $scopedVehicles)
            ->whereNotNull('vehicle_type')
            ->distinct()
            ->orderBy('vehicle_type')
            ->pluck('vehicle_type')
            ->filter()
            ->values();

        $routes = (clone $scopedVehicles)
            ->whereNotNull('route')
            ->distinct()
            ->orderBy('route')
            ->pluck('route')
            ->filter()
            ->values();

        $axleLayouts = (clone $scopedVehicles)
            ->whereNotNull('axle_layout')
            ->distinct()
            ->orderBy('axle_layout')
            ->pluck('axle_layout')
            ->filter()
            ->values();

        return view('modules.alerts', compact(
            'alerts',
            'activeTab',
            'activeCount',
            'problemCount',
            'maintenanceCount',
            'tmcs',
            'fleets',
            'locations',
            'vehicleTypes',
            'routes',
            'axleLayouts'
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
            'rectification_status' => 'Rectified',
            'severity' => 'resolved',
            'resolved_by' => $user->id,
            'resolved_at' => now(),
        ]);

        $activeBase = $this->scope->scopeByFleet(Alert::query(), $user)
            ->where('is_resolved', false);

        $problemCount = $this->applyTabScope(clone $activeBase, 'problem_rectification')->count();
        $maintenanceCount = $this->applyTabScope(clone $activeBase, 'periodical_maintenance')->count();
        $remainingActive = $problemCount + $maintenanceCount;

        return response()->json([
            'ok' => true,
            'message' => 'Alert marked as rectified.',
            'remainingActive' => $remainingActive,
            'problemCount' => $problemCount,
            'maintenanceCount' => $maintenanceCount,
            'alertId' => $alert->id,
        ]);
    }

    private function applyFilters(Builder $query, Request $request, User $user): void
    {
        if ($user->isAdmin() && $request->filled('tmc_id')) {
            $tmcId = (int) $request->input('tmc_id');
            $query->whereHas('fleet', fn (Builder $fq) => $fq->where('tmc_id', $tmcId));
        }

        if ($user->isAdmin() && $request->filled('fleet_id')) {
            $query->where('fleet_id', (int) $request->input('fleet_id'));
        }

        if ($request->filled('location')) {
            $location = trim((string) $request->input('location'));
            $query->where(function (Builder $q) use ($location) {
                $q->whereHas('vehicle', fn (Builder $vq) => $vq
                    ->where('inspection_location', $location)
                    ->orWhere('branch', $location))
                    ->orWhereHas('fleet', fn (Builder $fq) => $fq->where('branch_city', $location));
            });
        }

        if ($request->filled('vehicle_type')) {
            $type = (string) $request->input('vehicle_type');
            $query->whereHas('vehicle', fn (Builder $vq) => $vq->where('vehicle_type', $type));
        }

        if ($request->filled('route')) {
            $route = (string) $request->input('route');
            $query->whereHas('vehicle', fn (Builder $vq) => $vq->where('route', $route));
        }

        if ($request->filled('axle_layout')) {
            $layout = (string) $request->input('axle_layout');
            $query->whereHas('vehicle', fn (Builder $vq) => $vq->where('axle_layout', $layout));
        }

        if ($request->filled('severity')) {
            $severityMap = [
                'high' => 'critical',
                'medium' => 'warning',
                'low' => 'info',
            ];
            $mapped = $severityMap[strtolower((string) $request->input('severity'))] ?? $request->input('severity');
            $query->where('severity', $mapped);
        }
    }

    private function applyTabScope(Builder $query, string $tab): Builder
    {
        if ($tab === 'periodical_maintenance') {
            return $query->where(function (Builder $q) {
                $q->where('alert_category', 'periodical_maintenance')
                    ->orWhereIn('category', self::MAINTENANCE_CATEGORIES);
            });
        }

        return $query->where('alert_category', '!=', 'periodical_maintenance')
            ->whereNotIn('category', self::MAINTENANCE_CATEGORIES);
    }
}
