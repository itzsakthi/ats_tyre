<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Fleet;
use App\Models\Inspection;
use App\Models\InspectionItem;
use App\Models\SystemSetting;
use App\Models\Tmc;
use App\Models\Tyre;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\DataScopeService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DataScopeService $scope) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $thresholds = SystemSetting::thresholds();

        $filters = [
            'tmc_id' => $isAdmin ? $request->integer('tmc_id') ?: null : null,
            'fleet_id' => $isAdmin ? $request->integer('fleet_id') ?: null : null,
            'location' => trim((string) $request->input('location', '')) ?: null,
            'vehicle_type' => trim((string) $request->input('vehicle_type', '')) ?: null,
            'route' => trim((string) $request->input('route', '')) ?: null,
            'axle_layout' => trim((string) $request->input('axle_layout', '')) ?: null,
        ];

        $scoped = $this->buildScopedQueries($user, $filters);

        $latestInspectionDate = (clone $scoped['inspections'])
            ->max('inspection_date');

        $statusAsOn = Carbon::today()->format('d/m/Y');
        $lastVisit = $latestInspectionDate
            ? Carbon::parse($latestInspectionDate)->format('d/m/Y')
            : 'N/A';

        $months = $this->buildMonthWindows();
        $charts = $this->buildAllCharts($scoped, $months, $thresholds);

        if ($request->wantsJson() || $request->ajax()) {
            $fleetsForTmc = [];
            if ($isAdmin) {
                $fleetQuery = Fleet::query()->orderBy('name');
                if ($filters['tmc_id']) {
                    $fleetQuery->where('tmc_id', $filters['tmc_id']);
                }
                $fleetsForTmc = $fleetQuery->get(['id', 'name', 'tmc_id']);
            }

            return response()->json([
                'statusAsOn' => $statusAsOn,
                'lastVisit' => $lastVisit,
                'charts' => $charts,
                'fleets' => $fleetsForTmc,
            ]);
        }

        $filterOptions = $this->buildFilterOptions($user, $isAdmin, $filters['tmc_id']);

        return view('dashboard.index', [
            'isAdmin' => $isAdmin,
            'dashboardTitle' => $isAdmin ? 'Admin Dashboard' : 'Customer Dashboard',
            'statusAsOn' => $statusAsOn,
            'lastVisit' => $lastVisit,
            'filterOptions' => $filterOptions,
            'activeFilters' => $filters,
            'charts' => $charts,
        ]);
    }

    /**
     * Build the 3-month rolling window ending at the current month.
     *
     * @return array<int, array{start: Carbon, end: Carbon, label: string, mtdLabel: string}>
     */
    private function buildMonthWindows(): array
    {
        $windows = [];
        for ($i = 2; $i >= 0; $i--) {
            $start = Carbon::now()->startOfMonth()->subMonths($i);
            $end = (clone $start)->endOfMonth();
            $short = $start->format("M'y");

            $windows[] = [
                'start' => $start,
                'end' => $end,
                'label' => $short,
                'mtdLabel' => $i === 0 ? $short.'-MTD' : $short,
            ];
        }

        return $windows;
    }

    /**
     * Build scoped and filtered Eloquent queries for vehicles, tyres, inspections, and alerts.
     *
     * @param  array<string, mixed>  $filters
     * @return array{vehicles: Builder, tyres: Builder, inspections: Builder, alerts: Builder, vehicleCount: int}
     */
    private function buildScopedQueries(User $user, array $filters): array
    {
        $vehiclesQuery = $this->scope->scopeByFleet(Vehicle::query(), $user);
        $tyresQuery = $this->scope->scopeByFleet(Tyre::query(), $user);
        $inspectionsQuery = $this->scope->scopeByFleet(Inspection::query(), $user);
        $alertsQuery = $this->scope->scopeByFleet(Alert::query(), $user);

        if ($filters['tmc_id']) {
            $tmcFleetIds = Fleet::where('tmc_id', $filters['tmc_id'])->pluck('id')->all();
            $applyTmc = static function (Builder $query) use ($tmcFleetIds): void {
                if ($tmcFleetIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('fleet_id', $tmcFleetIds);
                }
            };
            $applyTmc($vehiclesQuery);
            $applyTmc($tyresQuery);
            $applyTmc($inspectionsQuery);
            $applyTmc($alertsQuery);
        }

        if ($filters['fleet_id']) {
            $vehiclesQuery->where('fleet_id', $filters['fleet_id']);
            $tyresQuery->where('fleet_id', $filters['fleet_id']);
            $inspectionsQuery->where('fleet_id', $filters['fleet_id']);
            $alertsQuery->where('fleet_id', $filters['fleet_id']);
        }

        $hasVehicleFilter = false;

        if ($filters['location']) {
            $hasVehicleFilter = true;
            $loc = $filters['location'];
            $vehiclesQuery->where(function (Builder $q) use ($loc): void {
                $q->where('inspection_location', $loc)->orWhere('branch', $loc);
            });
        }

        if ($filters['vehicle_type']) {
            $hasVehicleFilter = true;
            $vehiclesQuery->where('vehicle_type', $filters['vehicle_type']);
        }

        if ($filters['route']) {
            $hasVehicleFilter = true;
            $vehiclesQuery->where('route', $filters['route']);
        }

        if ($filters['axle_layout']) {
            $hasVehicleFilter = true;
            $vehiclesQuery->where('axle_layout', $filters['axle_layout']);
        }

        $vehicleCount = (clone $vehiclesQuery)->count();

        if ($hasVehicleFilter) {
            $filteredVehicleIds = (clone $vehiclesQuery)->pluck('id')->all();
            $applyVehicleFilter = static function (Builder $query) use ($filteredVehicleIds): void {
                if ($filteredVehicleIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('vehicle_id', $filteredVehicleIds);
                }
            };
            $applyVehicleFilter($tyresQuery);
            $applyVehicleFilter($inspectionsQuery);
            $applyVehicleFilter($alertsQuery);
        }

        return [
            'vehicles' => $vehiclesQuery,
            'tyres' => $tyresQuery,
            'inspections' => $inspectionsQuery,
            'alerts' => $alertsQuery,
            'vehicleCount' => $vehicleCount,
        ];
    }

    /**
     * Build dropdown options for the 6 dashboard filters.
     *
     * @return array<string, mixed>
     */
    private function buildFilterOptions(User $user, bool $isAdmin, ?int $tmcId): array
    {
        $baseVehicles = $this->scope->scopeByFleet(Vehicle::query(), $user);

        $tmcs = $isAdmin ? Tmc::query()->orderBy('name')->get(['id', 'name']) : collect();
        $fleets = collect();
        if ($isAdmin) {
            $fleetQuery = Fleet::query()->orderBy('name');
            if ($tmcId) {
                $fleetQuery->where('tmc_id', $tmcId);
            }
            $fleets = $fleetQuery->get(['id', 'name', 'tmc_id']);
        }

        $locations = (clone $baseVehicles)
            ->whereNotNull('inspection_location')
            ->where('inspection_location', '!=', '')
            ->distinct()
            ->orderBy('inspection_location')
            ->pluck('inspection_location')
            ->values();

        $vehicleTypes = (clone $baseVehicles)
            ->whereNotNull('vehicle_type')
            ->where('vehicle_type', '!=', '')
            ->distinct()
            ->orderBy('vehicle_type')
            ->pluck('vehicle_type')
            ->values();

        $routes = (clone $baseVehicles)
            ->whereNotNull('route')
            ->where('route', '!=', '')
            ->distinct()
            ->orderBy('route')
            ->pluck('route')
            ->values();

        $axleLayouts = (clone $baseVehicles)
            ->whereNotNull('axle_layout')
            ->where('axle_layout', '!=', '')
            ->distinct()
            ->orderBy('axle_layout')
            ->pluck('axle_layout')
            ->values();

        return [
            'tmcs' => $tmcs,
            'fleets' => $fleets,
            'locations' => $locations,
            'vehicleTypes' => $vehicleTypes,
            'routes' => $routes,
            'axleLayouts' => $axleLayouts,
        ];
    }

    /**
     * Compute all 12 dashboard chart datasets from live MySQL queries.
     *
     * @param  array{vehicles: Builder, tyres: Builder, inspections: Builder, alerts: Builder, vehicleCount: int}  $scoped
     * @param  array<int, array{start: Carbon, end: Carbon, label: string, mtdLabel: string}>  $months
     * @param  array<string, mixed>  $thresholds
     * @return array<string, mixed>
     */
    private function buildAllCharts(array $scoped, array $months, array $thresholds): array
    {
        $monthLabels = array_column($months, 'label');
        $mtdLabels = array_column($months, 'mtdLabel');

        // Row 1: Monthly Activity Charts
        $atsVisitValues = [];
        $totalVehicleCheckedValues = [];
        $uniqueChecked = [];
        $uniqueNotChecked = [];
        $tyresCheckedValues = [];

        foreach ($months as $m) {
            $monthInspections = (clone $scoped['inspections'])
                ->whereBetween('inspection_date', [$m['start']->toDateString(), $m['end']->toDateString()]);

            $atsVisitValues[] = (clone $monthInspections)->count();
            $totalVehicleCheckedValues[] = (clone $monthInspections)->whereNotNull('vehicle_id')->count();

            $checkedCount = (clone $monthInspections)->distinct('vehicle_id')->count('vehicle_id');
            $uniqueChecked[] = $checkedCount;
            $uniqueNotChecked[] = max(0, $scoped['vehicleCount'] - $checkedCount);

            $tyresCheckedValues[] = (int) (clone $monthInspections)->sum('total_tyres');
        }

        // Last 3 months combined unique vehicle check
        $threeMonthStart = $months[0]['start']->toDateString();
        $threeMonthEnd = $months[2]['end']->toDateString();
        $last3Checked = (clone $scoped['inspections'])
            ->whereBetween('inspection_date', [$threeMonthStart, $threeMonthEnd])
            ->distinct('vehicle_id')
            ->count('vehicle_id');
        $last3NotChecked = max(0, $scoped['vehicleCount'] - $last3Checked);

        // Row 2: Health & Inventory Charts
        $rtdBuckets = $this->computeRtdBuckets(clone $scoped['tyres']);
        $retreadRatio = $this->computeRetreadRatio(clone $scoped['inspections'], $months);
        $brandRatio = $this->computeBrandRatio(clone $scoped['inspections'], $months);
        $tyreStock = $this->computeTyreStock(clone $scoped['tyres']);

        // Row 3: Pressure, Tyre Life & Rectification Charts
        $inflationPressure = $this->computeInflationPressure(clone $scoped['inspections'], $months, $thresholds);
        $tyreLifeCompleted = $this->computeTyreLifeCompleted(clone $scoped['tyres']);
        $tyreLifeProjection = $this->computeTyreLifeProjection(clone $scoped['tyres'], $thresholds);
        $problemVsRectification = $this->computeProblemVsRectification(
            clone $scoped['inspections'],
            clone $scoped['alerts'],
            $months
        );

        return [
            'atsVisit' => [
                'labels' => $monthLabels,
                'values' => $atsVisitValues,
            ],
            'totalVehicleChecked' => [
                'labels' => $monthLabels,
                'values' => $totalVehicleCheckedValues,
            ],
            'uniqueVehicleCheck' => [
                'labels' => [...$mtdLabels, 'Last 3 month'],
                'checked' => [...$uniqueChecked, $last3Checked],
                'notChecked' => [...$uniqueNotChecked, $last3NotChecked],
            ],
            'tyresChecked' => [
                'labels' => $monthLabels,
                'values' => $tyresCheckedValues,
            ],
            'remainingTreadDepth' => $rtdBuckets,
            'retreadRatio' => [
                'labels' => $monthLabels,
                ...$retreadRatio,
            ],
            'tyreBrandRatio' => [
                'labels' => $monthLabels,
                ...$brandRatio,
            ],
            'tyreStock' => $tyreStock,
            'inflationPressure' => [
                'labels' => $mtdLabels,
                ...$inflationPressure,
            ],
            'tyreLifeCompleted' => $tyreLifeCompleted,
            'tyreLifeProjection' => $tyreLifeProjection,
            'problemVsRectification' => [
                'labels' => $monthLabels,
                ...$problemVsRectification,
            ],
        ];
    }

    /**
     * @return array{labels: array<int, string>, values: array<int, int>}
     */
    private function computeRtdBuckets(Builder $tyresQuery): array
    {
        $row = $tyresQuery->selectRaw('
            SUM(CASE WHEN current_rtd_mm <= 2 THEN 1 ELSE 0 END) as lte_2,
            SUM(CASE WHEN current_rtd_mm > 2 AND current_rtd_mm <= 5 THEN 1 ELSE 0 END) as bt_3_5,
            SUM(CASE WHEN current_rtd_mm > 5 AND current_rtd_mm <= 10 THEN 1 ELSE 0 END) as bt_5_10,
            SUM(CASE WHEN current_rtd_mm > 10 THEN 1 ELSE 0 END) as gt_10
        ')->first();

        return [
            'labels' => ['<= 2 mm', '3-5 mm', '5-10 mm', '> 10 mm'],
            'values' => [
                (int) ($row->lte_2 ?? 0),
                (int) ($row->bt_3_5 ?? 0),
                (int) ($row->bt_5_10 ?? 0),
                (int) ($row->gt_10 ?? 0),
            ],
        ];
    }

    /**
     * @param  array<int, array{start: Carbon, end: Carbon, label: string, mtdLabel: string}>  $months
     * @return array{new: array<int, int>, retread: array<int, int>}
     */
    private function computeRetreadRatio(Builder $inspectionsQuery, array $months): array
    {
        $newCounts = [];
        $retreadCounts = [];

        foreach ($months as $m) {
            $inspectionIds = (clone $inspectionsQuery)
                ->whereBetween('inspection_date', [$m['start']->toDateString(), $m['end']->toDateString()])
                ->pluck('id');

            if ($inspectionIds->isEmpty()) {
                $newCounts[] = 0;
                $retreadCounts[] = 0;

                continue;
            }

            $row = InspectionItem::query()
                ->leftJoin('tyres', 'tyres.id', '=', 'inspection_items.tyre_id')
                ->whereIn('inspection_items.inspection_id', $inspectionIds)
                ->selectRaw("
                    SUM(CASE WHEN LOWER(COALESCE(NULLIF(inspection_items.tyre_type, ''), tyres.tyre_type, 'Original')) = 'retread' THEN 1 ELSE 0 END) as retread_count,
                    SUM(CASE WHEN LOWER(COALESCE(NULLIF(inspection_items.tyre_type, ''), tyres.tyre_type, 'Original')) != 'retread' THEN 1 ELSE 0 END) as new_count
                ")
                ->first();

            $newCounts[] = (int) ($row->new_count ?? 0);
            $retreadCounts[] = (int) ($row->retread_count ?? 0);
        }

        return [
            'new' => $newCounts,
            'retread' => $retreadCounts,
        ];
    }

    /**
     * @param  array<int, array{start: Carbon, end: Carbon, label: string, mtdLabel: string}>  $months
     * @return array{AP: array<int, int>, BS: array<int, int>, MI: array<int, int>, MRF: array<int, int>}
     */
    private function computeBrandRatio(Builder $inspectionsQuery, array $months): array
    {
        $ap = [];
        $bs = [];
        $mi = [];
        $mrf = [];

        foreach ($months as $m) {
            $inspectionIds = (clone $inspectionsQuery)
                ->whereBetween('inspection_date', [$m['start']->toDateString(), $m['end']->toDateString()])
                ->pluck('id');

            if ($inspectionIds->isEmpty()) {
                $ap[] = 0;
                $bs[] = 0;
                $mi[] = 0;
                $mrf[] = 0;

                continue;
            }

            $row = InspectionItem::query()
                ->leftJoin('tyres', 'tyres.id', '=', 'inspection_items.tyre_id')
                ->whereIn('inspection_items.inspection_id', $inspectionIds)
                ->selectRaw("
                    SUM(CASE WHEN UPPER(COALESCE(NULLIF(inspection_items.brand, ''), tyres.brand, '')) IN ('APOLLO', 'AP') THEN 1 ELSE 0 END) as ap_count,
                    SUM(CASE WHEN UPPER(COALESCE(NULLIF(inspection_items.brand, ''), tyres.brand, '')) IN ('BRIDGESTONE', 'BS') THEN 1 ELSE 0 END) as bs_count,
                    SUM(CASE WHEN UPPER(COALESCE(NULLIF(inspection_items.brand, ''), tyres.brand, '')) IN ('MICHELIN', 'MI') THEN 1 ELSE 0 END) as mi_count,
                    SUM(CASE WHEN UPPER(COALESCE(NULLIF(inspection_items.brand, ''), tyres.brand, '')) = 'MRF' THEN 1 ELSE 0 END) as mrf_count
                ")
                ->first();

            $ap[] = (int) ($row->ap_count ?? 0);
            $bs[] = (int) ($row->bs_count ?? 0);
            $mi[] = (int) ($row->mi_count ?? 0);
            $mrf[] = (int) ($row->mrf_count ?? 0);
        }

        return [
            'AP' => $ap,
            'BS' => $bs,
            'MI' => $mi,
            'MRF' => $mrf,
        ];
    }

    /**
     * @return array{labels: array<int, string>, values: array<int, int>}
     */
    private function computeTyreStock(Builder $tyresQuery): array
    {
        $categories = [
            'New',
            'Retread',
            'Worn Out-Good casing',
            'Damaged-Repairable',
            'Scrap',
        ];

        $counts = $tyresQuery
            ->selectRaw('stock_category, COUNT(*) as total')
            ->groupBy('stock_category')
            ->pluck('total', 'stock_category');

        $values = [];
        foreach ($categories as $category) {
            $values[] = (int) ($counts[$category] ?? 0);
        }

        return [
            'labels' => $categories,
            'values' => $values,
        ];
    }

    /**
     * @param  array<int, array{start: Carbon, end: Carbon, label: string, mtdLabel: string}>  $months
     * @param  array<string, mixed>  $thresholds
     * @return array{correct: array<int, float>, low: array<int, float>, high: array<int, float>}
     */
    private function computeInflationPressure(Builder $inspectionsQuery, array $months, array $thresholds): array
    {
        $minPsi = (int) ($thresholds['min_psi'] ?? 80);
        $maxPsi = (int) ($thresholds['max_psi'] ?? 100);

        $correct = [];
        $low = [];
        $high = [];

        foreach ($months as $m) {
            $inspectionIds = (clone $inspectionsQuery)
                ->whereBetween('inspection_date', [$m['start']->toDateString(), $m['end']->toDateString()])
                ->pluck('id');

            if ($inspectionIds->isEmpty()) {
                $correct[] = 0;
                $low[] = 0;
                $high[] = 0;

                continue;
            }

            $row = InspectionItem::query()
                ->whereIn('inspection_id', $inspectionIds)
                ->whereNotNull('psi')
                ->where('psi', '>', 0)
                ->selectRaw('
                    COUNT(*) as total,
                    SUM(CASE WHEN psi < ? THEN 1 ELSE 0 END) as low_count,
                    SUM(CASE WHEN psi > ? THEN 1 ELSE 0 END) as high_count,
                    SUM(CASE WHEN psi >= ? AND psi <= ? THEN 1 ELSE 0 END) as correct_count
                ', [$minPsi, $maxPsi, $minPsi, $maxPsi])
                ->first();

            $total = (int) ($row->total ?? 0);
            if ($total <= 0) {
                $correct[] = 0;
                $low[] = 0;
                $high[] = 0;

                continue;
            }

            $lowPct = round(((int) $row->low_count / $total) * 100);
            $highPct = round(((int) $row->high_count / $total) * 100);
            $correctPct = max(0, 100 - $lowPct - $highPct);

            $correct[] = $correctPct;
            $low[] = $lowPct;
            $high[] = $highPct;
        }

        return [
            'correct' => $correct,
            'low' => $low,
            'high' => $high,
        ];
    }

    /**
     * @return array{brands: array<int, string>, retread: array<int, float>, new: array<int, float>}
     */
    private function computeTyreLifeCompleted(Builder $tyresQuery): array
    {
        $brandMap = [
            'MRF' => ['MRF'],
            'MI' => ['Michelin', 'MI'],
            'BS' => ['Bridgestone', 'BS'],
            'AP' => ['Apollo', 'AP'],
        ];

        $retread = [];
        $new = [];

        foreach ($brandMap as $aliases) {
            $avgNew = (clone $tyresQuery)
                ->whereIn('brand', $aliases)
                ->whereIn('tyre_type', ['Original', 'New'])
                ->where('total_km_run', '>', 0)
                ->avg('total_km_run');

            $avgRetread = (clone $tyresQuery)
                ->whereIn('brand', $aliases)
                ->where('tyre_type', 'Retread')
                ->where('total_km_run', '>', 0)
                ->avg('total_km_run');

            $new[] = $avgNew ? round((float) $avgNew / 100000, 2) : 0.0;
            $retread[] = $avgRetread ? round((float) $avgRetread / 100000, 2) : 0.0;
        }

        return [
            'brands' => array_keys($brandMap),
            'retread' => $retread,
            'new' => $new,
        ];
    }

    /**
     * @param  array<string, mixed>  $thresholds
     * @return array{brands: array<int, string>, retread: array<int, float>, new: array<int, float>}
     */
    private function computeTyreLifeProjection(Builder $tyresQuery, array $thresholds): array
    {
        $criticalRtd = (float) ($thresholds['critical_rtd_mm'] ?? 3.0);
        $brandMap = [
            'MRF' => ['MRF'],
            'MI' => ['Michelin', 'MI'],
            'BS' => ['Bridgestone', 'BS'],
            'AP' => ['Apollo', 'AP'],
        ];

        $retread = [];
        $new = [];

        foreach ($brandMap as $aliases) {
            $tyres = (clone $tyresQuery)
                ->whereIn('brand', $aliases)
                ->where('total_km_run', '>', 0)
                ->get(['tyre_type', 'total_km_run', 'initial_rtd_mm', 'current_rtd_mm']);

            $newSum = 0.0;
            $newCount = 0;
            $retreadSum = 0.0;
            $retreadCount = 0;

            foreach ($tyres as $tyre) {
                $initial = (float) ($tyre->initial_rtd_mm ?: 16.0);
                $current = (float) ($tyre->current_rtd_mm ?: $criticalRtd);
                $km = (float) $tyre->total_km_run;

                $worn = max(0.5, $initial - $current);
                $usable = max(1.0, $initial - $criticalRtd);
                $projectedKm = min($km * ($usable / $worn), $km * 2.5);

                if (strtolower((string) $tyre->tyre_type) === 'retread') {
                    $retreadSum += $projectedKm;
                    $retreadCount++;
                } else {
                    $newSum += $projectedKm;
                    $newCount++;
                }
            }

            $new[] = $newCount > 0 ? round(($newSum / $newCount) / 100000, 2) : 0.0;
            $retread[] = $retreadCount > 0 ? round(($retreadSum / $retreadCount) / 100000, 2) : 0.0;
        }

        return [
            'brands' => array_keys($brandMap),
            'retread' => $retread,
            'new' => $new,
        ];
    }

    /**
     * @param  array<int, array{start: Carbon, end: Carbon, label: string, mtdLabel: string}>  $months
     * @return array<string, array<string, array<int, int>>>
     */
    private function computeProblemVsRectification(Builder $inspectionsQuery, Builder $alertsQuery, array $months): array
    {
        $problem = [
            'inflation' => [],
            'wear' => [],
            'damages' => [],
            'vehicleParts' => [],
        ];
        $notRectified = [
            'inflation' => [],
            'wear' => [],
            'damages' => [],
            'vehicleParts' => [],
        ];

        foreach ($months as $m) {
            $startDate = $m['start']->toDateString();
            $endDate = $m['end']->toDateString();

            $inspectionIds = (clone $inspectionsQuery)
                ->whereBetween('inspection_date', [$startDate, $endDate])
                ->pluck('id');

            $pInf = 0;
            $pWear = 0;
            $pDmg = 0;
            $pParts = 0;
            $nrInf = 0;
            $nrWear = 0;
            $nrDmg = 0;
            $nrParts = 0;

            if ($inspectionIds->isNotEmpty()) {
                $itemRow = InspectionItem::query()
                    ->whereIn('inspection_id', $inspectionIds)
                    ->where(function (Builder $q): void {
                        $q->whereNotNull('issue_type')->orWhereNotNull('damage_type');
                    })
                    ->selectRaw("
                        SUM(CASE WHEN LOWER(COALESCE(issue_type, '')) = 'pressure' THEN 1 ELSE 0 END) as p_inf,
                        SUM(CASE WHEN LOWER(COALESCE(issue_type, '')) = 'pressure' AND COALESCE(rectification_status, 'Open') != 'Rectified' THEN 1 ELSE 0 END) as nr_inf,
                        SUM(CASE WHEN LOWER(COALESCE(issue_type, '')) IN ('wear', 'rtd_critical') THEN 1 ELSE 0 END) as p_wear,
                        SUM(CASE WHEN LOWER(COALESCE(issue_type, '')) IN ('wear', 'rtd_critical') AND COALESCE(rectification_status, 'Open') != 'Rectified' THEN 1 ELSE 0 END) as nr_wear,
                        SUM(CASE WHEN LOWER(COALESCE(issue_type, '')) IN ('sidewall', 'damage', 'cut', 'puncture') OR damage_type IS NOT NULL THEN 1 ELSE 0 END) as p_dmg,
                        SUM(CASE WHEN (LOWER(COALESCE(issue_type, '')) IN ('sidewall', 'damage', 'cut', 'puncture') OR damage_type IS NOT NULL) AND COALESCE(rectification_status, 'Open') != 'Rectified' THEN 1 ELSE 0 END) as nr_dmg,
                        SUM(CASE WHEN LOWER(COALESCE(issue_type, '')) IN ('alignment', 'rotation', 'mechanical', 'vehicle_parts') THEN 1 ELSE 0 END) as p_parts,
                        SUM(CASE WHEN LOWER(COALESCE(issue_type, '')) IN ('alignment', 'rotation', 'mechanical', 'vehicle_parts') AND COALESCE(rectification_status, 'Open') != 'Rectified' THEN 1 ELSE 0 END) as nr_parts
                    ")
                    ->first();

                $pInf += (int) ($itemRow->p_inf ?? 0);
                $nrInf += (int) ($itemRow->nr_inf ?? 0);
                $pWear += (int) ($itemRow->p_wear ?? 0);
                $nrWear += (int) ($itemRow->nr_wear ?? 0);
                $pDmg += (int) ($itemRow->p_dmg ?? 0);
                $nrDmg += (int) ($itemRow->nr_dmg ?? 0);
                $pParts += (int) ($itemRow->p_parts ?? 0);
                $nrParts += (int) ($itemRow->nr_parts ?? 0);
            }

            $alertRow = (clone $alertsQuery)
                ->whereBetween('created_at', [$m['start']->startOfDay(), $m['end']->endOfDay()])
                ->selectRaw("
                    SUM(CASE WHEN LOWER(COALESCE(category, '')) = 'pressure' THEN 1 ELSE 0 END) as p_inf,
                    SUM(CASE WHEN LOWER(COALESCE(category, '')) = 'pressure' AND is_resolved = 0 AND COALESCE(rectification_status, 'Open') != 'Rectified' THEN 1 ELSE 0 END) as nr_inf,
                    SUM(CASE WHEN LOWER(COALESCE(category, '')) IN ('rtd_critical', 'wear', 'replacement', 'retread') THEN 1 ELSE 0 END) as p_wear,
                    SUM(CASE WHEN LOWER(COALESCE(category, '')) IN ('rtd_critical', 'wear', 'replacement', 'retread') AND is_resolved = 0 AND COALESCE(rectification_status, 'Open') != 'Rectified' THEN 1 ELSE 0 END) as nr_wear,
                    SUM(CASE WHEN LOWER(COALESCE(category, '')) IN ('sidewall', 'damage') THEN 1 ELSE 0 END) as p_dmg,
                    SUM(CASE WHEN LOWER(COALESCE(category, '')) IN ('sidewall', 'damage') AND is_resolved = 0 AND COALESCE(rectification_status, 'Open') != 'Rectified' THEN 1 ELSE 0 END) as nr_dmg,
                    SUM(CASE WHEN LOWER(COALESCE(category, '')) IN ('alignment', 'rotation', 'mechanical', 'vehicle_parts') THEN 1 ELSE 0 END) as p_parts,
                    SUM(CASE WHEN LOWER(COALESCE(category, '')) IN ('alignment', 'rotation', 'mechanical', 'vehicle_parts') AND is_resolved = 0 AND COALESCE(rectification_status, 'Open') != 'Rectified' THEN 1 ELSE 0 END) as nr_parts
                ")
                ->first();

            $problem['inflation'][] = $pInf + (int) ($alertRow->p_inf ?? 0);
            $notRectified['inflation'][] = $nrInf + (int) ($alertRow->nr_inf ?? 0);
            $problem['wear'][] = $pWear + (int) ($alertRow->p_wear ?? 0);
            $notRectified['wear'][] = $nrWear + (int) ($alertRow->nr_wear ?? 0);
            $problem['damages'][] = $pDmg + (int) ($alertRow->p_dmg ?? 0);
            $notRectified['damages'][] = $nrDmg + (int) ($alertRow->nr_dmg ?? 0);
            $problem['vehicleParts'][] = $pParts + (int) ($alertRow->p_parts ?? 0);
            $notRectified['vehicleParts'][] = $nrParts + (int) ($alertRow->nr_parts ?? 0);
        }

        return [
            'problem' => $problem,
            'notRectified' => $notRectified,
        ];
    }
}
