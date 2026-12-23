<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Inspection;
use App\Models\InspectionItem;
use App\Models\SystemSetting;
use App\Models\Tyre;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class InspectionService
{
    public function __construct(private readonly VehicleHealthService $healthService) {}

    /**
     * Build the 2D top-down axle layout definition for a vehicle.
     *
     * @return array<int, array{name: string, track: int, left: array<int, array{num: int, code: string, label: string}>, right: array<int, array{num: int, code: string, label: string}>}>
     */
    public function axleLayoutForVehicle(Vehicle $vehicle): array
    {
        $layout = trim((string) $vehicle->resolved_layout);
        $type = strtoupper(trim((string) $vehicle->resolved_type));

        if ($layout === '4x2' && $type === 'LCV') {
            return [
                [
                    'name' => 'Front Steer',
                    'track' => 140,
                    'left' => [['num' => 1, 'code' => 'P1 FL', 'label' => 'P1 FL']],
                    'right' => [['num' => 2, 'code' => 'P2 FR', 'label' => 'P2 FR']],
                ],
                [
                    'name' => 'Rear Drive',
                    'track' => 145,
                    'left' => [['num' => 3, 'code' => 'P3 RL', 'label' => 'P3 RL']],
                    'right' => [['num' => 4, 'code' => 'P4 RR', 'label' => 'P4 RR']],
                ],
            ];
        }

        if ($layout === '4x2' || strcasecmp($layout, 'Coach') === 0) {
            return [
                [
                    'name' => 'Front Steer',
                    'track' => 150,
                    'left' => [['num' => 2, 'code' => 'P2 FL', 'label' => 'P2 FL']],
                    'right' => [['num' => 1, 'code' => 'P1 FR', 'label' => 'P1 FR']],
                ],
                [
                    'name' => 'Rear Drive',
                    'track' => 160,
                    'left' => [
                        ['num' => 3, 'code' => 'P3 RLO', 'label' => 'P3 RLO'],
                        ['num' => 4, 'code' => 'P4 RLI', 'label' => 'P4 RLI'],
                    ],
                    'right' => [
                        ['num' => 5, 'code' => 'P5 RRI', 'label' => 'P5 RRI'],
                        ['num' => 6, 'code' => 'P6 RRO', 'label' => 'P6 RRO'],
                    ],
                ],
            ];
        }

        if ($layout === '6x2') {
            return [
                [
                    'name' => 'Front Steer',
                    'track' => 150,
                    'left' => [['num' => 2, 'code' => 'P2 FL', 'label' => 'P2 FL']],
                    'right' => [['num' => 1, 'code' => 'P1 FR', 'label' => 'P1 FR']],
                ],
                [
                    'name' => 'Drive Axle',
                    'track' => 160,
                    'left' => [
                        ['num' => 3, 'code' => 'P3 DLO', 'label' => 'P3 DLO'],
                        ['num' => 4, 'code' => 'P4 DLI', 'label' => 'P4 DLI'],
                    ],
                    'right' => [
                        ['num' => 5, 'code' => 'P5 DRI', 'label' => 'P5 DRI'],
                        ['num' => 6, 'code' => 'P6 DRO', 'label' => 'P6 DRO'],
                    ],
                ],
                [
                    'name' => 'Rear Axle',
                    'track' => 150,
                    'left' => [
                        ['num' => 7, 'code' => 'P7 RLO', 'label' => 'P7 RLO'],
                        ['num' => 8, 'code' => 'P8 RLI', 'label' => 'P8 RLI'],
                    ],
                    'right' => [
                        ['num' => 9, 'code' => 'P9 RRI', 'label' => 'P9 RRI'],
                        ['num' => 10, 'code' => 'P10 RRO', 'label' => 'P10 RRO'],
                    ],
                ],
            ];
        }

        if ($layout === '8x2') {
            return [
                [
                    'name' => 'Front Steer 1',
                    'track' => 150,
                    'left' => [['num' => 2, 'code' => 'P2 FL1', 'label' => 'P2 FL1']],
                    'right' => [['num' => 1, 'code' => 'P1 FR1', 'label' => 'P1 FR1']],
                ],
                [
                    'name' => 'Front Steer 2',
                    'track' => 150,
                    'left' => [['num' => 4, 'code' => 'P4 FL2', 'label' => 'P4 FL2']],
                    'right' => [['num' => 3, 'code' => 'P3 FR2', 'label' => 'P3 FR2']],
                ],
                [
                    'name' => 'Drive Axle',
                    'track' => 160,
                    'left' => [
                        ['num' => 5, 'code' => 'P5 DLO', 'label' => 'P5 DLO'],
                        ['num' => 6, 'code' => 'P6 DLI', 'label' => 'P6 DLI'],
                    ],
                    'right' => [
                        ['num' => 7, 'code' => 'P7 DRI', 'label' => 'P7 DRI'],
                        ['num' => 8, 'code' => 'P8 DRO', 'label' => 'P8 DRO'],
                    ],
                ],
                [
                    'name' => 'Rear Axle',
                    'track' => 160,
                    'left' => [
                        ['num' => 9, 'code' => 'P9 RLO', 'label' => 'P9 RLO'],
                        ['num' => 10, 'code' => 'P10 RLI', 'label' => 'P10 RLI'],
                    ],
                    'right' => [
                        ['num' => 11, 'code' => 'P11 RRI', 'label' => 'P11 RRI'],
                        ['num' => 12, 'code' => 'P12 RRO', 'label' => 'P12 RRO'],
                    ],
                ],
                [
                    'name' => 'Tag Axle',
                    'track' => 150,
                    'left' => [['num' => 13, 'code' => 'P13 TL', 'label' => 'P13 TL']],
                    'right' => [['num' => 14, 'code' => 'P14 TR', 'label' => 'P14 TR']],
                ],
            ];
        }

        // Default 6x4 (12 tyres)
        return [
            [
                'name' => 'Front Steer',
                'track' => 150,
                'left' => [['num' => 2, 'code' => 'P2 FL', 'label' => 'P2 FL']],
                'right' => [['num' => 1, 'code' => 'P1 FR', 'label' => 'P1 FR']],
            ],
            [
                'name' => 'Drive Axle 1',
                'track' => 160,
                'left' => [
                    ['num' => 3, 'code' => 'P3 D1LO', 'label' => 'P3 D1LO'],
                    ['num' => 4, 'code' => 'P4 D1LI', 'label' => 'P4 D1LI'],
                ],
                'right' => [
                    ['num' => 5, 'code' => 'P5 D1RI', 'label' => 'P5 D1RI'],
                    ['num' => 6, 'code' => 'P6 D1RO', 'label' => 'P6 D1RO'],
                ],
            ],
            [
                'name' => 'Drive Axle 2',
                'track' => 160,
                'left' => [
                    ['num' => 7, 'code' => 'P7 D2LO', 'label' => 'P7 D2LO'],
                    ['num' => 8, 'code' => 'P8 D2LI', 'label' => 'P8 D2LI'],
                ],
                'right' => [
                    ['num' => 9, 'code' => 'P9 D2RI', 'label' => 'P9 D2RI'],
                    ['num' => 10, 'code' => 'P10 D2RO', 'label' => 'P10 D2RO'],
                ],
            ],
            [
                'name' => 'Tag Axle',
                'track' => 150,
                'left' => [['num' => 11, 'code' => 'P11 TL', 'label' => 'P11 TL']],
                'right' => [['num' => 12, 'code' => 'P12 TR', 'label' => 'P12 TR']],
            ],
        ];
    }

    /**
     * Submit (create or update) a vehicle tyre inspection, sync tyres, vehicle health, and generate alerts.
     */
    public function submit(array $data, User $user, ?Inspection $existing = null, array $uploadedImages = []): Inspection
    {
        $thresholds = SystemSetting::thresholds();
        $criticalRtd = (float) $thresholds['critical_rtd_mm'];
        $watchlistRtd = (float) $thresholds['watchlist_rtd_max_mm'];
        $minPsi = (int) $thresholds['min_psi'];
        $maxPsi = (int) $thresholds['max_psi'];

        return DB::transaction(function () use ($data, $user, $existing, $uploadedImages, $criticalRtd, $watchlistRtd, $minPsi, $maxPsi) {
            $vehicle = Vehicle::with(['fleet', 'tyres'])->findOrFail((int) $data['vehicle_id']);
            $itemsInput = $data['items'] ?? [];

            $criticalCount = 0;
            $rtdSum = 0.0;
            $itemCount = 0;

            $allObservations = $data['observations'] ?? [];
            $allRecommendations = $data['recommendations'] ?? [];
            $allWorkDone = $data['work_done'] ?? [];

            $preparedItems = [];

            foreach ($itemsInput as $index => $rawItem) {
                if (! isset($rawItem['rtd_mm']) && ! isset($rawItem['psi'])) {
                    continue;
                }

                $slotPosition = trim((string) ($rawItem['slot_position'] ?? ''));
                if ($slotPosition === '') {
                    continue;
                }

                $rtd = (float) ($rawItem['rtd_mm'] ?? 0);
                $psi = (int) ($rawItem['psi'] ?? 0);
                $damageType = $rawItem['damage_type'] ?? null;
                $itemObs = array_values(array_filter((array) ($rawItem['observations'] ?? [])));
                $itemRecs = array_values(array_filter((array) ($rawItem['recommendations'] ?? [])));
                $itemWork = array_values(array_filter((array) ($rawItem['work_done'] ?? [])));

                $allObservations = array_merge($allObservations, $itemObs);
                $allRecommendations = array_merge($allRecommendations, $itemRecs);
                $allWorkDone = array_merge($allWorkDone, $itemWork);

                $hasSidewall = strcasecmp((string) $damageType, 'Sidewall Damage') === 0
                    || in_array('Sidewall Damage', $itemObs, true);

                // Compute condition from thresholds (or respect explicit critical)
                $condition = $rawItem['condition'] ?? null;
                if (! in_array($condition, ['healthy', 'watch', 'critical'], true)) {
                    if ($rtd < $criticalRtd || $hasSidewall) {
                        $condition = 'critical';
                    } elseif ($rtd <= $watchlistRtd || ($psi > 0 && ($psi < $minPsi || $psi > $maxPsi))) {
                        $condition = 'watch';
                    } else {
                        $condition = 'healthy';
                    }
                }

                if ($condition === 'critical') {
                    $criticalCount++;
                }

                $rtdSum += $rtd;
                $itemCount++;

                // Match existing tyre on this vehicle by tyre_id or slot_position
                $tyre = $this->resolveMountedTyre($vehicle, $rawItem['tyre_id'] ?? null, $slotPosition);

                // Map issue_type enum ('alignment', 'rotation', 'pressure', 'sidewall', 'wear')
                $issueType = $this->resolveIssueType($damageType, $itemObs, $rtd, $psi, $criticalRtd, $minPsi, $maxPsi);

                // Handle uploaded tyre image
                $imagePath = $rawItem['existing_image_path'] ?? null;
                $file = $uploadedImages[$index] ?? $uploadedImages[$slotPosition] ?? null;
                if ($file instanceof UploadedFile && $file->isValid()) {
                    $imagePath = $file->store('inspections', 'public');
                }

                $preparedItems[] = [
                    'tyre' => $tyre,
                    'tyre_id' => $tyre?->id,
                    'slot_position' => $slotPosition,
                    'brand' => $rawItem['brand'] ?? $tyre?->brand,
                    'tyre_type' => $rawItem['tyre_type'] ?? ($tyre?->tyre_type ?? 'Original'),
                    'rtd_mm' => $rtd,
                    'psi' => $psi,
                    'condition' => $condition,
                    'issue_type' => $issueType,
                    'damage_type' => $damageType,
                    'image_path' => $imagePath,
                    'remarks' => $rawItem['remarks'] ?? null,
                    'observations' => $itemObs,
                    'recommendations' => $itemRecs,
                    'work_done' => $itemWork,
                    'has_sidewall' => $hasSidewall,
                ];
            }

            $avgRtd = $itemCount > 0 ? round($rtdSum / $itemCount, 2) : 0.0;
            $totalTyres = $itemCount > 0 ? $itemCount : (int) $vehicle->tyre_slots_count;

            $inspectionPayload = [
                'vehicle_id' => $vehicle->id,
                'fleet_id' => $vehicle->fleet_id,
                'fleet_name' => $data['fleet_name'] ?? $vehicle->fleet?->name,
                'inspector_id' => $existing?->inspector_id ?? $user->id,
                'inspector_name' => $data['inspector_name'] ?? $user->name,
                'driver_name' => $data['driver_name'] ?? $vehicle->driver_name,
                'odometer_km' => (int) ($data['odometer_km'] ?? $vehicle->odometer_km),
                'speed_kmh' => $data['speed_kmh'] ?? null,
                'location' => $data['location'] ?? ($vehicle->branch ?: $vehicle->fleet?->branch_city),
                'inspection_date' => $data['inspection_date'],
                'inspection_time' => $data['inspection_time'] ?? now()->format('h:i A'),
                'total_tyres' => $totalTyres,
                'critical_count' => $criticalCount,
                'avg_rtd_mm' => $avgRtd,
                'recommended_psi' => (int) ($data['recommended_psi'] ?? 100),
                'status' => $existing && $existing->status === 'approved' ? 'approved' : ($data['status'] ?? 'done'),
                'notes' => $data['notes'] ?? null,
                'work_done' => array_values(array_unique($allWorkDone)),
                'observations_summary' => array_values(array_unique($allObservations)),
                'recommendations_summary' => array_values(array_unique($allRecommendations)),
            ];

            if ($existing) {
                $existing->update($inspectionPayload);
                $existing->items()->delete();
                $inspection = $existing;
            } else {
                $inspection = Inspection::create($inspectionPayload);
            }

            foreach ($preparedItems as $item) {
                InspectionItem::create([
                    'inspection_id' => $inspection->id,
                    'tyre_id' => $item['tyre_id'],
                    'slot_position' => $item['slot_position'],
                    'brand' => $item['brand'],
                    'tyre_type' => $item['tyre_type'],
                    'rtd_mm' => $item['rtd_mm'],
                    'psi' => $item['psi'],
                    'condition' => $item['condition'],
                    'issue_type' => $item['issue_type'],
                    'damage_type' => $item['damage_type'],
                    'image_path' => $item['image_path'],
                    'remarks' => $item['remarks'],
                    'observations' => $item['observations'],
                    'recommendations' => $item['recommendations'],
                    'work_done' => $item['work_done'],
                ]);

                // 2. Sync each inspected tyre in tyres table
                if ($item['tyre'] instanceof Tyre) {
                    $item['tyre']->update([
                        'current_rtd_mm' => $item['rtd_mm'],
                        'current_psi' => $item['psi'],
                        'brand' => $item['brand'] ?: $item['tyre']->brand,
                        'tyre_type' => $item['tyre_type'] ?: $item['tyre']->tyre_type,
                    ]);
                }

                // 4. Auto-generate Active alerts for critical RTD, PSI violations, or Sidewall Damage
                $this->syncAlertsForItem($vehicle, $item, $criticalRtd, $minPsi, $maxPsi);
            }

            // 3. Update vehicle odometer_km, last_inspection_at, inspection_status = done, and recalculate health_score
            $vehicle->update([
                'odometer_km' => (int) ($data['odometer_km'] ?? $vehicle->odometer_km),
                'driver_name' => $data['driver_name'] ?? $vehicle->driver_name,
                'last_inspection_at' => now(),
                'inspection_status' => 'done',
            ]);

            $syncedVehicle = $this->healthService->syncVehicle($vehicle->refresh());
            $inspection->update(['overall_score' => $syncedVehicle->health_score]);

            return $inspection->load(['vehicle', 'fleet', 'inspector', 'items.tyre']);
        });
    }

    public function approve(Inspection $inspection, User $user): Inspection
    {
        $inspection->update([
            'status' => 'approved',
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);

        return $inspection->refresh();
    }

    private function resolveMountedTyre(Vehicle $vehicle, mixed $tyreId, string $slotPosition): ?Tyre
    {
        if ($tyreId) {
            return $vehicle->tyres->firstWhere('id', (int) $tyreId) ?? Tyre::find((int) $tyreId);
        }

        // Exact match or prefix match (e.g. 'P1' matches 'P1 FL')
        $exact = $vehicle->tyres->first(fn ($t) => strcasecmp((string) $t->slot_position, $slotPosition) === 0);
        if ($exact) {
            return $exact;
        }

        if (preg_match('/^P?(\d+)/i', $slotPosition, $m)) {
            $numPrefix = 'P'.$m[1];

            return $vehicle->tyres->first(function ($t) use ($numPrefix) {
                $tp = strtoupper(trim((string) $t->slot_position));

                return $tp === $numPrefix || str_starts_with($tp, $numPrefix.' ');
            });
        }

        return null;
    }

    private function resolveIssueType(
        ?string $damageType,
        array $observations,
        float $rtd,
        int $psi,
        float $criticalRtd,
        int $minPsi,
        int $maxPsi
    ): ?string {
        $text = strtolower((string) $damageType.' '.implode(' ', $observations));

        if (str_contains($text, 'sidewall')) {
            return 'sidewall';
        }
        if (str_contains($text, 'alignment')) {
            return 'alignment';
        }
        if (str_contains($text, 'rotat')) {
            return 'rotation';
        }
        if (str_contains($text, 'pressure') || ($psi > 0 && ($psi < $minPsi || $psi > $maxPsi))) {
            return 'pressure';
        }
        if ($rtd < $criticalRtd || str_contains($text, 'wear') || str_contains($text, 'puncture')) {
            return 'wear';
        }

        return null;
    }

    private function syncAlertsForItem(Vehicle $vehicle, array $item, float $criticalRtd, int $minPsi, int $maxPsi): void
    {
        $slot = $item['slot_position'];
        $rtd = (float) $item['rtd_mm'];
        $psi = (int) $item['psi'];

        if ($rtd < $criticalRtd) {
            $this->upsertActiveAlert($vehicle, $item['tyre_id'], $slot, [
                'title' => "{$vehicle->registration_no} — Tyre {$slot}",
                'message' => "Critical tread depth {$rtd}mm (below {$criticalRtd}mm threshold). Immediate replacement required.",
                'category' => 'rtd_critical',
                'severity' => 'critical',
            ]);
        }

        if ($psi > 0 && ($psi < $minPsi || $psi > $maxPsi)) {
            $label = $psi < $minPsi ? 'Low pressure' : 'Over-inflation';
            $this->upsertActiveAlert($vehicle, $item['tyre_id'], $slot, [
                'title' => "{$vehicle->registration_no} — Tyre {$slot}",
                'message' => "{$label} detected ({$psi} PSI; allowed {$minPsi}–{$maxPsi} PSI).",
                'category' => 'pressure',
                'severity' => 'warning',
            ]);
        }

        if ($item['has_sidewall']) {
            $this->upsertActiveAlert($vehicle, $item['tyre_id'], $slot, [
                'title' => "{$vehicle->registration_no} — Tyre {$slot}",
                'message' => 'Sidewall damage reported during inspection. Safety check required.',
                'category' => 'sidewall',
                'severity' => 'critical',
            ]);
        }
    }

    private function upsertActiveAlert(Vehicle $vehicle, ?int $tyreId, string $slot, array $attributes): void
    {
        $existing = Alert::query()
            ->where('vehicle_id', $vehicle->id)
            ->where('slot_position', $slot)
            ->where('category', $attributes['category'])
            ->where('is_resolved', false)
            ->first();

        if ($existing) {
            $existing->update([
                'tyre_id' => $tyreId ?? $existing->tyre_id,
                'title' => $attributes['title'],
                'message' => $attributes['message'],
                'severity' => $attributes['severity'],
            ]);

            return;
        }

        Alert::create([
            'fleet_id' => $vehicle->fleet_id,
            'vehicle_id' => $vehicle->id,
            'tyre_id' => $tyreId,
            'slot_position' => $slot,
            'title' => $attributes['title'],
            'message' => $attributes['message'],
            'category' => $attributes['category'],
            'alert_category' => 'problem_rectification',
            'severity' => $attributes['severity'],
            'is_resolved' => false,
            'rectification_status' => 'Open',
        ]);
    }
}
