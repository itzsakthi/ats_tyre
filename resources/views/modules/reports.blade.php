@extends('layouts.admin')

@section('page-title', 'Operations')

@section('content')
@php
    $dateParam = $selectedDate->format('Y-m-d');
    $exportParams = array_filter([
        'tab' => $activeTab,
        'date' => $dateParam,
        'fleet_id' => $selectedFleetId,
    ], fn ($v) => $v !== null && $v !== '');

    $reportHeadings = [
        'daily' => 'Daily Inspection Report',
        'weekly' => 'Weekly Tyre Status Report',
        'monthly' => 'Monthly KPI Summary',
        'brand' => 'Brand Performance Report',
        'retread' => 'Retread Ratio Report',
        'cost' => 'Cost Savings Report',
    ];
@endphp

<div class="space-y-5">
    <!-- Top Horizontal Scrollable Pill Tab Bar -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-2 overflow-x-auto">
        <div class="flex items-center gap-1.5 min-w-max">
            @foreach ($tabs as $tabKey => $tabLabel)
                @php
                    $isActive = $activeTab === $tabKey;
                    $tabUrl = route('reports.index', array_filter([
                        'tab' => $tabKey,
                        'date' => $dateParam,
                        'fleet_id' => $selectedFleetId,
                    ], fn ($v) => $v !== null && $v !== ''));
                @endphp
                <a
                    href="{{ $tabUrl }}"
                    class="apple-press px-4 py-2 rounded-xl text-xs sm:text-sm transition-colors whitespace-nowrap {{ $isActive ? 'bg-[#5B5CE6] text-white font-semibold shadow-sm' : 'text-slate-700 hover:bg-slate-100 font-medium' }}"
                >
                    {{ $tabLabel }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- KPI Cards Row -->
    @if ($activeTab === 'daily')
        @php $k = $reportData['kpis']; @endphp
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-amber-600 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Vehicles Inspected</p>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ str_pad((string) $k['vehicles_inspected'], 2, '0', STR_PAD_LEFT) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-amber-400 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Tyres Checked</p>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ str_pad((string) $k['tyres_checked'], 2, '0', STR_PAD_LEFT) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-rose-500 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Critical Found</p>
                <p class="text-2xl font-bold text-rose-600 mt-1 tabular-nums">{{ str_pad((string) $k['critical_found'], 2, '0', STR_PAD_LEFT) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-slate-800 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Pressure Issues</p>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ str_pad((string) $k['pressure_issues'], 2, '0', STR_PAD_LEFT) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-[#5B5CE6] shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Avg RTD (mm)</p>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ number_format($k['avg_rtd'], 1) }}</p>
            </div>
        </div>
    @elseif ($activeTab === 'weekly')
        @php $k = $reportData['kpis']; @endphp
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-amber-600 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Unique Vehicles</p>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ str_pad((string) $k['unique_vehicles'], 2, '0', STR_PAD_LEFT) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-amber-400 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Tyres Needing Replacement</p>
                <p class="text-2xl font-bold text-rose-600 mt-1 tabular-nums">{{ str_pad((string) $k['needing_replacement'], 2, '0', STR_PAD_LEFT) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-rose-500 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Watchlist Tyres</p>
                <p class="text-2xl font-bold text-amber-500 mt-1 tabular-nums">{{ str_pad((string) $k['watchlist_tyres'], 2, '0', STR_PAD_LEFT) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-slate-800 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Replacements Done</p>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ str_pad((string) $k['replacements_done'], 2, '0', STR_PAD_LEFT) }}</p>
            </div>
        </div>
    @elseif ($activeTab === 'monthly')
        @php $k = $reportData['kpis']; @endphp
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-amber-600 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Days Visited</p>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ $k['days_visited'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-amber-400 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Vehicles Checked</p>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ number_format($k['vehicles_checked']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-rose-500 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Unique Vehicles</p>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ number_format($k['unique_vehicles']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-slate-800 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Tyres Inspected</p>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ number_format($k['tyres_inspected']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-[#5B5CE6] shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Replacements</p>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ number_format($k['replacements']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-emerald-500 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Fleet Avg RTD</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1 tabular-nums">{{ number_format($k['fleet_avg_rtd'], 1) }}mm</p>
            </div>
        </div>
    @elseif ($activeTab === 'retread')
        @php $k = $reportData['kpis']; @endphp
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-[#5B5CE6] shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Total Fleet Tyres</p>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ number_format($k['total_tyres']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-sky-500 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Original Count</p>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ number_format($k['original_count']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-amber-500 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Retread Count</p>
                <p class="text-2xl font-bold text-amber-600 mt-1 tabular-nums">{{ number_format($k['retread_count']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-emerald-500 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Retread Ratio %</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1 tabular-nums">{{ number_format($k['retread_ratio_pct'], 1) }}%</p>
            </div>
        </div>
    @elseif ($activeTab === 'cost')
        @php $k = $reportData['kpis']; @endphp
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-rose-500 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Total Tyre Spend</p>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">&#8377;{{ number_format($k['total_spend'], 0) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-emerald-500 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Retread Savings</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1 tabular-nums">&#8377;{{ number_format($k['retread_savings'], 0) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-[#5B5CE6] shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Avg Cost Per KM</p>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">&#8377;{{ number_format($k['avg_cost_per_km'], 2) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-100 border-t-2 border-t-amber-500 shadow-xs p-4">
                <p class="text-xs font-medium text-slate-600">Scrap Recovery</p>
                <p class="text-2xl font-bold text-amber-600 mt-1 tabular-nums">&#8377;{{ number_format($k['scrap_recovery'], 0) }}</p>
            </div>
        </div>
    @endif

    <!-- Report Title & Filter / Export Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-base font-bold text-slate-900 tracking-tight">{{ $reportHeadings[$activeTab] }}</h2>

        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="tab" value="{{ $activeTab }}">

            <div class="relative">
                <input
                    type="date"
                    name="date"
                    value="{{ $dateParam }}"
                    onchange="this.form.submit()"
                    aria-label="Select Date"
                    class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-[#5B5CE6] focus:outline-none cursor-pointer"
                >
            </div>

            <select
                name="fleet_id"
                onchange="this.form.submit()"
                aria-label="All Fleets"
                class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-[#5B5CE6] focus:outline-none cursor-pointer"
            >
                <option value="">All Fleets</option>
                @foreach ($fleets as $fleet)
                    <option value="{{ $fleet->id }}" @selected((int) $selectedFleetId === (int) $fleet->id)>
                        {{ $fleet->name }}
                    </option>
                @endforeach
            </select>

            <a
                href="{{ route('reports.export.pdf', $exportParams) }}"
                target="_blank"
                class="apple-press inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700"
            >
                <span class="inline-flex items-center justify-center w-4 h-4 rounded bg-rose-600 text-[9px] font-bold text-white">PDF</span>
                <span>Download</span>
            </a>

            <a
                href="{{ route('reports.export.csv', $exportParams) }}"
                class="apple-press inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700"
            >
                <span class="inline-flex items-center justify-center w-4 h-4 rounded bg-emerald-600 text-[9px] font-bold text-white">X</span>
                <span>Download</span>
            </a>
        </form>
    </div>

    <!-- Tab-Specific Tables -->
    @if ($activeTab === 'daily')
        <!-- Vehicles Inspected Today -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Vehicles Inspected Today — {{ $selectedDate->format('d M Y') }}</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3 w-8"><input type="checkbox" class="h-3.5 w-3.5 rounded border-slate-300"></th>
                            <th class="px-4 py-3">Vehicle No.</th>
                            <th class="px-4 py-3">Fleet</th>
                            <th class="px-4 py-3">Driver</th>
                            <th class="px-4 py-3">Inspector</th>
                            <th class="px-4 py-3">Tyres</th>
                            <th class="px-4 py-3">Avg RTD</th>
                            <th class="px-4 py-3">Critical</th>
                            <th class="px-4 py-3">High PSI</th>
                            <th class="px-4 py-3">Low PSI</th>
                            <th class="px-4 py-3">Align Wear</th>
                            <th class="px-4 py-3">Sidewall</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                        @forelse ($reportData['vehicleRows'] as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3"><input type="checkbox" class="h-3.5 w-3.5 rounded border-slate-300"></td>
                                <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">{{ $row['vehicle_no'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row['fleet'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row['driver'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row['inspector'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['tyres'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ number_format($row['avg_rtd'], 1) }}mm</td>
                                <td class="px-4 py-3 tabular-nums font-semibold {{ $row['critical'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                    {{ $row['critical'] > 0 ? str_pad((string) $row['critical'], 2, '0', STR_PAD_LEFT) : '0' }}
                                </td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['high_psi'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['low_psi'] }}</td>
                                <td class="px-4 py-3">{{ $row['align_wear'] }}</td>
                                <td class="px-4 py-3">{{ $row['sidewall'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap"><x-status-badge :status="$row['status']" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="13" class="px-5 py-8 text-center text-xs text-slate-400">No vehicles inspected on {{ $selectedDate->format('d M Y') }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tyre-Level Details — All Positions Today -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Tyre-Level Details — All Positions Today</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3 w-8"><input type="checkbox" class="h-3.5 w-3.5 rounded border-slate-300"></th>
                            <th class="px-4 py-3">Vehicle No.</th>
                            <th class="px-4 py-3">Position</th>
                            <th class="px-4 py-3">Brand</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">RTD (mm)</th>
                            <th class="px-4 py-3">PSI</th>
                            <th class="px-4 py-3">Condition</th>
                            <th class="px-4 py-3">Damage</th>
                            <th class="px-4 py-3">Recommendation</th>
                            <th class="px-4 py-3">Work Done</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                        @forelse ($reportData['tyreRows'] as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3"><input type="checkbox" class="h-3.5 w-3.5 rounded border-slate-300"></td>
                                <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">{{ $row['vehicle_no'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row['position'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row['brand'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row['type'] }}</td>
                                <td class="px-4 py-3 tabular-nums font-semibold {{ $row['rtd_mm'] < $thresholds['critical_rtd_mm'] ? 'text-rose-600' : 'text-emerald-600' }}">
                                    {{ number_format($row['rtd_mm'], 1) }}
                                </td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['psi'] }}</td>
                                <td class="px-4 py-3 capitalize">{{ $row['condition'] === 'critical' ? 'Worn' : ($row['condition'] === 'watch' ? 'Watch' : 'Good') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row['damage'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($row['condition'] === 'critical')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-rose-50 text-rose-700">{{ $row['recommendation'] }}</span>
                                    @elseif ($row['condition'] === 'watch')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-amber-50 text-amber-700">{{ $row['recommendation'] }}</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700">{{ $row['recommendation'] }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ $row['work_done'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="px-5 py-8 text-center text-xs text-slate-400">No tyre inspection items recorded for {{ $selectedDate->format('d M Y') }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif ($activeTab === 'weekly')
        <!-- Tyres Needing Replacement This Week -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Tyres Needing Replacement This Week</h3>
                <span class="text-xs text-slate-500">{{ $reportData['weekStart']->format('d M') }} – {{ $reportData['weekEnd']->format('d M Y') }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3 w-8"><input type="checkbox" class="h-3.5 w-3.5 rounded border-slate-300"></th>
                            <th class="px-4 py-3">Vehicle No.</th>
                            <th class="px-4 py-3">Fleet</th>
                            <th class="px-4 py-3">Position</th>
                            <th class="px-4 py-3">Brand</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">RTD (mm)</th>
                            <th class="px-4 py-3">PSI</th>
                            <th class="px-4 py-3">Defect</th>
                            <th class="px-4 py-3">Flagged On</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                        @forelse ($reportData['replacementRows'] as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3"><input type="checkbox" class="h-3.5 w-3.5 rounded border-slate-300"></td>
                                <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">{{ $row['vehicle_no'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row['fleet'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row['position'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row['brand'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row['type'] }}</td>
                                <td class="px-4 py-3 tabular-nums font-semibold text-rose-600">{{ number_format($row['rtd_mm'], 1) }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['psi'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row['defect'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row['flagged_on'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <x-status-badge :status="$row['status'] === 'replaced' ? 'done' : 'pending'" :label="$row['status'] === 'replaced' ? 'Replaced' : 'Pending'" />
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="px-5 py-8 text-center text-xs text-slate-400">No critical tyres flagged this week.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Weekly Inspection Coverage -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Weekly Inspection Coverage</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3 w-8"><input type="checkbox" class="h-3.5 w-3.5 rounded border-slate-300"></th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Day</th>
                            <th class="px-4 py-3">Vehicles</th>
                            <th class="px-4 py-3">Tyres</th>
                            <th class="px-4 py-3">Critical</th>
                            <th class="px-4 py-3">Inspector</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                        @forelse ($reportData['coverageRows'] as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3"><input type="checkbox" class="h-3.5 w-3.5 rounded border-slate-300"></td>
                                <td class="px-4 py-3 font-medium text-slate-900 whitespace-nowrap">{{ $row['date'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row['day'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ str_pad((string) $row['vehicles'], 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['tyres'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ str_pad((string) $row['critical'], 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row['inspector'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-8 text-center text-xs text-slate-400">No inspections recorded this week.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif ($activeTab === 'monthly')
        <!-- Two-Column Breakdown -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h3 class="text-sm sm:text-base font-bold text-slate-900">RTD Category Breakdown</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-left text-xs sm:text-sm">
                        <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3">RTD Range</th>
                                <th class="px-4 py-3">Category</th>
                                <th class="px-4 py-3">Count</th>
                                <th class="px-4 py-3">%</th>
                                <th class="px-4 py-3">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                            @foreach ($reportData['rtdBreakdown'] as $row)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3 whitespace-nowrap font-medium">{{ $row['range'] }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">{{ $row['category'] }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ $row['count'] }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ number_format($row['percent'], 1) }}%</td>
                                    <td class="px-4 py-3 text-xs text-slate-600">{{ $row['action'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h3 class="text-sm sm:text-base font-bold text-slate-900">Pressure Violations Breakdown</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-left text-xs sm:text-sm">
                        <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3">Issue Type</th>
                                <th class="px-4 py-3">Count</th>
                                <th class="px-4 py-3">% of Fleet</th>
                                <th class="px-4 py-3">Top Vehicle</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                            @foreach ($reportData['pressureBreakdown'] as $row)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3 whitespace-nowrap font-medium">{{ $row['issue'] }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ $row['count'] }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ number_format($row['percent'], 1) }}%</td>
                                    <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">{{ $row['top_vehicle'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Month-on-Month KPI Trend -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Month-on-Month KPI Trend</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3 w-8"><input type="checkbox" class="h-3.5 w-3.5 rounded border-slate-300"></th>
                            <th class="px-4 py-3">Month</th>
                            <th class="px-4 py-3">Days Visited</th>
                            <th class="px-4 py-3">Vehicles</th>
                            <th class="px-4 py-3">Tyres</th>
                            <th class="px-4 py-3">Critical</th>
                            <th class="px-4 py-3">Replacements</th>
                            <th class="px-4 py-3">Avg RTD</th>
                            <th class="px-4 py-3">Pressure Issues</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                        @foreach ($reportData['trendRows'] as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3"><input type="checkbox" class="h-3.5 w-3.5 rounded border-slate-300"></td>
                                <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">{{ $row['month'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['days_visited'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ number_format($row['vehicles']) }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ number_format($row['tyres']) }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ number_format($row['critical']) }}</td>
                                <td class="px-4 py-3 tabular-nums font-semibold">{{ number_format($row['replacements']) }}</td>
                                <td class="px-4 py-3 tabular-nums font-semibold {{ $row['avg_rtd'] < $thresholds['watchlist_rtd_max_mm'] ? 'text-rose-600' : 'text-emerald-600' }}">{{ number_format($row['avg_rtd'], 1) }}mm</td>
                                <td class="px-4 py-3 tabular-nums">{{ number_format($row['pressure_issues']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif ($activeTab === 'brand')
        <!-- Brand-wise Summary -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Brand-wise Summary</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3">Brand</th>
                            <th class="px-4 py-3">Total Tyres</th>
                            <th class="px-4 py-3">Original</th>
                            <th class="px-4 py-3">Retread</th>
                            <th class="px-4 py-3">Avg RTD (mm)</th>
                            <th class="px-4 py-3">Critical (&lt;{{ $thresholds['critical_rtd_mm'] }}mm)</th>
                            <th class="px-4 py-3">Watchlist</th>
                            <th class="px-4 py-3">Replacements</th>
                            <th class="px-4 py-3">Avg Life (km)</th>
                            <th class="px-4 py-3">Performance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                        @forelse ($reportData['brandSummaries'] as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">{{ $row['brand'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['total'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['original'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['retread'] }}</td>
                                <td class="px-4 py-3 tabular-nums font-semibold {{ $row['avg_rtd'] < $thresholds['critical_rtd_mm'] ? 'text-rose-600' : 'text-emerald-600' }}">{{ number_format($row['avg_rtd'], 1) }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ str_pad((string) $row['critical'], 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['watchlist'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ str_pad((string) $row['replacements'], 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ number_format($row['avg_life_km']) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @php
                                        $perfStatus = match ($row['performance']) {
                                            'Excellent' => 'done',
                                            'Poor' => 'critical',
                                            default => 'warning',
                                        };
                                    @endphp
                                    <x-status-badge :status="$perfStatus" :label="$row['performance']" />
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="px-5 py-8 text-center text-xs text-slate-400">No brand data available.</td></tr>
                        @endforelse
                        @if ($reportData['brandSummaries']->isNotEmpty())
                            @php $t = $reportData['totals']; @endphp
                            <tr class="bg-slate-50/80 font-bold text-slate-900">
                                <td class="px-4 py-3">Total</td>
                                <td class="px-4 py-3 tabular-nums">{{ number_format($t['total']) }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ number_format($t['original']) }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ number_format($t['retread']) }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ number_format($t['avg_rtd'], 1) }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ number_format($t['critical']) }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ number_format($t['watchlist']) }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ number_format($t['replacements']) }}</td>
                                <td class="px-4 py-3 text-slate-400">——</td>
                                <td class="px-4 py-3 text-slate-400">——</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Two-Column Brand Wear & PSI Compliance -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h3 class="text-sm sm:text-base font-bold text-slate-900">Wear Pattern by Brand</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-left text-xs sm:text-sm">
                        <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3">Brand</th>
                                <th class="px-4 py-3">Alignment Wear</th>
                                <th class="px-4 py-3">Uneven Wear</th>
                                <th class="px-4 py-3">Dual Mismatch</th>
                                <th class="px-4 py-3">Sidewall</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                            @forelse ($reportData['wearPatterns'] as $row)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">{{ $row['brand'] }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ $row['alignment_wear'] }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ $row['uneven_wear'] }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ $row['dual_mismatch'] }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ $row['sidewall'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-6 text-center text-xs text-slate-400">No wear pattern records.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h3 class="text-sm sm:text-base font-bold text-slate-900">Brand PSI Compliance</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-left text-xs sm:text-sm">
                        <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3">Brand</th>
                                <th class="px-4 py-3">Total</th>
                                <th class="px-4 py-3">High PSI</th>
                                <th class="px-4 py-3">Low PSI</th>
                                <th class="px-4 py-3">Compliance %</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                            @forelse ($reportData['psiCompliance'] as $row)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">{{ $row['brand'] }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ $row['total'] }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ $row['high_psi'] }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ $row['low_psi'] }}</td>
                                    <td class="px-4 py-3 tabular-nums font-semibold text-emerald-600">{{ number_format($row['compliance_pct'], 1) }}%</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-6 text-center text-xs text-slate-400">No PSI compliance data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @elseif ($activeTab === 'retread')
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Fleet-wise Original vs Retread Breakdown</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3">Fleet</th>
                            <th class="px-4 py-3">Branch</th>
                            <th class="px-4 py-3">Total Tyres</th>
                            <th class="px-4 py-3">Original</th>
                            <th class="px-4 py-3">Retread</th>
                            <th class="px-4 py-3">Awaiting Retread</th>
                            <th class="px-4 py-3">Scrap</th>
                            <th class="px-4 py-3">Retread Ratio %</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                        @forelse ($reportData['fleetBreakdown'] as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">{{ $row['fleet'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row['branch'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['total'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['original'] }}</td>
                                <td class="px-4 py-3 tabular-nums font-semibold text-amber-600">{{ $row['retread'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['awaiting_retread'] }}</td>
                                <td class="px-4 py-3 tabular-nums text-rose-600">{{ $row['scrap'] }}</td>
                                <td class="px-4 py-3 tabular-nums font-semibold text-emerald-600">{{ number_format($row['ratio_pct'], 1) }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-5 py-8 text-center text-xs text-slate-400">No tyre records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Brand-wise Original vs Retread Breakdown</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3">Brand</th>
                            <th class="px-4 py-3">Total Tyres</th>
                            <th class="px-4 py-3">Original</th>
                            <th class="px-4 py-3">Retread</th>
                            <th class="px-4 py-3">Retread Ratio %</th>
                            <th class="px-4 py-3">Avg KM Run</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                        @forelse ($reportData['brandBreakdown'] as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">{{ $row['brand'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['total'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['original'] }}</td>
                                <td class="px-4 py-3 tabular-nums font-semibold text-amber-600">{{ $row['retread'] }}</td>
                                <td class="px-4 py-3 tabular-nums font-semibold text-emerald-600">{{ number_format($row['ratio_pct'], 1) }}%</td>
                                <td class="px-4 py-3 tabular-nums">{{ number_format($row['avg_km']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-xs text-slate-400">No brand breakdown available.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif ($activeTab === 'cost')
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Monthly Spend vs Savings</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3">Month</th>
                            <th class="px-4 py-3">Purchase</th>
                            <th class="px-4 py-3">Retread</th>
                            <th class="px-4 py-3">Repair &amp; Align</th>
                            <th class="px-4 py-3">Total Spend</th>
                            <th class="px-4 py-3">Retread Savings</th>
                            <th class="px-4 py-3">Scrap Recovery</th>
                            <th class="px-4 py-3">KM Covered</th>
                            <th class="px-4 py-3">Cost / KM</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                        @forelse ($reportData['monthlyRows'] as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">{{ $row['month'] }}</td>
                                <td class="px-4 py-3 tabular-nums">&#8377;{{ number_format($row['purchase'], 0) }}</td>
                                <td class="px-4 py-3 tabular-nums">&#8377;{{ number_format($row['retread'], 0) }}</td>
                                <td class="px-4 py-3 tabular-nums">&#8377;{{ number_format($row['repair_align'], 0) }}</td>
                                <td class="px-4 py-3 tabular-nums font-semibold text-slate-900">&#8377;{{ number_format($row['total_spend'], 0) }}</td>
                                <td class="px-4 py-3 tabular-nums font-semibold text-emerald-600">&#8377;{{ number_format($row['retread_savings'], 0) }}</td>
                                <td class="px-4 py-3 tabular-nums text-amber-600">&#8377;{{ number_format($row['scrap_recovery'], 0) }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ number_format($row['km_covered']) }}</td>
                                <td class="px-4 py-3 tabular-nums">&#8377;{{ number_format($row['cost_per_km'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-5 py-8 text-center text-xs text-slate-400">No tyre cost logs available.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Tyre Cost Ledger</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Fleet</th>
                            <th class="px-4 py-3">Vehicle</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Amount</th>
                            <th class="px-4 py-3">Savings</th>
                            <th class="px-4 py-3">Description</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                        @forelse ($reportData['recentLogs'] as $log)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 tabular-nums whitespace-nowrap">{{ $log->logged_at?->format('d M Y') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $log->fleet?->name ?? '—' }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">{{ $log->vehicle?->registration_no ?? 'Fleet Batch' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap"><x-status-badge :status="$log->cost_type" /></td>
                                <td class="px-4 py-3 tabular-nums font-semibold">&#8377;{{ number_format($log->amount, 2) }}</td>
                                <td class="px-4 py-3 tabular-nums font-semibold text-emerald-600">&#8377;{{ number_format($log->savings_amount, 2) }}</td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ $log->description }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-8 text-center text-xs text-slate-400">No cost logs available.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
