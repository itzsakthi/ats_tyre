<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\MaintenanceHistory;
use App\Models\MaintenanceSchedule;
use App\Models\SystemSetting;
use App\Models\TyreCostLog;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

class MaintenanceService
{
    public function __construct(private readonly VehicleHealthService $healthService) {}

    public function getDueSoonBufferKm(): int
    {
        return max(0, (int) SystemSetting::getValue('due_soon_km_buffer', 2000));
    }

    public function evaluateStatus(MaintenanceSchedule $schedule, ?Vehicle $vehicle = null, ?int $bufferKm = null): string
    {
        $vehicle = $vehicle ?? $schedule->vehicle;
        $currentKm = (int) ($vehicle?->odometer_km ?? 0);
        $dueAtKm = (int) $schedule->last_done_km + (int) $schedule->interval_km;
        $buffer = $bufferKm ?? $this->getDueSoonBufferKm();

        if ($dueAtKm > 0 && $currentKm >= $dueAtKm) {
            return 'overdue';
        }

        if ($dueAtKm > 0 && ($dueAtKm - $currentKm) <= $buffer) {
            return 'due_soon';
        }

        return 'on_track';
    }

    public function syncSchedule(MaintenanceSchedule $schedule, ?int $bufferKm = null): MaintenanceSchedule
    {
        $schedule->loadMissing('vehicle');
        $dueAtKm = (int) $schedule->last_done_km + (int) $schedule->interval_km;
        $status = $this->evaluateStatus($schedule, $schedule->vehicle, $bufferKm);

        $schedule->update([
            'due_km' => $dueAtKm,
            'status' => $status,
        ]);

        if ($status === 'overdue') {
            $this->ensureOverdueAlert($schedule);
        }

        if ($schedule->vehicle) {
            $this->healthService->syncVehicle($schedule->vehicle);
        }

        return $schedule->refresh();
    }

    public function syncSchedulesForVehicles(?array $fleetIds = null): void
    {
        $bufferKm = $this->getDueSoonBufferKm();
        $query = MaintenanceSchedule::query()->with('vehicle');

        if ($fleetIds !== null) {
            if ($fleetIds === []) {
                return;
            }
            $query->whereIn('fleet_id', $fleetIds);
        }

        foreach ($query->get() as $schedule) {
            $dueAtKm = (int) $schedule->last_done_km + (int) $schedule->interval_km;
            $status = $this->evaluateStatus($schedule, $schedule->vehicle, $bufferKm);

            if ((int) $schedule->due_km !== $dueAtKm || $schedule->status !== $status) {
                $schedule->update([
                    'due_km' => $dueAtKm,
                    'status' => $status,
                ]);
            }

            if ($status === 'overdue') {
                $this->ensureOverdueAlert($schedule);
            }
        }
    }

    public function ensureOverdueAlert(MaintenanceSchedule $schedule): ?Alert
    {
        $vehicle = $schedule->vehicle;
        if (! $vehicle) {
            return null;
        }

        $categories = $this->matchingAlertCategories($schedule->task_type);

        $existing = Alert::query()
            ->where('vehicle_id', $vehicle->id)
            ->whereIn('category', $categories)
            ->where('is_resolved', false)
            ->first();

        if ($existing) {
            return $existing;
        }

        $dueAtKm = (int) $schedule->last_done_km + (int) $schedule->interval_km;
        $overdueBy = max(0, (int) $vehicle->odometer_km - $dueAtKm);

        return Alert::create([
            'fleet_id' => $schedule->fleet_id,
            'vehicle_id' => $vehicle->id,
            'tyre_id' => $schedule->tyre_id,
            'title' => "{$vehicle->registration_no} — {$schedule->task_type_label} overdue",
            'message' => 'Overdue by '.MaintenanceSchedule::formatKm($overdueBy).' KM (Due at '.MaintenanceSchedule::formatKm($dueAtKm).' KM)',
            'category' => $schedule->task_type,
            'alert_category' => 'periodical_maintenance',
            'severity' => $overdueBy > $this->getDueSoonBufferKm() ? 'critical' : 'warning',
            'is_resolved' => false,
            'rectification_status' => 'Open',
        ]);
    }

    public function resolveOverdueAlerts(MaintenanceSchedule $schedule, ?User $user = null): int
    {
        $categories = $this->matchingAlertCategories($schedule->task_type);

        return Alert::query()
            ->where('vehicle_id', $schedule->vehicle_id)
            ->whereIn('category', $categories)
            ->where('is_resolved', false)
            ->update([
                'is_resolved' => true,
                'rectification_status' => 'Rectified',
                'severity' => 'resolved',
                'resolved_by' => $user?->id,
                'resolved_at' => now(),
                'updated_at' => now(),
            ]);
    }

    /**
     * Complete a maintenance task:
     * - Insert record into maintenance_histories
     * - Roll forward last_done_km, last_done_date, due_km, and re-evaluate status
     * - Log cost in tyre_cost_logs if cost > 0
     * - Resolve matching overdue alerts
     *
     * @param  array{odometer_km?: int|string|null, performed_at?: string|null, technician_name?: string|null, cost?: float|int|string|null, notes?: string|null}  $data
     */
    public function completeSchedule(MaintenanceSchedule $schedule, array $data, User $user): MaintenanceHistory
    {
        return DB::transaction(function () use ($schedule, $data, $user) {
            $schedule->loadMissing('vehicle');
            $vehicle = $schedule->vehicle;

            $previousDoneKm = (int) $schedule->last_done_km;
            $performedKm = (int) ($data['odometer_km'] ?? $vehicle?->odometer_km ?? $schedule->due_at_km);
            $performedAt = ! empty($data['performed_at']) ? $data['performed_at'] : now()->toDateString();
            $intervalKm = max(1, (int) ($schedule->interval_km ?: 10000));
            $nextDueKm = $performedKm + $intervalKm;
            $notes = trim((string) ($data['notes'] ?? $schedule->notes ?? '')) ?: "{$schedule->task_type_label} completed.";
            $technicianName = trim((string) ($data['technician_name'] ?? '')) ?: $user->name;
            $cost = max(0, (float) ($data['cost'] ?? 0));

            $history = MaintenanceHistory::create([
                'maintenance_schedule_id' => $schedule->id,
                'fleet_id' => $schedule->fleet_id,
                'vehicle_id' => $schedule->vehicle_id,
                'tyre_id' => $schedule->tyre_id,
                'performed_by' => $user->id,
                'technician_name' => $technicianName,
                'task_type' => $schedule->task_type,
                'summary' => $notes,
                'notes' => $notes,
                'cost' => $cost,
                'odometer_km' => $performedKm,
                'next_due_km' => $nextDueKm,
                'performed_at' => $performedAt,
            ]);

            if ($vehicle && $performedKm > (int) $vehicle->odometer_km) {
                $vehicle->update(['odometer_km' => $performedKm]);
                $vehicle->refresh();
            }

            $schedule->last_done_km = $performedKm;
            $schedule->last_done_date = $performedAt;
            $schedule->due_km = $nextDueKm;
            $schedule->notes = $notes;
            $schedule->status = $this->evaluateStatus($schedule, $vehicle);
            $schedule->save();

            if ($cost > 0) {
                TyreCostLog::create([
                    'fleet_id' => $schedule->fleet_id,
                    'vehicle_id' => $schedule->vehicle_id,
                    'tyre_id' => $schedule->tyre_id,
                    'cost_type' => $this->mapCostType($schedule->task_type),
                    'amount' => $cost,
                    'savings_amount' => 0,
                    'km_covered' => max(0, $performedKm - $previousDoneKm),
                    'logged_at' => $performedAt,
                    'description' => "{$schedule->task_type_label} — {$notes}",
                ]);
            }

            $this->resolveOverdueAlerts($schedule, $user);

            if ($vehicle) {
                $this->healthService->syncVehicle($vehicle);
            }

            return $history;
        });
    }

    private function matchingAlertCategories(string $taskType): array
    {
        return match (strtolower($taskType)) {
            'tyre_replacement', 'replacement' => ['tyre_replacement', 'replacement', 'rtd_critical'],
            'powdering', 'retread' => ['powdering', 'retread'],
            default => [strtolower($taskType)],
        };
    }

    private function mapCostType(string $taskType): string
    {
        return match (strtolower($taskType)) {
            'alignment' => 'alignment',
            'powdering', 'retread' => 'retread',
            'tyre_replacement', 'replacement' => 'purchase',
            default => 'repair',
        };
    }
}
