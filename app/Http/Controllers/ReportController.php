<?php

namespace App\Http\Controllers;

use App\Models\Fleet;
use App\Models\Inspection;
use App\Models\InspectionItem;
use App\Models\MaintenanceHistory;
use App\Models\SystemSetting;
use App\Models\Tyre;
use App\Models\TyreCostLog;
use App\Models\User;
use App\Services\DataScopeService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public const TABS = [
        'daily' => 'Daily Inspections',
        'weekly' => 'Weekly Tyre Status Report',
        'monthly' => 'Monthly KPI',
        'brand' => 'Brand Performance',
        'retread' => 'Retread Ratio',
        'cost' => 'Cost Savings',
    ];

    public function __construct(private readonly DataScopeService $scope) {}

    public function index(Request $request): View
    {
        $context = $this->buildReportContext($request);

        return view('modules.reports', $context);
    }

    public function exportPdf(Request $request): View
    {
        $context = $this->buildReportContext($request);
        $context['company'] = SystemSetting::companyProfile();

        return view('modules.reports-print', $context);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $context = $this->buildReportContext($request);
        $tab = $context['activeTab'];
        $dateStr = $context['selectedDate']->format('Y-m-d');
        $filename = "ats-report-{$tab}-{$dateStr}.csv";

        return response()->streamDownload(function () use ($context, $tab): void {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for Excel compatibility
            fwrite($out, "\xEF\xBB\xBF");

            $data = $context['reportData'];

            match ($tab) {
                'daily' => $this->writeDailyCsv($out, $data),
                'weekly' => $this->writeWeeklyCsv($out, $data),
                'monthly' => $this->writeMonthlyCsv($out, $data),
                'brand' => $this->writeBrandCsv($out, $data),
                'retread' => $this->writeRetreadCsv($out, $data),
                'cost' => $this->writeCostCsv($out, $data),
            };

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReportContext(Request $request): array
    {
        $user = $request->user();
        $activeTab = (string) $request->query('tab', 'daily');
        if (! array_key_exists($activeTab, self::TABS)) {
            $activeTab = 'daily';
        }

        $fleets = $this->scope->scopeFleets(Fleet::query(), $user)->orderBy('name')->get();
        $requestedFleetId = $request->query('fleet_id');
        $selectedFleetId = null;

        if ($requestedFleetId !== null && $requestedFleetId !== '') {
            $candidateId = (int) $requestedFleetId;
            if ($fleets->contains('id', $candidateId)) {
                $selectedFleetId = $candidateId;
            }
        }

        $selectedDate = $this->resolveSelectedDate($request, $user, $selectedFleetId);
        $thresholds = SystemSetting::thresholds();

        $reportData = match ($activeTab) {
            'daily' => $this->dailyData($user, $selectedDate, $selectedFleetId, $thresholds),
            'weekly' => $this->weeklyData($user, $selectedDate, $selectedFleetId, $thresholds),
            'monthly' => $this->monthlyData($user, $selectedDate, $selectedFleetId, $thresholds),
            'brand' => $this->brandData($user, $selectedDate, $selectedFleetId, $thresholds),
            'retread' => $this->retreadData($user, $selectedFleetId),
            'cost' => $this->costData($user, $selectedDate, $selectedFleetId),
        };

        return [
            'tabs' => self::TABS,
            'activeTab' => $activeTab,
            'fleets' => $fleets,
            'selectedFleetId' => $selectedFleetId,
            'selectedDate' => $selectedDate,
            'thresholds' => $thresholds,
            'reportData' => $reportData,
        ];
    }

    private function resolveSelectedDate(Request $request, User $user, ?int $fleetId): Carbon
    {
        $raw = trim((string) $request->query('date', ''));
        if ($raw !== '') {
            try {
                return Carbon::parse($raw)->startOfDay();
            } catch (\Throwable) {
                // Fall through to default date resolution
            }
        }

        $today = Carbon::today();
        $hasToday = $this->scope->scopeByFleet(Inspection::query(), $user)
            ->when($fleetId, fn ($q) => $q->where('fleet_id', $fleetId))
            ->whereDate('inspection_date', $today)
            ->exists();

        if ($hasToday) {
            return $today;
        }

        $latest = $this->scope->scopeByFleet(Inspection::query(), $user)
            ->when($fleetId, fn ($q) => $q->where('fleet_id', $fleetId))
            ->max('inspection_date');

        return $latest ? Carbon::parse($latest)->startOfDay() : $today;
    }

    /**
     * @param  array<string, mixed>  $thresholds
     * @return array<string, mixed>
     */
    private function dailyData(User $user, Carbon $date, ?int $fleetId, array $thresholds): array
    {
        $minPsi = (int) $thresholds['min_psi'];
        $maxPsi = (int) $thresholds['max_psi'];
        $criticalRtd = (float) $thresholds['critical_rtd_mm'];

        $inspections = $this->scope->scopeByFleet(Inspection::query(), $user)
            ->with(['vehicle', 'fleet', 'inspector', 'items.tyre'])
            ->when($fleetId, fn ($q) => $q->where('fleet_id', $fleetId))
            ->whereDate('inspection_date', $date)
            ->orderByDesc('id')
            ->get();

        $allItems = $inspections->flatMap(function (Inspection $insp) {
            return $insp->items->map(function (InspectionItem $item) use ($insp) {
                $item->setRelation('inspection', $insp);

                return $item;
            });
        });

        $vehiclesInspected = $inspections->pluck('vehicle_id')->unique()->count();
        $tyresChecked = $allItems->count() > 0
            ? $allItems->count()
            : (int) $inspections->sum('total_tyres');

        $criticalFound = $allItems->filter(function (InspectionItem $item) use ($criticalRtd) {
            return $item->condition === 'critical' || (float) $item->rtd_mm < $criticalRtd;
        })->count();

        $pressureIssues = $allItems->filter(function (InspectionItem $item) use ($minPsi, $maxPsi) {
            return $item->psi > 0 && ($item->psi < $minPsi || $item->psi > $maxPsi);
        })->count();

        $avgRtd = $allItems->count() > 0
            ? round((float) $allItems->avg('rtd_mm'), 1)
            : round((float) ($inspections->avg('avg_rtd_mm') ?? 0), 1);

        $vehicleRows = $inspections->map(function (Inspection $insp) use ($minPsi, $maxPsi, $criticalRtd) {
            $items = $insp->items;
            $highPsi = $items->where('psi', '>', $maxPsi)->count();
            $lowPsi = $items->filter(fn (InspectionItem $i) => $i->psi > 0 && $i->psi < $minPsi)->count();
            $alignWear = $items->contains(fn (InspectionItem $i) => in_array($i->issue_type, ['alignment', 'wear'], true) || str_contains(strtolower((string) $i->damage_type), 'align'));
            $sidewall = $items->contains(fn (InspectionItem $i) => $i->issue_type === 'sidewall' || str_contains(strtolower((string) $i->damage_type), 'sidewall'));
            $critCount = $items->count() > 0
                ? $items->filter(fn (InspectionItem $i) => $i->condition === 'critical' || (float) $i->rtd_mm < $criticalRtd)->count()
                : (int) $insp->critical_count;

            return [
                'vehicle_no' => $insp->vehicle?->registration_no ?? '—',
                'fleet' => $insp->fleet_name ?: ($insp->fleet?->name ?? '—'),
                'driver' => $insp->driver_name ?: ($insp->vehicle?->driver_name ?? '—'),
                'inspector' => $insp->inspector_name ?: ($insp->inspector?->name ?? '—'),
                'tyres' => $items->count() > 0 ? $items->count() : (int) $insp->total_tyres,
                'avg_rtd' => round((float) ($items->count() > 0 ? $items->avg('rtd_mm') : $insp->avg_rtd_mm), 1),
                'critical' => $critCount,
                'high_psi' => $highPsi,
                'low_psi' => $lowPsi,
                'align_wear' => $alignWear ? 'Yes' : 'No',
                'sidewall' => $sidewall ? 'Yes' : 'No',
                'status' => $insp->approved_at ? 'approved' : $insp->status,
            ];
        });

        $tyreRows = $allItems->map(function (InspectionItem $item) {
            $recs = is_array($item->recommendations) ? implode(', ', $item->recommendations) : ($item->recommendations ?: '');
            $works = is_array($item->work_done) ? implode(', ', $item->work_done) : ($item->work_done ?: '');

            return [
                'vehicle_no' => $item->inspection?->vehicle?->registration_no ?? '—',
                'position' => $item->slot_position,
                'brand' => $item->brand ?: ($item->tyre?->brand ?? '—'),
                'type' => $item->tyre_type ?: ($item->tyre?->tyre_type ?? 'Original'),
                'rtd_mm' => round((float) $item->rtd_mm, 1),
                'psi' => (int) $item->psi,
                'condition' => $item->condition,
                'damage' => $item->damage_type ?: ($item->issue_type ? ucfirst($item->issue_type) : 'None'),
                'recommendation' => $recs !== '' ? $recs : ($item->condition === 'critical' ? 'Remove Wornout' : ($item->condition === 'watch' ? 'Monitor / Rotate' : 'OK')),
                'work_done' => $works !== '' ? $works : '—',
            ];
        });

        return [
            'kpis' => [
                'vehicles_inspected' => $vehiclesInspected,
                'tyres_checked' => $tyresChecked,
                'critical_found' => $criticalFound,
                'pressure_issues' => $pressureIssues,
                'avg_rtd' => $avgRtd,
            ],
            'vehicleRows' => $vehicleRows,
            'tyreRows' => $tyreRows,
        ];
    }

    /**
     * @param  array<string, mixed>  $thresholds
     * @return array<string, mixed>
     */
    private function weeklyData(User $user, Carbon $date, ?int $fleetId, array $thresholds): array
    {
        $weekStart = $date->copy()->startOfWeek();
        $weekEnd = $date->copy()->endOfWeek();
        $criticalRtd = (float) $thresholds['critical_rtd_mm'];

        $inspections = $this->scope->scopeByFleet(Inspection::query(), $user)
            ->with(['vehicle', 'fleet', 'inspector', 'items.tyre'])
            ->when($fleetId, fn ($q) => $q->where('fleet_id', $fleetId))
            ->whereBetween('inspection_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->orderBy('inspection_date')
            ->get();

        $uniqueVehicles = $inspections->pluck('vehicle_id')->unique()->count();

        $allItems = $inspections->flatMap(function (Inspection $insp) {
            return $insp->items->map(function (InspectionItem $item) use ($insp) {
                $item->setRelation('inspection', $insp);

                return $item;
            });
        });

        $criticalItems = $allItems->filter(fn (InspectionItem $i) => $i->condition === 'critical' || (float) $i->rtd_mm < $criticalRtd);
        $watchlistItems = $allItems->filter(fn (InspectionItem $i) => $i->condition === 'watch' || ((float) $i->rtd_mm >= $criticalRtd && (float) $i->rtd_mm <= (float) $thresholds['watchlist_rtd_max_mm']));

        $replacements = $this->scope->scopeByFleet(MaintenanceHistory::query(), $user)
            ->when($fleetId, fn ($q) => $q->where('fleet_id', $fleetId))
            ->where('task_type', 'replacement')
            ->whereBetween('performed_at', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->get();

        $replacedTyreIds = $replacements->pluck('tyre_id')->filter()->all();
        $replacedVehicleIds = $replacements->pluck('vehicle_id')->filter()->all();

        $replacementRows = $criticalItems->map(function (InspectionItem $item) use ($replacedTyreIds, $replacedVehicleIds) {
            $insp = $item->inspection;
            $isReplaced = ($item->tyre_id && in_array($item->tyre_id, $replacedTyreIds, true))
                || ($insp?->vehicle_id && in_array($insp->vehicle_id, $replacedVehicleIds, true));

            return [
                'vehicle_no' => $insp?->vehicle?->registration_no ?? '—',
                'fleet' => $insp?->fleet_name ?: ($insp?->fleet?->name ?? '—'),
                'position' => $item->slot_position,
                'brand' => $item->brand ?: ($item->tyre?->brand ?? '—'),
                'type' => $item->tyre_type ?: ($item->tyre?->tyre_type ?? 'Original'),
                'rtd_mm' => round((float) $item->rtd_mm, 1),
                'psi' => (int) $item->psi,
                'defect' => $item->damage_type ?: ($item->issue_type ? ucfirst($item->issue_type) : 'Worn'),
                'flagged_on' => $insp?->inspection_date?->format('d M') ?? '—',
                'status' => $isReplaced ? 'replaced' : 'pending',
            ];
        })->values();

        $coverageRows = $inspections->groupBy(fn (Inspection $i) => $i->inspection_date?->format('Y-m-d'))
            ->map(function (Collection $dayInspections, string $dateKey) {
                $parsed = Carbon::parse($dateKey);
                $inspectors = $dayInspections->map(fn (Inspection $i) => $i->inspector_name ?: ($i->inspector?->name ?? ''))
                    ->filter()->unique()->implode(', ');

                return [
                    'date' => $parsed->format('d M Y'),
                    'day' => $parsed->format('l'),
                    'vehicles' => $dayInspections->pluck('vehicle_id')->unique()->count(),
                    'tyres' => (int) $dayInspections->sum(fn (Inspection $i) => $i->items->count() > 0 ? $i->items->count() : $i->total_tyres),
                    'critical' => (int) $dayInspections->sum('critical_count'),
                    'inspector' => $inspectors !== '' ? $inspectors : '—',
                ];
            })->values();

        return [
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'kpis' => [
                'unique_vehicles' => $uniqueVehicles,
                'needing_replacement' => $criticalItems->count(),
                'watchlist_tyres' => $watchlistItems->count(),
                'replacements_done' => $replacements->count(),
            ],
            'replacementRows' => $replacementRows,
            'coverageRows' => $coverageRows,
        ];
    }

    /**
     * @param  array<string, mixed>  $thresholds
     * @return array<string, mixed>
     */
    private function monthlyData(User $user, Carbon $date, ?int $fleetId, array $thresholds): array
    {
        $monthStart = $date->copy()->startOfMonth();
        $monthEnd = $date->copy()->endOfMonth();
        $criticalRtd = (float) $thresholds['critical_rtd_mm'];
        $watchlistRtd = (float) $thresholds['watchlist_rtd_max_mm'];
        $minPsi = (int) $thresholds['min_psi'];
        $maxPsi = (int) $thresholds['max_psi'];

        $inspections = $this->scope->scopeByFleet(Inspection::query(), $user)
            ->with(['vehicle', 'items'])
            ->when($fleetId, fn ($q) => $q->where('fleet_id', $fleetId))
            ->whereBetween('inspection_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get();

        $allItems = $inspections->flatMap(function (Inspection $insp) {
            return $insp->items->map(function (InspectionItem $item) use ($insp) {
                $item->setRelation('inspection', $insp);

                return $item;
            });
        });

        $totalItems = $allItems->count();
        $replacementsCount = $this->scope->scopeByFleet(MaintenanceHistory::query(), $user)
            ->when($fleetId, fn ($q) => $q->where('fleet_id', $fleetId))
            ->where('task_type', 'replacement')
            ->whereBetween('performed_at', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->count();

        $criticalCount = $allItems->filter(fn (InspectionItem $i) => (float) $i->rtd_mm < $criticalRtd)->count();
        $watchlistCount = $allItems->filter(fn (InspectionItem $i) => (float) $i->rtd_mm >= $criticalRtd && (float) $i->rtd_mm <= $watchlistRtd)->count();
        $healthyCount = max(0, $totalItems - $criticalCount - $watchlistCount);

        $pct = fn (int $n): float => $totalItems > 0 ? round(($n / $totalItems) * 100, 1) : 0.0;

        $rtdBreakdown = [
            [
                'range' => "< {$criticalRtd}mm",
                'category' => 'Critical',
                'count' => $criticalCount,
                'percent' => $pct($criticalCount),
                'action' => 'Immediate replacement',
            ],
            [
                'range' => "{$criticalRtd} – {$watchlistRtd}mm",
                'category' => 'Watchlist',
                'count' => $watchlistCount,
                'percent' => $pct($watchlistCount),
                'action' => 'Monitor closely',
            ],
            [
                'range' => "> {$watchlistRtd}mm",
                'category' => 'Healthy',
                'count' => $healthyCount,
                'percent' => $pct($healthyCount),
                'action' => 'Normal operation',
            ],
        ];

        $highPsiItems = $allItems->filter(fn (InspectionItem $i) => $i->psi > $maxPsi);
        $lowPsiItems = $allItems->filter(fn (InspectionItem $i) => $i->psi > 0 && $i->psi < $minPsi);

        $topVehicleFor = function (Collection $items): string {
            if ($items->isEmpty()) {
                return '—';
            }

            return (string) $items
                ->groupBy(fn (InspectionItem $i) => $i->inspection?->vehicle?->registration_no ?? '—')
                ->sortByDesc(fn (Collection $g) => $g->count())
                ->keys()
                ->first();
        };

        $pressureBreakdown = [
            [
                'issue' => "High Pressure (>{$maxPsi} PSI)",
                'count' => $highPsiItems->count(),
                'percent' => $pct($highPsiItems->count()),
                'top_vehicle' => $topVehicleFor($highPsiItems),
            ],
            [
                'issue' => "Low Pressure (<{$minPsi} PSI)",
                'count' => $lowPsiItems->count(),
                'percent' => $pct($lowPsiItems->count()),
                'top_vehicle' => $topVehicleFor($lowPsiItems),
            ],
        ];

        // 6-month trend ending at selectedDate's month
        $trendRows = [];
        for ($i = 0; $i < 6; $i++) {
            $mStart = $monthStart->copy()->subMonths($i)->startOfMonth();
            $mEnd = $mStart->copy()->endOfMonth();

            $mInspections = $this->scope->scopeByFleet(Inspection::query(), $user)
                ->with('items')
                ->when($fleetId, fn ($q) => $q->where('fleet_id', $fleetId))
                ->whereBetween('inspection_date', [$mStart->toDateString(), $mEnd->toDateString()])
                ->get();

            $mItems = $mInspections->flatMap->items;
            $mReplacements = $this->scope->scopeByFleet(MaintenanceHistory::query(), $user)
                ->when($fleetId, fn ($q) => $q->where('fleet_id', $fleetId))
                ->where('task_type', 'replacement')
                ->whereBetween('performed_at', [$mStart->toDateString(), $mEnd->toDateString()])
                ->count();

            $mPressureIssues = $mItems->filter(fn (InspectionItem $it) => $it->psi > 0 && ($it->psi < $minPsi || $it->psi > $maxPsi))->count();
            $mAvgRtd = $mItems->count() > 0
                ? round((float) $mItems->avg('rtd_mm'), 1)
                : round((float) ($mInspections->avg('avg_rtd_mm') ?? 0), 1);

            $trendRows[] = [
                'month' => $mStart->format('M Y'),
                'days_visited' => $mInspections->pluck('inspection_date')->map->format('Y-m-d')->unique()->count(),
                'vehicles' => $mInspections->count(),
                'tyres' => $mItems->count() > 0 ? $mItems->count() : (int) $mInspections->sum('total_tyres'),
                'critical' => $mItems->count() > 0
                    ? $mItems->filter(fn (InspectionItem $it) => (float) $it->rtd_mm < $criticalRtd)->count()
                    : (int) $mInspections->sum('critical_count'),
                'replacements' => $mReplacements,
                'avg_rtd' => $mAvgRtd,
                'pressure_issues' => $mPressureIssues,
            ];
        }

        return [
            'monthLabel' => $monthStart->format('F Y'),
            'kpis' => [
                'days_visited' => $inspections->pluck('inspection_date')->map->format('Y-m-d')->unique()->count(),
                'vehicles_checked' => $inspections->count(),
                'unique_vehicles' => $inspections->pluck('vehicle_id')->unique()->count(),
                'tyres_inspected' => $totalItems > 0 ? $totalItems : (int) $inspections->sum('total_tyres'),
                'replacements' => $replacementsCount,
                'fleet_avg_rtd' => $totalItems > 0 ? round((float) $allItems->avg('rtd_mm'), 1) : round((float) ($inspections->avg('avg_rtd_mm') ?? 0), 1),
            ],
            'rtdBreakdown' => $rtdBreakdown,
            'pressureBreakdown' => $pressureBreakdown,
            'trendRows' => $trendRows,
        ];
    }

    /**
     * @param  array<string, mixed>  $thresholds
     * @return array<string, mixed>
     */
    private function brandData(User $user, Carbon $date, ?int $fleetId, array $thresholds): array
    {
        $criticalRtd = (float) $thresholds['critical_rtd_mm'];
        $watchlistRtd = (float) $thresholds['watchlist_rtd_max_mm'];
        $minPsi = (int) $thresholds['min_psi'];
        $maxPsi = (int) $thresholds['max_psi'];

        $tyres = $this->scope->scopeByFleet(Tyre::query(), $user)
            ->when($fleetId, fn ($q) => $q->where('fleet_id', $fleetId))
            ->get();

        $replacementTyreIds = $this->scope->scopeByFleet(MaintenanceHistory::query(), $user)
            ->when($fleetId, fn ($q) => $q->where('fleet_id', $fleetId))
            ->where('task_type', 'replacement')
            ->whereNotNull('tyre_id')
            ->pluck('tyre_id')
            ->all();

        $items = InspectionItem::query()
            ->with('tyre')
            ->whereHas('inspection', function ($q) use ($user, $fleetId, $date) {
                $this->scope->scopeByFleet($q, $user)
                    ->when($fleetId, fn ($sq) => $sq->where('fleet_id', $fleetId))
                    ->whereDate('inspection_date', '<=', $date->toDateString());
            })
            ->get();

        $brandSummaries = $tyres->groupBy('brand')->map(function (Collection $group, string $brand) use ($criticalRtd, $watchlistRtd, $replacementTyreIds) {
            $total = $group->count();
            $retread = $group->filter(fn (Tyre $t) => strtolower((string) $t->tyre_type) === 'retread' || $t->lifecycle_stage === 'retread')->count();
            $original = $total - $retread;
            $avgRtd = round((float) $group->avg('current_rtd_mm'), 1);
            $critical = $group->filter(fn (Tyre $t) => (float) $t->current_rtd_mm < $criticalRtd)->count();
            $watchlist = $group->filter(fn (Tyre $t) => (float) $t->current_rtd_mm >= $criticalRtd && (float) $t->current_rtd_mm <= $watchlistRtd)->count();
            $replacements = $group->filter(fn (Tyre $t) => in_array($t->id, $replacementTyreIds, true) || $t->lifecycle_stage === 'scrap')->count();
            $avgLife = (int) round((float) $group->avg('total_km_run'));

            $critRatio = $total > 0 ? ($critical / $total) : 0;
            if ($avgRtd >= $watchlistRtd && $critRatio < 0.10) {
                $performance = 'Excellent';
            } elseif ($avgRtd < $criticalRtd || $critRatio >= 0.25) {
                $performance = 'Poor';
            } else {
                $performance = 'Average';
            }

            return [
                'brand' => $brand,
                'total' => $total,
                'original' => $original,
                'retread' => $retread,
                'avg_rtd' => $avgRtd,
                'critical' => $critical,
                'watchlist' => $watchlist,
                'replacements' => $replacements,
                'avg_life_km' => $avgLife,
                'performance' => $performance,
            ];
        })->sortByDesc('total')->values();

        $itemsByBrand = $items->groupBy(fn (InspectionItem $i) => $i->brand ?: ($i->tyre?->brand ?? 'Unknown'));

        $wearPatterns = $brandSummaries->map(function (array $row) use ($itemsByBrand) {
            $bItems = $itemsByBrand->get($row['brand'], collect());

            return [
                'brand' => $row['brand'],
                'alignment_wear' => $bItems->filter(fn (InspectionItem $i) => $i->issue_type === 'alignment' || str_contains(strtolower((string) $i->damage_type), 'align'))->count(),
                'uneven_wear' => $bItems->filter(fn (InspectionItem $i) => $i->issue_type === 'wear' || str_contains(strtolower((string) $i->damage_type), 'uneven'))->count(),
                'dual_mismatch' => $bItems->filter(fn (InspectionItem $i) => $i->issue_type === 'rotation' || str_contains(strtolower((string) $i->damage_type), 'dual'))->count(),
                'sidewall' => $bItems->filter(fn (InspectionItem $i) => $i->issue_type === 'sidewall' || str_contains(strtolower((string) $i->damage_type), 'sidewall'))->count(),
            ];
        })->values();

        $psiCompliance = $tyres->groupBy('brand')->map(function (Collection $group, string $brand) use ($minPsi, $maxPsi) {
            $total = $group->count();
            $high = $group->filter(fn (Tyre $t) => $t->current_psi > $maxPsi)->count();
            $low = $group->filter(fn (Tyre $t) => $t->current_psi > 0 && $t->current_psi < $minPsi)->count();
            $compliant = max(0, $total - $high - $low);

            return [
                'brand' => $brand,
                'total' => $total,
                'high_psi' => $high,
                'low_psi' => $low,
                'compliance_pct' => $total > 0 ? round(($compliant / $total) * 100, 1) : 100.0,
            ];
        })->sortByDesc('total')->values();

        $totals = [
            'total' => $brandSummaries->sum('total'),
            'original' => $brandSummaries->sum('original'),
            'retread' => $brandSummaries->sum('retread'),
            'avg_rtd' => $tyres->count() > 0 ? round((float) $tyres->avg('current_rtd_mm'), 1) : 0.0,
            'critical' => $brandSummaries->sum('critical'),
            'watchlist' => $brandSummaries->sum('watchlist'),
            'replacements' => $brandSummaries->sum('replacements'),
        ];

        return [
            'brandSummaries' => $brandSummaries,
            'totals' => $totals,
            'wearPatterns' => $wearPatterns,
            'psiCompliance' => $psiCompliance,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function retreadData(User $user, ?int $fleetId): array
    {
        $tyres = $this->scope->scopeByFleet(Tyre::query(), $user)
            ->with('fleet')
            ->when($fleetId, fn ($q) => $q->where('fleet_id', $fleetId))
            ->get();

        $total = $tyres->count();
        $retreadCount = $tyres->filter(fn (Tyre $t) => strtolower((string) $t->tyre_type) === 'retread' || $t->lifecycle_stage === 'retread')->count();
        $originalCount = $total - $retreadCount;
        $ratioPct = $total > 0 ? round(($retreadCount / $total) * 100, 1) : 0.0;

        $fleetBreakdown = $tyres->groupBy('fleet_id')->map(function (Collection $group) {
            $first = $group->first();
            $tot = $group->count();
            $ret = $group->filter(fn (Tyre $t) => strtolower((string) $t->tyre_type) === 'retread' || $t->lifecycle_stage === 'retread')->count();
            $awaiting = $group->where('lifecycle_stage', 'awaiting_retread')->count();
            $scrap = $group->where('lifecycle_stage', 'scrap')->count();

            return [
                'fleet' => $first?->fleet?->name ?? 'Unassigned',
                'branch' => $first?->fleet?->branch_city ?? '—',
                'total' => $tot,
                'original' => $tot - $ret,
                'retread' => $ret,
                'awaiting_retread' => $awaiting,
                'scrap' => $scrap,
                'ratio_pct' => $tot > 0 ? round(($ret / $tot) * 100, 1) : 0.0,
            ];
        })->values();

        $brandBreakdown = $tyres->groupBy('brand')->map(function (Collection $group, string $brand) {
            $tot = $group->count();
            $ret = $group->filter(fn (Tyre $t) => strtolower((string) $t->tyre_type) === 'retread' || $t->lifecycle_stage === 'retread')->count();

            return [
                'brand' => $brand,
                'total' => $tot,
                'original' => $tot - $ret,
                'retread' => $ret,
                'ratio_pct' => $tot > 0 ? round(($ret / $tot) * 100, 1) : 0.0,
                'avg_km' => (int) round((float) $group->avg('total_km_run')),
            ];
        })->sortByDesc('total')->values();

        return [
            'kpis' => [
                'total_tyres' => $total,
                'original_count' => $originalCount,
                'retread_count' => $retreadCount,
                'retread_ratio_pct' => $ratioPct,
            ],
            'fleetBreakdown' => $fleetBreakdown,
            'brandBreakdown' => $brandBreakdown,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function costData(User $user, Carbon $date, ?int $fleetId): array
    {
        $logs = $this->scope->scopeByFleet(TyreCostLog::query(), $user)
            ->with(['fleet', 'vehicle'])
            ->when($fleetId, fn ($q) => $q->where('fleet_id', $fleetId))
            ->whereDate('logged_at', '<=', $date->toDateString())
            ->orderByDesc('logged_at')
            ->get();

        $totalSpend = (float) $logs->where('cost_type', '!=', 'scrap_recovery')->sum('amount');
        $retreadSavings = (float) $logs->sum('savings_amount');
        $totalKm = (int) $logs->sum('km_covered');
        $avgCostPerKm = $totalKm > 0 ? round($totalSpend / $totalKm, 2) : 0.0;
        $scrapRecovery = (float) $logs->where('cost_type', 'scrap_recovery')->sum('amount');

        $monthlyRows = $logs->groupBy(fn (TyreCostLog $l) => $l->logged_at?->format('Y-m') ?? 'unknown')
            ->map(function (Collection $group, string $ym) {
                $label = $ym !== 'unknown' ? Carbon::createFromFormat('Y-m', $ym)->format('M Y') : '—';
                $purchase = (float) $group->where('cost_type', 'purchase')->sum('amount');
                $retread = (float) $group->where('cost_type', 'retread')->sum('amount');
                $repairAlign = (float) $group->whereIn('cost_type', ['repair', 'alignment'])->sum('amount');
                $spend = $purchase + $retread + $repairAlign;
                $savings = (float) $group->sum('savings_amount');
                $scrap = (float) $group->where('cost_type', 'scrap_recovery')->sum('amount');
                $km = (int) $group->sum('km_covered');

                return [
                    'month' => $label,
                    'purchase' => $purchase,
                    'retread' => $retread,
                    'repair_align' => $repairAlign,
                    'total_spend' => $spend,
                    'retread_savings' => $savings,
                    'scrap_recovery' => $scrap,
                    'km_covered' => $km,
                    'cost_per_km' => $km > 0 ? round($spend / $km, 2) : 0.0,
                ];
            })->values();

        return [
            'kpis' => [
                'total_spend' => $totalSpend,
                'retread_savings' => $retreadSavings,
                'avg_cost_per_km' => $avgCostPerKm,
                'scrap_recovery' => $scrapRecovery,
            ],
            'monthlyRows' => $monthlyRows,
            'recentLogs' => $logs->take(15),
        ];
    }

    private function writeDailyCsv($out, array $data): void
    {
        fputcsv($out, ['Vehicles Inspected', 'Tyres Checked', 'Critical Found', 'Pressure Issues', 'Avg RTD (mm)']);
        fputcsv($out, array_values($data['kpis']));
        fputcsv($out, []);
        fputcsv($out, ['Vehicle No.', 'Fleet', 'Driver', 'Inspector', 'Tyres', 'Avg RTD', 'Critical', 'High PSI', 'Low PSI', 'Align Wear', 'Sidewall', 'Status']);
        foreach ($data['vehicleRows'] as $r) {
            fputcsv($out, array_values($r));
        }
        fputcsv($out, []);
        fputcsv($out, ['Vehicle No.', 'Position', 'Brand', 'Type', 'RTD (mm)', 'PSI', 'Condition', 'Damage', 'Recommendation', 'Work Done']);
        foreach ($data['tyreRows'] as $r) {
            fputcsv($out, array_values($r));
        }
    }

    private function writeWeeklyCsv($out, array $data): void
    {
        fputcsv($out, ['Unique Vehicles', 'Tyres Needing Replacement', 'Watchlist Tyres', 'Replacements Done']);
        fputcsv($out, array_values($data['kpis']));
        fputcsv($out, []);
        fputcsv($out, ['Vehicle No.', 'Fleet', 'Position', 'Brand', 'Type', 'RTD (mm)', 'PSI', 'Defect', 'Flagged On', 'Status']);
        foreach ($data['replacementRows'] as $r) {
            fputcsv($out, array_values($r));
        }
        fputcsv($out, []);
        fputcsv($out, ['Date', 'Day', 'Vehicles', 'Tyres', 'Critical', 'Inspector']);
        foreach ($data['coverageRows'] as $r) {
            fputcsv($out, array_values($r));
        }
    }

    private function writeMonthlyCsv($out, array $data): void
    {
        fputcsv($out, ['Days Visited', 'Vehicles Checked', 'Unique Vehicles', 'Tyres Inspected', 'Replacements', 'Fleet Avg RTD']);
        fputcsv($out, array_values($data['kpis']));
        fputcsv($out, []);
        fputcsv($out, ['RTD Range', 'Category', 'Count', '%', 'Action']);
        foreach ($data['rtdBreakdown'] as $r) {
            fputcsv($out, array_values($r));
        }
        fputcsv($out, []);
        fputcsv($out, ['Issue Type', 'Count', '% of Fleet', 'Top Vehicle']);
        foreach ($data['pressureBreakdown'] as $r) {
            fputcsv($out, array_values($r));
        }
        fputcsv($out, []);
        fputcsv($out, ['Month', 'Days Visited', 'Vehicles', 'Tyres', 'Critical', 'Replacements', 'Avg RTD', 'Pressure Issues']);
        foreach ($data['trendRows'] as $r) {
            fputcsv($out, array_values($r));
        }
    }

    private function writeBrandCsv($out, array $data): void
    {
        fputcsv($out, ['Brand', 'Total Tyres', 'Original', 'Retread', 'Avg RTD (mm)', 'Critical', 'Watchlist', 'Replacements', 'Avg Life (km)', 'Performance']);
        foreach ($data['brandSummaries'] as $r) {
            fputcsv($out, array_values($r));
        }
        fputcsv($out, []);
        fputcsv($out, ['Brand', 'Alignment Wear', 'Uneven Wear', 'Dual Mismatch', 'Sidewall']);
        foreach ($data['wearPatterns'] as $r) {
            fputcsv($out, array_values($r));
        }
        fputcsv($out, []);
        fputcsv($out, ['Brand', 'Total', 'High PSI', 'Low PSI', 'Compliance %']);
        foreach ($data['psiCompliance'] as $r) {
            fputcsv($out, array_values($r));
        }
    }

    private function writeRetreadCsv($out, array $data): void
    {
        fputcsv($out, ['Total Fleet Tyres', 'Original Count', 'Retread Count', 'Retread Ratio %']);
        fputcsv($out, array_values($data['kpis']));
        fputcsv($out, []);
        fputcsv($out, ['Fleet', 'Branch', 'Total Tyres', 'Original', 'Retread', 'Awaiting Retread', 'Scrap', 'Retread Ratio %']);
        foreach ($data['fleetBreakdown'] as $r) {
            fputcsv($out, array_values($r));
        }
        fputcsv($out, []);
        fputcsv($out, ['Brand', 'Total Tyres', 'Original', 'Retread', 'Retread Ratio %', 'Avg KM Run']);
        foreach ($data['brandBreakdown'] as $r) {
            fputcsv($out, array_values($r));
        }
    }

    private function writeCostCsv($out, array $data): void
    {
        fputcsv($out, ['Total Tyre Spend', 'Retread Savings', 'Avg Cost Per KM', 'Scrap Recovery']);
        fputcsv($out, array_values($data['kpis']));
        fputcsv($out, []);
        fputcsv($out, ['Month', 'Purchase', 'Retread', 'Repair & Align', 'Total Spend', 'Retread Savings', 'Scrap Recovery', 'KM Covered', 'Cost / KM']);
        foreach ($data['monthlyRows'] as $r) {
            fputcsv($out, array_values($r));
        }
    }
}
