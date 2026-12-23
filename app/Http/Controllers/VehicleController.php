<?php

namespace App\Http\Controllers;

use App\Models\Fleet;
use App\Models\SystemSetting;
use App\Models\Tmc;
use App\Models\Vehicle;
use App\Services\DataScopeService;
use App\Services\VehicleHealthService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VehicleController extends Controller
{
    private const MAINTENANCE_ALERT_CATEGORIES = [
        'alignment',
        'rotation',
        'powdering',
        'retread',
        'tyre_replacement',
        'replacement',
    ];

    public function __construct(
        private readonly DataScopeService $scope,
        private readonly VehicleHealthService $healthService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();

        $baseQuery = $this->scope->scopeByFleet(Vehicle::query(), $user);
        $activeVehiclesCount = (clone $baseQuery)->where('status', 'running')->count();

        $query = (clone $baseQuery)
            ->with([
                'fleet.tmc',
                'tyres:id,vehicle_id,current_rtd_mm,current_psi',
                'inspections' => fn ($q) => $q->latest('inspection_date')->latest('id'),
                'maintenanceSchedules' => fn ($q) => $q->whereIn('task_type', ['alignment', 'rotation'])->latest('id'),
            ])
            ->withCount([
                'tyres',
                'alerts as open_problems_count' => function (Builder $q) {
                    $q->where('is_resolved', false)
                        ->where('alert_category', '!=', 'periodical_maintenance')
                        ->whereNotIn('category', self::MAINTENANCE_ALERT_CATEGORIES);
                },
            ]);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('registration_no', 'like', "%{$search}%")
                    ->orWhere('driver_name', 'like', "%{$search}%")
                    ->orWhere('branch', 'like', "%{$search}%")
                    ->orWhere('inspection_location', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('vehicle_type', 'like', "%{$search}%")
                    ->orWhere('axle_layout', 'like', "%{$search}%")
                    ->orWhereHas('fleet', fn ($fq) => $fq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($user->isAdmin() && $request->filled('tmc_id')) {
            $tmcId = (int) $request->input('tmc_id');
            $query->whereHas('fleet', fn (Builder $fq) => $fq->where('tmc_id', $tmcId));
        }

        if ($user->isAdmin() && $request->filled('fleet_id')) {
            $query->where('fleet_id', (int) $request->input('fleet_id'));
        }

        if ($request->filled('registration_no')) {
            $query->where('registration_no', (string) $request->input('registration_no'));
        }

        if ($request->filled('vehicle_type')) {
            $query->where('vehicle_type', (string) $request->input('vehicle_type'));
        }

        if ($request->filled('axle_layout')) {
            $query->where('axle_layout', (string) $request->input('axle_layout'));
        }

        if ($request->filled('inspection_location')) {
            $loc = (string) $request->input('inspection_location');
            $query->where(function (Builder $q) use ($loc) {
                $q->where('inspection_location', $loc)
                    ->orWhere('branch', $loc);
            });
        }

        if ($request->filled('inspection_month')) {
            $month = (string) $request->input('inspection_month');
            if (preg_match('/^\d{4}-\d{2}$/', $month)) {
                [$year, $mon] = explode('-', $month);
                $query->whereYear('last_inspection_at', (int) $year)
                    ->whereMonth('last_inspection_at', (int) $mon);
            }
        }

        if ($request->filled('inspection_date')) {
            $date = (string) $request->input('inspection_date');
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $query->whereDate('last_inspection_at', $date);
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('inspection_status')) {
            $query->where('inspection_status', $request->input('inspection_status'));
        }

        $vehicles = $query->orderBy('registration_no')->paginate(10)->withQueryString();
        $thresholds = SystemSetting::thresholds();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'activeVehiclesCount' => $activeVehiclesCount,
                'filteredCount' => $vehicles->total(),
                'html' => view('modules.partials.vehicles-table-body', compact('vehicles', 'thresholds'))->render(),
                'pagination' => $vehicles->hasPages() ? $vehicles->onEachSide(1)->links()->toHtml() : '',
            ]);
        }

        $tmcs = $user->isAdmin()
            ? Tmc::query()->orderBy('name')->get(['id', 'name'])
            : collect();

        $fleets = $this->scope->scopeFleets(Fleet::query(), $user)
            ->orderBy('name')
            ->get(['id', 'name', 'branch_city', 'tmc_id']);

        $scopedVehicles = (clone $baseQuery)->get([
            'id',
            'registration_no',
            'vehicle_type',
            'axle_layout',
            'inspection_location',
            'branch',
            'last_inspection_at',
        ]);

        $registrations = $scopedVehicles->pluck('registration_no')->filter()->unique()->sort()->values();
        $vehicleTypes = $scopedVehicles->pluck('vehicle_type')->filter()->unique()->sort()->values();
        $axleLayouts = $scopedVehicles->pluck('axle_layout')->filter()->unique()->sort()->values();
        $inspectionLocations = $scopedVehicles
            ->flatMap(fn (Vehicle $v) => [$v->inspection_location, $v->branch])
            ->filter(fn ($v) => is_string($v) && trim($v) !== '')
            ->unique()
            ->sort()
            ->values();

        $inspectionDates = $scopedVehicles
            ->pluck('last_inspection_at')
            ->filter()
            ->map(fn (Carbon $d) => $d->format('Y-m-d'))
            ->unique()
            ->sortDesc()
            ->values();

        $inspectionMonths = $scopedVehicles
            ->pluck('last_inspection_at')
            ->filter()
            ->map(fn (Carbon $d) => $d->format('Y-m'))
            ->unique()
            ->sortDesc()
            ->values();

        return view('modules.vehicles', compact(
            'vehicles',
            'thresholds',
            'tmcs',
            'fleets',
            'registrations',
            'vehicleTypes',
            'axleLayouts',
            'inspectionLocations',
            'inspectionMonths',
            'inspectionDates',
            'activeVehiclesCount'
        ));
    }

    public function show(Request $request, Vehicle $vehicle): JsonResponse
    {
        $accessible = $this->scope->accessibleFleetIds($request->user());
        if ($accessible !== null && ! in_array($vehicle->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for this vehicle.'], 403);
        }

        $vehicle->load([
            'fleet:id,name,branch_city',
            'tyres' => fn ($q) => $q->orderBy('slot_position'),
            'inspections' => fn ($q) => $q->latest('inspection_date')->take(5),
            'maintenanceSchedules' => fn ($q) => $q->latest('due_date')->take(5),
        ]);

        $metrics = $this->healthService->calculate($vehicle);

        return response()->json([
            'vehicle' => [
                'id' => $vehicle->id,
                'registration_no' => $vehicle->registration_no,
                'fleet_name' => $vehicle->fleet?->name,
                'type' => $vehicle->resolved_type,
                'layout' => $vehicle->resolved_layout,
                'driver_name' => $vehicle->driver_name ?: '—',
                'driver_phone' => $vehicle->driver_phone ?: '—',
                'branch' => $vehicle->branch ?: ($vehicle->fleet?->branch_city ?? '—'),
                'odometer_km' => $vehicle->odometer_km,
                'formatted_odometer' => $vehicle->formatted_odometer,
                'last_inspection' => $vehicle->last_inspection_at?->format('d M Y') ?? '—',
                'status' => $vehicle->status,
                'inspection_status' => $vehicle->inspection_status,
                'health_score' => $metrics['health_score'],
                'health_status' => $metrics['health_status'],
                'total_tyre_slots' => $metrics['total_tyre_slots'],
            ],
            'tyres' => $vehicle->tyres->map(fn ($t) => [
                'id' => $t->id,
                'serial_no' => $t->serial_no,
                'brand' => $t->brand,
                'slot_position' => $t->slot_position,
                'current_rtd_mm' => (float) $t->current_rtd_mm,
                'current_psi' => (int) $t->current_psi,
                'lifecycle_stage' => $t->lifecycle_stage,
            ]),
            'inspections' => $vehicle->inspections->map(fn ($i) => [
                'id' => $i->id,
                'inspection_date' => $i->inspection_date?->format('d M Y'),
                'avg_rtd_mm' => (float) $i->avg_rtd_mm,
                'critical_count' => (int) $i->critical_count,
                'status' => $i->status,
            ]),
            'maintenance' => $vehicle->maintenanceSchedules->map(fn ($m) => [
                'id' => $m->id,
                'title' => $m->title,
                'task_type' => $m->task_type,
                'due_date' => $m->due_date?->format('d M Y'),
                'status' => $m->status,
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'registration_no' => ['required', 'string', 'max:40', 'unique:vehicles,registration_no'],
            'fleet_id' => ['required', 'exists:fleets,id'],
            'vehicle_type' => ['required', Rule::in(['HCV', 'Trailer', 'MCV', 'Bus', 'LCV'])],
            'axle_layout' => ['required', Rule::in(['4x2', '6x2', '6x4', '8x2', 'Coach'])],
            'driver_name' => ['nullable', 'string', 'max:120'],
            'driver_phone' => ['nullable', 'string', 'max:30'],
            'branch' => ['nullable', 'string', 'max:120'],
            'odometer_km' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['running', 'maintenance', 'breakdown', 'idle'])],
        ]);

        $accessible = $this->scope->accessibleFleetIds($request->user());
        if ($accessible !== null && ! in_array((int) $validated['fleet_id'], $accessible, true)) {
            return response()->json(['message' => 'You cannot add vehicles outside your assigned fleet.'], 403);
        }

        $fleet = Fleet::findOrFail($validated['fleet_id']);
        $slots = $this->healthService->slotsForLayout($validated['axle_layout'], $validated['vehicle_type']);

        $vehicle = Vehicle::create([
            'fleet_id' => $fleet->id,
            'registration_no' => strtoupper(trim($validated['registration_no'])),
            'category' => "{$validated['vehicle_type']} {$validated['axle_layout']}",
            'vehicle_type' => $validated['vehicle_type'],
            'axle_layout' => $validated['axle_layout'],
            'make_model' => null,
            'odometer_km' => $validated['odometer_km'],
            'driver_name' => $validated['driver_name'] ?? null,
            'driver_phone' => $validated['driver_phone'] ?? null,
            'branch' => $validated['branch'] ?: $fleet->branch_city,
            'tyre_slots_count' => $slots,
            'status' => $validated['status'],
            'inspection_status' => $validated['status'] === 'idle' ? 'idle' : 'due',
        ]);

        $vehicle = $this->healthService->syncVehicle($vehicle);

        return response()->json([
            'ok' => true,
            'message' => "Vehicle \"{$vehicle->registration_no}\" added successfully.",
            'vehicle' => $vehicle,
        ], 201);
    }

    public function update(Request $request, Vehicle $vehicle): JsonResponse
    {
        $accessible = $this->scope->accessibleFleetIds($request->user());
        if ($accessible !== null && ! in_array($vehicle->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for this vehicle.'], 403);
        }

        $validated = $request->validate([
            'registration_no' => ['required', 'string', 'max:40', Rule::unique('vehicles', 'registration_no')->ignore($vehicle->id)],
            'fleet_id' => ['required', 'exists:fleets,id'],
            'vehicle_type' => ['required', Rule::in(['HCV', 'Trailer', 'MCV', 'Bus', 'LCV'])],
            'axle_layout' => ['required', Rule::in(['4x2', '6x2', '6x4', '8x2', 'Coach'])],
            'driver_name' => ['nullable', 'string', 'max:120'],
            'driver_phone' => ['nullable', 'string', 'max:30'],
            'branch' => ['nullable', 'string', 'max:120'],
            'odometer_km' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['running', 'maintenance', 'breakdown', 'idle'])],
        ]);

        if ($accessible !== null && ! in_array((int) $validated['fleet_id'], $accessible, true)) {
            return response()->json(['message' => 'You cannot move vehicles outside your assigned fleet.'], 403);
        }

        $fleet = Fleet::findOrFail($validated['fleet_id']);
        $slots = $this->healthService->slotsForLayout($validated['axle_layout'], $validated['vehicle_type']);

        $vehicle->update([
            'fleet_id' => $fleet->id,
            'registration_no' => strtoupper(trim($validated['registration_no'])),
            'category' => "{$validated['vehicle_type']} {$validated['axle_layout']}",
            'vehicle_type' => $validated['vehicle_type'],
            'axle_layout' => $validated['axle_layout'],
            'odometer_km' => $validated['odometer_km'],
            'driver_name' => $validated['driver_name'] ?? null,
            'driver_phone' => $validated['driver_phone'] ?? null,
            'branch' => $validated['branch'] ?: $fleet->branch_city,
            'tyre_slots_count' => $slots,
            'status' => $validated['status'],
        ]);

        $vehicle = $this->healthService->syncVehicle($vehicle);

        return response()->json([
            'ok' => true,
            'message' => "Vehicle \"{$vehicle->registration_no}\" updated successfully.",
            'vehicle' => $vehicle,
        ]);
    }

    public function destroy(Request $request, Vehicle $vehicle): JsonResponse
    {
        $accessible = $this->scope->accessibleFleetIds($request->user());
        if ($accessible !== null && ! in_array($vehicle->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for this vehicle.'], 403);
        }

        $reg = $vehicle->registration_no;
        $vehicle->delete();

        return response()->json([
            'ok' => true,
            'message' => "Vehicle \"{$reg}\" deleted.",
        ]);
    }
}
