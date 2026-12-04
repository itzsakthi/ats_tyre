<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Inspection;
use App\Models\InspectionItem;
use App\Models\SystemSetting;
use App\Models\Tyre;
use App\Models\TyreCostLog;
use App\Models\Vehicle;
use App\Services\DataScopeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DataScopeService $scope) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $thresholds = SystemSetting::thresholds();

        $vehiclesQuery = $this->scope->scopeByFleet(Vehicle::query(), $user);
        $tyresQuery = $this->scope->scopeByFleet(Tyre::query(), $user);
        $inspectionsQuery = $this->scope->scopeByFleet(Inspection::query(), $user);
        $alertsQuery = $this->scope->scopeByFleet(Alert::query(), $user);
        $costLogsQuery = $this->scope->scopeByFleet(TyreCostLog::query(), $user);

        // Selected month for Cost Per KM & summary (defaults to current month)
        $selectedMonthStr = $request->input('month', Carbon::now()->format('Y-m'));
        try {
            $selectedMonth = Carbon::createFromFormat('Y-m', $selectedMonthStr)->startOfMonth();
        } catch (\Throwable) {
            $selectedMonth = Carbon::now()->startOfMonth();
            $selectedMonthStr = $selectedMonth->format('Y-m');
        }
        $selectedMonthEnd = (clone $selectedMonth)->endOfMonth();

        // Monthly cost summary for selected month
        $monthSummary = $this->computeMonthCostSummary(clone $costLogsQuery, $selectedMonth, $selectedMonthEnd);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'month' => $selectedMonthStr,
                'monthLabel' => $selectedMonth->format('F Y'),
                ...$monthSummary,
            ]);
        }

        // 1. KPI Strip
        $totalVehicles = (clone $vehiclesQuery)->count();
        $vehiclesChecked = (clone $vehiclesQuery)->whereNotNull('last_inspection_at')->count();
        $vehiclesCheckedToday = (clone $inspectionsQuery)
            ->whereDate('inspection_date', Carbon::today())
            ->distinct('vehicle_id')
            ->count('vehicle_id');

        $totalTyres = (clone $tyresQuery)->count();
        $tyresInspected = (clone $tyresQuery)->whereNotNull('vehicle_id')->count();
        $tyresInspectedToday = (int) (clone $inspectionsQuery)
            ->whereDate('inspection_date', Carbon::today())
            ->sum('total_tyres');

        $criticalRtd = (float) $thresholds['critical_rtd_mm'];
        $criticalTyres = (clone $tyresQuery)
            ->where('current_rtd_mm', '<', $criticalRtd)
            ->where('lifecycle_stage', '!=', 'scrap')
            ->count();

        $highPressureCount = (clone $tyresQuery)
            ->whereNotNull('vehicle_id')
            ->where('current_psi', '>', $thresholds['max_psi'])
            ->count();

        $lowPressureCount = (clone $tyresQuery)
            ->whereNotNull('vehicle_id')
            ->where('current_psi', '<', $thresholds['min_psi'])
            ->count();

        $pressureViolations = $highPressureCount + $lowPressureCount;

        $avgRtd = round((float) ((clone $tyresQuery)->whereNotNull('vehicle_id')->avg('current_rtd_mm') ?? 0), 1);

        $currentMonthStart = Carbon::now()->startOfMonth();
        $replacedThisMonth = (clone $tyresQuery)
            ->where('lifecycle_stage', 'new')
            ->where('created_at', '>=', $currentMonthStart)
            ->count();
        $replacedSpendThisMonth = (float) (clone $costLogsQuery)
            ->where('cost_type', 'purchase')
            ->where('logged_at', '>=', $currentMonthStart)
            ->sum('amount');

        // 2. RTD Distribution
        $rtdCritical = (clone $tyresQuery)->where('current_rtd_mm', '<', $criticalRtd)->count();
        $rtdWatch = (clone $tyresQuery)->where('current_rtd_mm', '>=', $criticalRtd)->where('current_rtd_mm', '<', 6.0)->count();
        $rtdModerate = (clone $tyresQuery)->where('current_rtd_mm', '>=', 6.0)->where('current_rtd_mm', '<=', 10.0)->count();
        $rtdHealthy = (clone $tyresQuery)->where('current_rtd_mm', '>', 10.0)->count();

        // 3. Brand Share (Apollo, Bridgestone, CEAT, Continental, Others)
        $rawBrands = (clone $tyresQuery)
            ->selectRaw('brand, COUNT(*) as total')
            ->groupBy('brand')
            ->pluck('total', 'brand');

        $primaryBrands = ['Apollo', 'Bridgestone', 'CEAT', 'Continental'];
        $brandShare = [];
        $othersCount = 0;
        foreach ($primaryBrands as $brand) {
            $brandShare[$brand] = (int) ($rawBrands[$brand] ?? 0);
        }
        foreach ($rawBrands as $brand => $count) {
            if (! in_array($brand, $primaryBrands, true)) {
                $othersCount += (int) $count;
            }
        }
        $brandShare['Others'] = $othersCount;

        // 4. Tyre Life Cycle & Inventory Summary
        $lifecycleCounts = [
            'new' => (clone $tyresQuery)->where('lifecycle_stage', 'new')->count(),
            'running' => (clone $tyresQuery)->where('lifecycle_stage', 'running')->count(),
            'retread' => (clone $tyresQuery)->where('lifecycle_stage', 'retread')->count(),
            'awaiting_retread' => (clone $tyresQuery)->where('lifecycle_stage', 'awaiting_retread')->count(),
            'scrap' => (clone $tyresQuery)->where('lifecycle_stage', 'scrap')->count(),
        ];

        // 5. Vehicle Health
        $vehicleHealth = [
            'total' => $totalVehicles,
            'healthy' => (clone $vehiclesQuery)->where('health_status', 'healthy')->count(),
            'warning' => (clone $vehiclesQuery)->where('health_status', 'warning')->count(),
            'critical' => (clone $vehiclesQuery)->where('health_status', 'critical')->count(),
        ];

        // 6. Failure Analysis + MoM % trend
        $scopedInspectionIds = (clone $inspectionsQuery)->pluck('id');
        $prevMonthStart = (clone $currentMonthStart)->subMonth();
        $prevMonthEnd = (clone $currentMonthStart)->subDay()->endOfDay();

        $issueMap = [
            'alignment' => 'Align',
            'rotation' => 'Rot',
            'pressure' => 'Press',
            'sidewall' => 'Side',
        ];

        $failureAnalysis = [];
        foreach ($issueMap as $key => $shortLabel) {
            $totalCount = InspectionItem::whereIn('inspection_id', $scopedInspectionIds)->where('issue_type', $key)->count()
                + (clone $alertsQuery)->where('category', $key)->count();

            $thisMonthCount = InspectionItem::whereIn('inspection_id', $scopedInspectionIds)
                ->where('issue_type', $key)
                ->where('created_at', '>=', $currentMonthStart)
                ->count()
                + (clone $alertsQuery)->where('category', $key)->where('created_at', '>=', $currentMonthStart)->count();

            $lastMonthCount = InspectionItem::whereIn('inspection_id', $scopedInspectionIds)
                ->where('issue_type', $key)
                ->whereBetween('created_at', [$prevMonthStart, $prevMonthEnd])
                ->count()
                + (clone $alertsQuery)->where('category', $key)->whereBetween('created_at', [$prevMonthStart, $prevMonthEnd])->count();

            $momPct = $lastMonthCount > 0
                ? round((($thisMonthCount - $lastMonthCount) / $lastMonthCount) * 100, 1)
                : ($thisMonthCount > 0 ? 100.0 : 0.0);

            $failureAnalysis[$key] = [
                'label' => $shortLabel,
                'count' => $totalCount,
                'mom' => $momPct,
            ];
        }

        // 7. Cost Per KM 6-Month Trend + Month Options
        $costTrend = [];
        $monthOptions = [];
        for ($i = 5; $i >= 0; $i--) {
            $mStart = Carbon::now()->startOfMonth()->subMonths($i);
            $mEnd = (clone $mStart)->endOfMonth();
            $summary = $this->computeMonthCostSummary(clone $costLogsQuery, $mStart, $mEnd);

            $costTrend[] = [
                'month' => $mStart->format('Y-m'),
                'label' => $mStart->format('M'),
                'costPerKm' => $summary['costPerKm'],
                'monthlySpend' => $summary['monthlySpend'],
            ];

            $monthOptions[] = [
                'value' => $mStart->format('Y-m'),
                'label' => $mStart->format('F Y'),
            ];
        }
        $monthOptions = array_reverse($monthOptions);

        // 8. Recent Alerts (top 4 active)
        $recentAlerts = (clone $alertsQuery)
            ->with(['vehicle', 'tyre'])
            ->where('is_resolved', false)
            ->latest()
            ->take(4)
            ->get();

        // 9. Recent Inspections (compact table)
        $recentInspections = (clone $inspectionsQuery)
            ->with(['vehicle', 'inspector'])
            ->latest('inspection_date')
            ->latest('id')
            ->paginate(5);

        $scopedVehicles = (clone $vehiclesQuery)->orderBy('registration_no')->get();

        return view('dashboard.index', compact(
            'thresholds',
            'totalVehicles',
            'vehiclesChecked',
            'vehiclesCheckedToday',
            'totalTyres',
            'tyresInspected',
            'tyresInspectedToday',
            'criticalTyres',
            'highPressureCount',
            'lowPressureCount',
            'pressureViolations',
            'avgRtd',
            'replacedThisMonth',
            'replacedSpendThisMonth',
            'rtdCritical',
            'rtdWatch',
            'rtdModerate',
            'rtdHealthy',
            'brandShare',
            'lifecycleCounts',
            'vehicleHealth',
            'failureAnalysis',
            'costTrend',
            'monthOptions',
            'selectedMonthStr',
            'monthSummary',
            'recentAlerts',
            'recentInspections',
            'scopedVehicles'
        ));
    }

    private function computeMonthCostSummary($costLogsQuery, Carbon $start, Carbon $end): array
    {
        $monthlySpend = (float) (clone $costLogsQuery)->whereBetween('logged_at', [$start, $end])->sum('amount');
        $retreadSavings = (float) (clone $costLogsQuery)->whereBetween('logged_at', [$start, $end])->sum('savings_amount');
        $replacementCost = (float) (clone $costLogsQuery)->where('cost_type', 'purchase')->whereBetween('logged_at', [$start, $end])->sum('amount');
        $kmCovered = (int) (clone $costLogsQuery)->whereBetween('logged_at', [$start, $end])->sum('km_covered');
        $costPerKm = $kmCovered > 0 ? round($monthlySpend / $kmCovered, 2) : 0.0;

        return [
            'monthlySpend' => $monthlySpend,
            'retreadSavings' => $retreadSavings,
            'replacementCost' => $replacementCost,
            'costPerKm' => $costPerKm,
        ];
    }
}
