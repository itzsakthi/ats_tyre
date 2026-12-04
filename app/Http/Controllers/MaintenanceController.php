<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\MaintenanceHistory;
use App\Models\MaintenanceSchedule;
use App\Models\Vehicle;
use App\Services\DataScopeService;
use App\Services\MaintenanceService;
use App\Services\VehicleHealthService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function __construct(
        private readonly DataScopeService $scope,
        private readonly MaintenanceService $maintenanceService,
        private readonly VehicleHealthService $healthService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();

        $this->maintenanceService->syncSchedulesForVehicles(
            $this->scope->accessibleFleetIds($user)
        );

        $baseQuery = $this->scope->scopeByFleet(MaintenanceSchedule::query(), $user);
        $activeCount = (clone $baseQuery)->count();

        $query = (clone $baseQuery)->with([
            'vehicle:id,registration_no,fleet_id,odometer_km',
            'fleet:id,name',
            'assignee:id,name',
        ]);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('task_type', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('vehicle', fn ($vq) => $vq->where('registration_no', 'like', "%{$search}%"));
            });
        }

        if ($taskType = strtolower(trim((string) $request->query('task_type', '')))) {
            $aliases = match ($taskType) {
                'powdering' => ['powdering', 'retread'],
                'tyre_replacement' => ['tyre_replacement', 'replacement'],
                default => [$taskType],
            };
            $query->whereIn('task_type', $aliases);
        }

        $schedules = $query->orderByRaw("CASE status WHEN 'overdue' THEN 0 WHEN 'due_soon' THEN 1 ELSE 2 END")
            ->orderBy('due_km')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $dueSoonBuffer = $this->maintenanceService->getDueSoonBufferKm();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'activeCount' => $activeCount,
                'filteredCount' => $schedules->total(),
                'html' => view('modules.partials.maintenance-table-body', compact('schedules', 'dueSoonBuffer'))->render(),
                'pagination' => $schedules->hasPages() ? $schedules->onEachSide(1)->links()->toHtml() : '',
            ]);
        }

        $vehicles = $this->scope->scopeByFleet(Vehicle::query(), $user)
            ->orderBy('registration_no')
            ->get(['id', 'registration_no', 'fleet_id', 'odometer_km']);

        $taskTypes = MaintenanceSchedule::TASK_TYPES;

        return view('modules.maintenance', compact(
            'schedules',
            'activeCount',
            'vehicles',
            'taskTypes',
            'dueSoonBuffer'
        ));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateSchedule($request);
        $user = $request->user();

        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);
        $accessible = $this->scope->accessibleFleetIds($user);
        if ($accessible !== null && ! in_array($vehicle->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for this vehicle fleet.'], 403);
        }

        $lastDoneKm = (int) $validated['last_done_km'];
        $intervalKm = (int) $validated['interval_km'];
        $dueKm = $lastDoneKm + $intervalKm;
        $scheduledAt = ! empty($validated['scheduled_at']) ? Carbon::parse($validated['scheduled_at']) : null;
        $dueDate = $scheduledAt ? $scheduledAt->toDateString() : $validated['last_done_date'];
        $taskLabel = MaintenanceSchedule::TASK_TYPES[$validated['task_type']] ?? ucfirst($validated['task_type']);

        $schedule = MaintenanceSchedule::create([
            'fleet_id' => $vehicle->fleet_id,
            'vehicle_id' => $vehicle->id,
            'assigned_to' => $user->id,
            'task_type' => $validated['task_type'],
            'last_done_km' => $lastDoneKm,
            'last_done_date' => $validated['last_done_date'],
            'interval_km' => $intervalKm,
            'title' => "{$vehicle->registration_no} — {$taskLabel}",
            'due_date' => $dueDate,
            'scheduled_at' => $scheduledAt,
            'due_km' => $dueKm,
            'priority' => 'medium',
            'status' => 'on_track',
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->maintenanceService->syncSchedule($schedule);

        return response()->json([
            'ok' => true,
            'message' => "Maintenance task scheduled for {$vehicle->registration_no}.",
            'schedule_id' => $schedule->id,
        ]);
    }

    public function update(Request $request, MaintenanceSchedule $maintenanceSchedule): JsonResponse
    {
        $user = $request->user();
        $accessible = $this->scope->accessibleFleetIds($user);
        if ($accessible !== null && ! in_array($maintenanceSchedule->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for this maintenance task.'], 403);
        }

        $validated = $this->validateSchedule($request);
        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);
        if ($accessible !== null && ! in_array($vehicle->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for the selected vehicle fleet.'], 403);
        }

        $lastDoneKm = (int) $validated['last_done_km'];
        $intervalKm = (int) $validated['interval_km'];
        $dueKm = $lastDoneKm + $intervalKm;
        $scheduledAt = ! empty($validated['scheduled_at']) ? Carbon::parse($validated['scheduled_at']) : null;
        $dueDate = $scheduledAt ? $scheduledAt->toDateString() : $validated['last_done_date'];
        $taskLabel = MaintenanceSchedule::TASK_TYPES[$validated['task_type']] ?? ucfirst($validated['task_type']);

        $maintenanceSchedule->update([
            'fleet_id' => $vehicle->fleet_id,
            'vehicle_id' => $vehicle->id,
            'task_type' => $validated['task_type'],
            'last_done_km' => $lastDoneKm,
            'last_done_date' => $validated['last_done_date'],
            'interval_km' => $intervalKm,
            'title' => "{$vehicle->registration_no} — {$taskLabel}",
            'due_date' => $dueDate,
            'scheduled_at' => $scheduledAt,
            'due_km' => $dueKm,
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->maintenanceService->syncSchedule($maintenanceSchedule);

        return response()->json([
            'ok' => true,
            'message' => "Maintenance task updated for {$vehicle->registration_no}.",
        ]);
    }

    public function complete(Request $request, MaintenanceSchedule $maintenanceSchedule): JsonResponse
    {
        $user = $request->user();
        $accessible = $this->scope->accessibleFleetIds($user);
        if ($accessible !== null && ! in_array($maintenanceSchedule->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for this maintenance task.'], 403);
        }

        $validated = $request->validate([
            'odometer_km' => ['nullable', 'integer', 'min:0'],
            'performed_at' => ['nullable', 'date'],
            'technician_name' => ['nullable', 'string', 'max:120'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $history = $this->maintenanceService->completeSchedule($maintenanceSchedule, $validated, $user);

        $remainingActiveAlerts = $this->scope->scopeByFleet(Alert::query(), $user)
            ->where('is_resolved', false)
            ->count();

        return response()->json([
            'ok' => true,
            'message' => 'Maintenance task marked completed and logged to history.',
            'history_id' => $history->id,
            'remainingActiveAlerts' => $remainingActiveAlerts,
        ]);
    }

    public function destroy(Request $request, MaintenanceSchedule $maintenanceSchedule): JsonResponse
    {
        $user = $request->user();
        $accessible = $this->scope->accessibleFleetIds($user);
        if ($accessible !== null && ! in_array($maintenanceSchedule->fleet_id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for this maintenance task.'], 403);
        }

        $vehicle = $maintenanceSchedule->vehicle;
        $maintenanceSchedule->delete();

        if ($vehicle) {
            $this->healthService->syncVehicle($vehicle);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Maintenance task deleted.',
        ]);
    }

    public function history(Request $request): View|JsonResponse
    {
        $user = $request->user();

        $baseQuery = $this->scope->scopeByFleet(MaintenanceHistory::query(), $user);
        $activeCount = (clone $baseQuery)->count();

        $query = (clone $baseQuery)->with([
            'vehicle:id,registration_no,fleet_id',
            'fleet:id,name',
            'performer:id,name',
            'schedule:id,interval_km',
        ]);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('task_type', 'like', "%{$search}%")
                    ->orWhere('technician_name', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('vehicle', fn ($vq) => $vq->where('registration_no', 'like', "%{$search}%"))
                    ->orWhereHas('fleet', fn ($fq) => $fq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('performer', fn ($pq) => $pq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($taskType = strtolower(trim((string) $request->query('task_type', '')))) {
            $aliases = match ($taskType) {
                'powdering' => ['powdering', 'retread'],
                'tyre_replacement' => ['tyre_replacement', 'replacement'],
                default => [$taskType],
            };
            $query->whereIn('task_type', $aliases);
        }

        $histories = $query->latest('performed_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'activeCount' => $activeCount,
                'filteredCount' => $histories->total(),
                'html' => view('modules.partials.maintenance-history-table-body', compact('histories'))->render(),
                'pagination' => $histories->hasPages() ? $histories->onEachSide(1)->links()->toHtml() : '',
            ]);
        }

        $taskTypes = MaintenanceSchedule::TASK_TYPES;

        return view('modules.maintenance-history', compact(
            'histories',
            'activeCount',
            'taskTypes'
        ));
    }

    private function validateSchedule(Request $request): array
    {
        return $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'task_type' => ['required', Rule::in(array_keys(MaintenanceSchedule::TASK_TYPES))],
            'last_done_km' => ['required', 'integer', 'min:0'],
            'last_done_date' => ['required', 'date'],
            'interval_km' => ['required', 'integer', 'min:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'scheduled_at' => ['nullable', 'date'],
        ]);
    }
}
