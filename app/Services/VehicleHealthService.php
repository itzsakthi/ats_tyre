<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\Vehicle;
use Carbon\Carbon;

class VehicleHealthService
{
    public const LAYOUT_SLOTS = [
        '4x2' => 6,
        '6x2' => 10,
        '6x4' => 12,
        '8x2' => 14,
        'Coach' => 6,
    ];

    /**
     * Resolve total tyre slots from axle layout (and optional vehicle type).
     */
    public function slotsForLayout(?string $layout, ?string $vehicleType = null): int
    {
        $normalizedLayout = trim((string) $layout);
        if (strcasecmp($normalizedLayout, 'Coach') === 0) {
            return 6;
        }

        if ($normalizedLayout === '4x2' && strtoupper((string) $vehicleType) === 'LCV') {
            return 4;
        }

        return self::LAYOUT_SLOTS[$normalizedLayout] ?? 6;
    }

    /**
     * Calculate health_score (0-100), health_status, and total_tyre_slots for a vehicle.
     *
     * @return array{health_score: int, health_status: string, total_tyre_slots: int}
     */
    public function calculate(Vehicle $vehicle): array
    {
        $settings = SystemSetting::whereIn('key', [
            'critical_rtd_mm',
            'watchlist_rtd_max_mm',
            'min_psi',
            'max_psi',
        ])->pluck('value', 'key');

        $criticalRtd = (float) ($settings['critical_rtd_mm'] ?? 3.0);
        $watchlistRtd = (float) ($settings['watchlist_rtd_max_mm'] ?? 6.0);
        $minPsi = (int) ($settings['min_psi'] ?? 80);
        $maxPsi = (int) ($settings['max_psi'] ?? 100);

        $score = 100;

        $tyres = $vehicle->relationLoaded('tyres')
            ? $vehicle->tyres
            : $vehicle->tyres()->get();

        foreach ($tyres as $tyre) {
            $rtd = (float) $tyre->current_rtd_mm;
            $psi = (int) $tyre->current_psi;

            if ($rtd <= $criticalRtd) {
                $score -= 18;
            } elseif ($rtd <= $watchlistRtd) {
                $score -= 7;
            }

            if ($psi > 0 && ($psi < $minPsi || $psi > $maxPsi)) {
                $score -= 10;
            }
        }

        $today = Carbon::today();
        $schedules = $vehicle->relationLoaded('maintenanceSchedules')
            ? $vehicle->maintenanceSchedules
            : $vehicle->maintenanceSchedules()->get();

        $overdueCount = $schedules->filter(function ($schedule) use ($today) {
            if ($schedule->status === 'overdue') {
                return true;
            }

            return in_array($schedule->status, ['scheduled', 'in_progress'], true)
                && $schedule->due_date !== null
                && $schedule->due_date->lt($today);
        })->count();

        $score -= $overdueCount * 12;

        $score = max(0, min(100, $score));

        $healthStatus = match (true) {
            $score >= 80 => 'healthy',
            $score >= 50 => 'warning',
            default => 'critical',
        };

        $totalSlots = $this->slotsForLayout($vehicle->resolved_layout, $vehicle->resolved_type);

        return [
            'health_score' => $score,
            'health_status' => $healthStatus,
            'total_tyre_slots' => $totalSlots,
        ];
    }

    /**
     * Recalculate and persist health_score, health_status, and tyre_slots_count on the vehicle.
     */
    public function syncVehicle(Vehicle $vehicle): Vehicle
    {
        $metrics = $this->calculate($vehicle);

        $vehicle->update([
            'health_score' => $metrics['health_score'],
            'health_status' => $metrics['health_status'],
            'tyre_slots_count' => $metrics['total_tyre_slots'],
        ]);

        return $vehicle->refresh();
    }
}
