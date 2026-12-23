<?php

namespace App\Http\Controllers;

use App\Models\Fleet;
use App\Models\SystemSetting;
use App\Models\Tyre;
use App\Models\Vehicle;
use App\Services\DataScopeService;
use App\Services\VehicleHealthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TyreController extends Controller
{
    public function __construct(
        private readonly DataScopeService $scope,
        private readonly VehicleHealthService $healthService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $thresholds = SystemSetting::thresholds();

        $baseQuery = $this->scope->scopeByFleet(Tyre::query(), $user);
        $activeAlertCount = (clone $baseQuery)
            ->where('current_rtd_mm', '<', $thresholds['critical_rtd_mm'])
            ->count();

        $query = (clone $baseQuery)->with(['fleet:id,name', 'vehicle:id,registration_no,fleet_id']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('serial_no', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('size', 'like', "%{$search}%")
                    ->orWhere('slot_position', 'like', "%{$search}%")
                    ->orWhere('tyre_type', 'like', "%{$search}%")
                    ->orWhereHas('vehicle', fn ($vq) => $vq->where('registration_no', 'like', "%{$search}%"));
            });
        }

        if ($statusFilter = strtolower(trim((string) $request->query('status', '')))) {
            $criticalRtd = $thresholds['critical_rtd_mm'];
            $watchlistRtd = $thresholds['watchlist_rtd_max_mm'];
            $minPsi = $thresholds['min_psi'];
            $maxPsi = $thresholds['max_psi'];

            if ($statusFilter === 'critical') {
                $query->where(function ($q) use ($criticalRtd) {
                    $q->where('current_rtd_mm', '<', $criticalRtd)
                        ->orWhere('current_rtd_mm', '<=', 0);
                });
            } elseif ($statusFilter === 'watchlist') {
                $query->where('current_rtd_mm', '>=', $criticalRtd)
                    ->where(function ($q) use ($watchlistRtd, $minPsi, $maxPsi) {
                        $q->where('current_rtd_mm', '<=', $watchlistRtd)
                            ->orWhere(function ($pq) use ($minPsi, $maxPsi) {
                                $pq->where('current_psi', '>', 0)
                                    ->where(function ($o) use ($minPsi, $maxPsi) {
                                        $o->where('current_psi', '<', $minPsi)
                                            ->orWhere('current_psi', '>', $maxPsi);
                                    });
                            });
                    });
            } elseif ($statusFilter === 'healthy') {
                $query->where('current_rtd_mm', '>', $watchlistRtd)
                    ->where(function ($q) use ($minPsi, $maxPsi) {
                        $q->where('current_psi', '<=', 0)
                            ->orWhereBetween('current_psi', [$minPsi, $maxPsi]);
                    });
            }
        }

        $tyres = $query->latest('id')->paginate(10)->withQueryString();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'activeCount' => $activeAlertCount,
                'filteredCount' => $tyres->total(),
                'html' => view('modules.partials.tyres-table-body', compact('tyres', 'thresholds'))->render(),
                'pagination' => $tyres->hasPages() ? $tyres->onEachSide(1)->links()->toHtml() : '',
            ]);
        }

        $vehicles = $this->scope->scopeByFleet(Vehicle::query(), $user)
            ->orderBy('registration_no')
            ->get(['id', 'registration_no', 'fleet_id', 'category', 'axle_layout']);

        $fleets = $this->scope->scopeFleets(Fleet::query(), $user)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('modules.tyres', compact(
            'tyres',
            'vehicles',
            'fleets',
            'thresholds',
            'activeAlertCount'
        ));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateTyre($request);
        $user = $request->user();

        $fleetId = $this->resolveFleetId($validated['vehicle_id'] ?? null, $user);
        if ($fleetId === null) {
            return response()->json(['message' => 'Unauthorized or missing fleet assignment.'], 403);
        }

        $stockCategory = $this->resolveStockCategory($validated['stock_category'] ?? null, $validated['lifecycle_stage']);

        $tyre = Tyre::create([
            'serial_no' => trim($validated['serial_no']),
            'brand' => $validated['brand'],
            'tyre_type' => $validated['tyre_type'],
            'size' => $validated['size'],
            'fleet_id' => $fleetId,
            'vehicle_id' => $validated['vehicle_id'] ?: null,
            'slot_position' => $validated['vehicle_id'] ? ($validated['slot_position'] ?: null) : null,
            'current_rtd_mm' => $validated['current_rtd_mm'],
            'initial_rtd_mm' => $validated['current_rtd_mm'],
            'current_psi' => $validated['current_psi'],
            'lifecycle_stage' => $validated['lifecycle_stage'],
            'stock_category' => $stockCategory,
            'installed_at' => $validated['vehicle_id'] ? now()->toDateString() : null,
        ]);

        if ($tyre->vehicle) {
            $this->healthService->syncVehicle($tyre->vehicle);
        }

        return response()->json([
            'ok' => true,
            'message' => "Tyre {$tyre->serial_no} added.",
            'tyre_id' => $tyre->id,
        ]);
    }

    public function update(Request $request, Tyre $tyre): JsonResponse
    {
        $user = $request->user();
        $accessible = $this->scope->accessibleFleetIds($user);
        if ($accessible !== null && ! in_array($tyre->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for this tyre.'], 403);
        }

        $validated = $this->validateTyre($request, $tyre->id);
        $previousVehicle = $tyre->vehicle;

        $fleetId = $this->resolveFleetId($validated['vehicle_id'] ?? null, $user) ?? $tyre->fleet_id;

        $stockCategory = $this->resolveStockCategory($validated['stock_category'] ?? null, $validated['lifecycle_stage']);

        $tyre->update([
            'serial_no' => trim($validated['serial_no']),
            'brand' => $validated['brand'],
            'tyre_type' => $validated['tyre_type'],
            'size' => $validated['size'],
            'fleet_id' => $fleetId,
            'vehicle_id' => $validated['vehicle_id'] ?: null,
            'slot_position' => $validated['vehicle_id'] ? ($validated['slot_position'] ?: null) : null,
            'current_rtd_mm' => $validated['current_rtd_mm'],
            'current_psi' => $validated['current_psi'],
            'lifecycle_stage' => $validated['lifecycle_stage'],
            'stock_category' => $stockCategory,
            'installed_at' => $validated['vehicle_id'] ? ($tyre->installed_at ?? now()->toDateString()) : null,
        ]);

        $tyre->refresh();
        if ($tyre->vehicle) {
            $this->healthService->syncVehicle($tyre->vehicle);
        }
        if ($previousVehicle && $previousVehicle->id !== $tyre->vehicle_id) {
            $this->healthService->syncVehicle($previousVehicle);
        }

        return response()->json([
            'ok' => true,
            'message' => "Tyre {$tyre->serial_no} updated.",
        ]);
    }

    public function destroy(Request $request, Tyre $tyre): JsonResponse
    {
        $accessible = $this->scope->accessibleFleetIds($request->user());
        if ($accessible !== null && ! in_array($tyre->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for this tyre.'], 403);
        }

        $vehicle = $tyre->vehicle;
        $serial = $tyre->serial_no;
        $tyre->delete();

        if ($vehicle) {
            $this->healthService->syncVehicle($vehicle);
        }

        return response()->json([
            'ok' => true,
            'message' => "Tyre {$serial} deleted.",
        ]);
    }

    private function validateTyre(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'serial_no' => [
                'required',
                'string',
                'max:60',
                Rule::unique('tyres', 'serial_no')->ignore($ignoreId),
            ],
            'brand' => ['required', 'string', 'max:60'],
            'tyre_type' => ['required', Rule::in(['Original', 'Retread'])],
            'size' => ['required', 'string', 'max:40'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'slot_position' => ['nullable', 'string', 'max:15'],
            'current_rtd_mm' => ['required', 'numeric', 'min:0', 'max:30'],
            'current_psi' => ['required', 'integer', 'min:0', 'max:200'],
            'lifecycle_stage' => ['required', Rule::in([
                'new', 'running', 'retread', 'awaiting_retread', 'scrap',
                'New', 'Retread', 'Worn Out-Good casing', 'Damaged-Repairable', 'Scrap',
            ])],
            'stock_category' => ['nullable', Rule::in([
                'New', 'Retread', 'Worn Out-Good casing', 'Damaged-Repairable', 'Scrap',
            ])],
        ]);
    }

    private function resolveStockCategory(?string $stockCategory, string $lifecycleStage): string
    {
        if ($stockCategory) {
            return $stockCategory;
        }

        return match ($lifecycleStage) {
            'new', 'New', 'running' => 'New',
            'retread', 'Retread' => 'Retread',
            'awaiting_retread', 'Worn Out-Good casing' => 'Worn Out-Good casing',
            'Damaged-Repairable' => 'Damaged-Repairable',
            'scrap', 'Scrap' => 'Scrap',
            default => 'New',
        };
    }

    private function resolveFleetId(mixed $vehicleId, $user): ?int
    {
        $accessible = $this->scope->accessibleFleetIds($user);

        if ($vehicleId) {
            $vehicle = Vehicle::find((int) $vehicleId);
            if (! $vehicle) {
                return null;
            }
            if ($accessible !== null && ! in_array($vehicle->fleet_id, $accessible, true)) {
                return null;
            }

            return $vehicle->fleet_id;
        }

        if ($user->fleet_id) {
            return $user->fleet_id;
        }

        return Fleet::query()->value('id');
    }
}
