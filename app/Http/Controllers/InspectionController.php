<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Inspection;
use App\Models\SystemSetting;
use App\Models\Vehicle;
use App\Services\DataScopeService;
use App\Services\InspectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InspectionController extends Controller
{
    public function __construct(
        private readonly DataScopeService $scope,
        private readonly InspectionService $inspectionService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();

        $activeAlertsCount = $this->scope->scopeByFleet(Alert::query(), $user)
            ->where('is_resolved', false)
            ->count();

        $query = $this->scope->scopeByFleet(Inspection::query(), $user)
            ->with(['vehicle', 'fleet', 'inspector']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('driver_name', 'like', "%{$search}%")
                    ->orWhere('inspector_name', 'like', "%{$search}%")
                    ->orWhere('fleet_name', 'like', "%{$search}%")
                    ->orWhereHas('vehicle', fn ($vq) => $vq->where('registration_no', 'like', "%{$search}%"))
                    ->orWhereHas('inspector', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($status = trim((string) $request->query('status', ''))) {
            $query->where('status', $status);
        }

        $inspections = $query->latest('inspection_date')->latest('id')->paginate(10)->withQueryString();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'activeAlertsCount' => $activeAlertsCount,
                'html' => view('modules.partials.inspections-table-body', compact('inspections'))->render(),
                'pagination' => $inspections->hasPages() ? $inspections->onEachSide(1)->links()->toHtml() : '',
            ]);
        }

        $vehicles = $this->scope->scopeByFleet(Vehicle::query(), $user)
            ->with('fleet:id,name,branch_city')
            ->orderBy('registration_no')
            ->get();

        $thresholds = SystemSetting::thresholds();

        return view('modules.inspections', compact(
            'inspections',
            'vehicles',
            'activeAlertsCount',
            'thresholds'
        ));
    }

    public function vehicleContext(Request $request, Vehicle $vehicle): JsonResponse
    {
        $accessible = $this->scope->accessibleFleetIds($request->user());
        if ($accessible !== null && ! in_array($vehicle->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for this vehicle.'], 403);
        }

        $vehicle->load(['fleet:id,name,branch_city', 'tyres']);
        $axles = $this->inspectionService->axleLayoutForVehicle($vehicle);

        // Map existing tyres to each slot
        $slotData = [];
        foreach ($axles as $axle) {
            foreach (array_merge($axle['left'], $axle['right']) as $slot) {
                $matched = $vehicle->tyres->first(function ($t) use ($slot) {
                    $tp = strtoupper(trim((string) $t->slot_position));
                    $code = strtoupper($slot['code']);
                    $numPrefix = 'P'.$slot['num'];

                    return $tp === $code || $tp === $numPrefix || str_starts_with($tp, $numPrefix.' ');
                });

                $slotData[$slot['code']] = $matched ? [
                    'tyre_id' => $matched->id,
                    'serial_no' => $matched->serial_no,
                    'brand' => $matched->brand,
                    'tyre_type' => $matched->tyre_type ?? 'Original',
                    'rtd_mm' => (float) $matched->current_rtd_mm,
                    'psi' => (int) $matched->current_psi,
                ] : null;
            }
        }

        return response()->json([
            'vehicle' => [
                'id' => $vehicle->id,
                'registration_no' => $vehicle->registration_no,
                'fleet_name' => $vehicle->fleet?->name ?? '',
                'driver_name' => $vehicle->driver_name ?? '',
                'odometer_km' => (int) $vehicle->odometer_km,
                'location' => $vehicle->branch ?: ($vehicle->fleet?->branch_city ?? ''),
                'type' => $vehicle->resolved_type,
                'layout' => $vehicle->resolved_layout,
            ],
            'axles' => $axles,
            'mounted_tyres' => $slotData,
        ]);
    }

    public function show(Request $request, Inspection $inspection): JsonResponse
    {
        $accessible = $this->scope->accessibleFleetIds($request->user());
        if ($accessible !== null && ! in_array($inspection->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for this inspection.'], 403);
        }

        $inspection->load(['vehicle.fleet', 'items']);

        return response()->json([
            'inspection' => [
                'id' => $inspection->id,
                'vehicle_id' => $inspection->vehicle_id,
                'fleet_name' => $inspection->fleet_name ?: ($inspection->vehicle?->fleet?->name ?? ''),
                'driver_name' => $inspection->driver_name ?? '',
                'odometer_km' => (int) $inspection->odometer_km,
                'inspection_date' => $inspection->inspection_date?->toDateString(),
                'inspection_time' => $inspection->inspection_time ?? '',
                'inspector_name' => $inspection->inspector_name ?: ($inspection->inspector?->name ?? ''),
                'speed_kmh' => $inspection->speed_kmh ?? '',
                'location' => $inspection->location ?? '',
                'recommended_psi' => (int) ($inspection->recommended_psi ?? 100),
                'notes' => $inspection->notes ?? '',
                'observations_summary' => $inspection->observations_summary ?? [],
                'recommendations_summary' => $inspection->recommendations_summary ?? [],
                'work_done' => $inspection->work_done ?? [],
            ],
            'items' => $inspection->items->map(fn ($item) => [
                'slot_position' => $item->slot_position,
                'tyre_id' => $item->tyre_id,
                'brand' => $item->brand,
                'tyre_type' => $item->tyre_type ?? 'Original',
                'rtd_mm' => (float) $item->rtd_mm,
                'psi' => (int) $item->psi,
                'condition' => $item->condition,
                'damage_type' => $item->damage_type,
                'image_path' => $item->image_path,
                'remarks' => $item->remarks,
                'observations' => $item->observations ?? [],
                'recommendations' => $item->recommendations ?? [],
                'work_done' => $item->work_done ?? [],
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateInspection($request);
        $vehicle = Vehicle::findOrFail((int) $validated['vehicle_id']);

        $accessible = $this->scope->accessibleFleetIds($request->user());
        if ($accessible !== null && ! in_array($vehicle->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'You cannot log inspections outside your assigned fleet.'], 403);
        }

        $uploadedImages = $request->file('item_images', []);
        $inspection = $this->inspectionService->submit($validated, $request->user(), null, $uploadedImages);

        return response()->json([
            'ok' => true,
            'message' => "Inspection logged for {$vehicle->registration_no}.",
            'inspection_id' => $inspection->id,
            'report_url' => route('inspections.report', $inspection),
        ]);
    }

    public function update(Request $request, Inspection $inspection): JsonResponse
    {
        $accessible = $this->scope->accessibleFleetIds($request->user());
        if ($accessible !== null && ! in_array($inspection->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for this inspection.'], 403);
        }

        $validated = $this->validateInspection($request);
        $uploadedImages = $request->file('item_images', []);
        $this->inspectionService->submit($validated, $request->user(), $inspection, $uploadedImages);

        return response()->json([
            'ok' => true,
            'message' => 'Inspection updated successfully.',
            'inspection_id' => $inspection->id,
        ]);
    }

    public function approve(Request $request, Inspection $inspection): JsonResponse
    {
        $user = $request->user();
        $roleSlug = $user->role?->slug;

        if (! in_array($roleSlug, ['admin', 'fleet-manager'], true)) {
            return response()->json(['message' => 'Only Admin or Fleet Manager can approve inspections.'], 403);
        }

        $accessible = $this->scope->accessibleFleetIds($user);
        if ($accessible !== null && ! in_array($inspection->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for this inspection.'], 403);
        }

        $this->inspectionService->approve($inspection, $user);

        return response()->json([
            'ok' => true,
            'message' => 'Inspection approved.',
        ]);
    }

    public function destroy(Request $request, Inspection $inspection): JsonResponse
    {
        $accessible = $this->scope->accessibleFleetIds($request->user());
        if ($accessible !== null && ! in_array($inspection->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for this inspection.'], 403);
        }

        $inspection->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Inspection deleted.',
        ]);
    }

    public function report(Request $request, Inspection $inspection): View
    {
        $accessible = $this->scope->accessibleFleetIds($request->user());
        if ($accessible !== null && ! in_array($inspection->fleet_id, $accessible, true)) {
            abort(403, 'Unauthorized for this inspection report.');
        }

        $inspection->load(['vehicle.fleet', 'fleet', 'inspector', 'approver', 'items.tyre']);
        $vehicle = $inspection->vehicle;
        $axles = $vehicle ? $this->inspectionService->axleLayoutForVehicle($vehicle) : [];
        $thresholds = SystemSetting::thresholds();

        // Map inspection items by slot number & code
        $itemsBySlot = [];
        foreach ($inspection->items as $item) {
            $itemsBySlot[strtoupper(trim((string) $item->slot_position))] = $item;
        }

        // Compute summary counts
        $goodSlots = [];
        $watchSlots = [];
        $criticalSlots = [];
        $criticalItems = [];

        foreach ($inspection->items as $item) {
            $slotNum = $this->extractSlotNumber($item->slot_position);
            if ($item->condition === 'critical') {
                $criticalSlots[] = $slotNum;
                $criticalItems[] = $item;
            } elseif ($item->condition === 'watch') {
                $watchSlots[] = $slotNum;
            } else {
                $goodSlots[] = $slotNum;
            }
        }

        $totalSlots = max((int) ($vehicle?->tyre_slots_count ?? 0), $inspection->items->count());
        $notFittedCount = max(0, $totalSlots - $inspection->items->count());

        $overallScore = $inspection->overall_score ?? ($vehicle?->health_score ?? 82);
        $scoreLabel = $overallScore >= 80 ? 'GOOD' : ($overallScore >= 50 ? 'WATCHLIST' : 'CRITICAL');

        // Build numbered recommendations
        $recommendations = $inspection->recommendations_summary ?? [];
        if (empty($recommendations)) {
            if (! empty($criticalSlots)) {
                $recommendations[] = 'Replace Tyre No. '.implode(', ', $criticalSlots).' immediately.';
            }
            if (! empty($watchSlots)) {
                $recommendations[] = 'Rotate & monitor Tyre No. '.implode(', ', $watchSlots).'.';
            }
            $recommendations[] = 'Maintain Pressure as per Recommended ('.($inspection->recommended_psi ?? 100).' PSI).';
            $recommendations[] = 'Check Wheel Alignment.';
            $recommendations[] = 'Regularly Monitor RTD and Pressure.';
        }

        return view('modules.inspection-report', compact(
            'inspection',
            'vehicle',
            'axles',
            'thresholds',
            'itemsBySlot',
            'goodSlots',
            'watchSlots',
            'criticalSlots',
            'criticalItems',
            'totalSlots',
            'notFittedCount',
            'overallScore',
            'scoreLabel',
            'recommendations'
        ));
    }

    private function extractSlotNumber(string $slotPosition): string
    {
        if (preg_match('/^P?(\d+)/i', trim($slotPosition), $m)) {
            return $m[1];
        }

        return $slotPosition;
    }

    private function validateInspection(Request $request): array
    {
        return $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'fleet_name' => ['nullable', 'string', 'max:150'],
            'driver_name' => ['required', 'string', 'max:120'],
            'odometer_km' => ['required', 'integer', 'min:0'],
            'inspection_date' => ['required', 'date'],
            'inspection_time' => ['nullable', 'string', 'max:20'],
            'inspector_name' => ['nullable', 'string', 'max:120'],
            'speed_kmh' => ['nullable', 'string', 'max:30'],
            'location' => ['nullable', 'string', 'max:120'],
            'recommended_psi' => ['nullable', 'integer', 'min:40', 'max:180'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'observations' => ['nullable', 'array'],
            'recommendations' => ['nullable', 'array'],
            'work_done' => ['nullable', 'array'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.slot_position' => ['required', 'string', 'max:20'],
            'items.*.tyre_id' => ['nullable', 'integer'],
            'items.*.brand' => ['nullable', 'string', 'max:80'],
            'items.*.tyre_type' => ['nullable', 'string', 'max:20'],
            'items.*.rtd_mm' => ['required', 'numeric', 'min:0', 'max:30'],
            'items.*.psi' => ['required', 'integer', 'min:0', 'max:200'],
            'items.*.condition' => ['nullable', 'in:healthy,watch,critical'],
            'items.*.damage_type' => ['nullable', 'string', 'max:80'],
            'items.*.existing_image_path' => ['nullable', 'string', 'max:255'],
            'items.*.remarks' => ['nullable', 'string', 'max:255'],
            'items.*.observations' => ['nullable', 'array'],
            'items.*.recommendations' => ['nullable', 'array'],
            'items.*.work_done' => ['nullable', 'array'],
            'item_images.*' => ['nullable', 'image', 'max:4096'],
        ]);
    }
}
