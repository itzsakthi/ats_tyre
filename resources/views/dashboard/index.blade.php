@extends('layouts.admin')

@section('page-title', 'Dashboard')

@section('content')
@php
    $invTotal = max(1, $totalTyres);
@endphp

<div class="space-y-5">
    <!-- Top 6-Card KPI Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
        <!-- 1. Vehicles Checked -->
        <div class="rounded-2xl bg-sky-50/90 border border-sky-200/70 p-4 flex flex-col justify-between shadow-2xs">
            <div class="w-8 h-8 rounded-full bg-slate-900 text-white flex items-center justify-center mb-3">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 19h16M7 16V9m5 7V5m5 11v-4"/></svg>
            </div>
            <div class="tabular-nums text-2xl font-bold text-slate-900 tracking-tight">{{ number_format($vehiclesChecked) }}</div>
            <div class="text-xs font-medium text-slate-700 mt-0.5">Vehicles Checked</div>
            <div class="text-[11px] font-semibold text-[#074799] mt-1 tabular-nums">+{{ $vehiclesCheckedToday }} today</div>
        </div>

        <!-- 2. Tyres Inspected -->
        <div class="rounded-2xl bg-purple-50/90 border border-purple-200/70 p-4 flex flex-col justify-between shadow-2xs">
            <div class="w-8 h-8 rounded-full bg-purple-700 text-white flex items-center justify-center mb-3">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/></svg>
            </div>
            <div class="tabular-nums text-2xl font-bold text-slate-900 tracking-tight">{{ number_format($tyresInspected) }}</div>
            <div class="text-xs font-medium text-slate-700 mt-0.5">Tyres Inspected</div>
            <div class="text-[11px] font-semibold text-purple-700 mt-1 tabular-nums">+{{ $tyresInspectedToday }} today</div>
        </div>

        <!-- 3. Critical Tyres -->
        <div class="rounded-2xl bg-rose-50/90 border border-rose-200/70 p-4 flex flex-col justify-between shadow-2xs">
            <div class="w-8 h-8 rounded-full bg-rose-600 text-white flex items-center justify-center mb-3">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
            </div>
            <div class="tabular-nums text-2xl font-bold text-slate-900 tracking-tight">{{ number_format($criticalTyres) }}</div>
            <div class="text-xs font-medium text-slate-700 mt-0.5">Critical Tyres</div>
            <div class="text-[11px] font-semibold text-rose-600 mt-1 tabular-nums">RTD &lt; {{ rtrim(rtrim(number_format((float)$thresholds['critical_rtd_mm'], 1), '0'), '.') }}mm</div>
        </div>

        <!-- 4. Pressure Violations -->
        <div class="rounded-2xl bg-amber-50/90 border border-amber-200/70 p-4 flex flex-col justify-between shadow-2xs">
            <div class="w-8 h-8 rounded-full bg-amber-600 text-white flex items-center justify-center mb-3">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2"/><circle cx="12" cy="12" r="9"/></svg>
            </div>
            <div class="tabular-nums text-2xl font-bold text-slate-900 tracking-tight">{{ number_format($pressureViolations) }}</div>
            <div class="text-xs font-medium text-slate-700 mt-0.5">Pressure Violations</div>
            <div class="text-[11px] font-semibold text-amber-700 mt-1 tabular-nums">{{ $highPressureCount }} high / {{ $lowPressureCount }} low</div>
        </div>

        <!-- 5. Avg RTD (mm) -->
        <div class="rounded-2xl bg-emerald-50/90 border border-emerald-200/70 p-4 flex flex-col justify-between shadow-2xs">
            <div class="w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center mb-3">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </div>
            <div class="tabular-nums text-2xl font-bold text-slate-900 tracking-tight">{{ number_format($avgRtd, 1) }}</div>
            <div class="text-xs font-medium text-slate-700 mt-0.5">Avg RTD (mm)</div>
            <div class="text-[11px] font-semibold text-emerald-700 mt-1">Fleet average</div>
        </div>

        <!-- 6. Replaced This Month -->
        <div class="rounded-2xl bg-pink-50/90 border border-pink-200/70 p-4 flex flex-col justify-between shadow-2xs">
            <div class="w-8 h-8 rounded-full bg-fuchsia-600 text-white flex items-center justify-center mb-3">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            </div>
            <div class="tabular-nums text-2xl font-bold text-slate-900 tracking-tight">{{ number_format($replacedThisMonth) }}</div>
            <div class="text-xs font-medium text-slate-700 mt-0.5">Replaced This Month</div>
            <div class="text-[11px] font-semibold text-fuchsia-700 mt-1 tabular-nums">&#8377;{{ number_format($replacedSpendThisMonth / 100000, 1) }}L spend</div>
        </div>
    </div>

    <!-- Row 2: 3-Column Grid (RTD Distribution Donut, Recent Alerts, Brand Share Horizontal Bar) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- RTD Distribution Donut -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-slate-900 tracking-tight">RTD Distribution</h2>
                <span class="text-xs font-medium text-slate-500 tabular-nums">{{ number_format($totalTyres) }} tyres</span>
            </div>

            <div class="relative h-48 flex items-center justify-center my-1">
                <canvas id="rtdDonutChart"></canvas>
                <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                    <span class="text-2xl font-bold text-slate-900 tabular-nums tracking-tight">{{ number_format($totalTyres) }}</span>
                    <span class="text-[11px] font-medium text-slate-400">Total Tyres</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5 mt-3 pt-3 border-t border-slate-100 text-xs">
                <div class="flex items-center justify-between px-2 py-1 rounded-lg bg-rose-50/70">
                    <span class="inline-flex items-center gap-1.5 text-slate-700 font-medium">
                        <span class="w-2 h-2 rounded-full bg-rose-600"></span>&lt;3mm critical
                    </span>
                    <span class="font-bold text-slate-900 tabular-nums">{{ $rtdCritical }}</span>
                </div>
                <div class="flex items-center justify-between px-2 py-1 rounded-lg bg-amber-50/70">
                    <span class="inline-flex items-center gap-1.5 text-slate-700 font-medium">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>4–5mm watch
                    </span>
                    <span class="font-bold text-slate-900 tabular-nums">{{ $rtdWatch }}</span>
                </div>
                <div class="flex items-center justify-between px-2 py-1 rounded-lg bg-blue-50/70">
                    <span class="inline-flex items-center gap-1.5 text-slate-700 font-medium">
                        <span class="w-2 h-2 rounded-full bg-[#074799]"></span>6–10mm moderate
                    </span>
                    <span class="font-bold text-slate-900 tabular-nums">{{ $rtdModerate }}</span>
                </div>
                <div class="flex items-center justify-between px-2 py-1 rounded-lg bg-emerald-50/70">
                    <span class="inline-flex items-center gap-1.5 text-slate-700 font-medium">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>&gt;10mm healthy
                    </span>
                    <span class="font-bold text-slate-900 tabular-nums">{{ $rtdHealthy }}</span>
                </div>
            </div>
        </div>

        <!-- Recent Alerts -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Recent Alerts</h2>
                <a href="{{ route('alerts.index') }}" class="apple-press px-3 py-1 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-50">
                    View All
                </a>
            </div>

            <div class="space-y-3 flex-1">
                @forelse ($recentAlerts as $alert)
                    @php
                        $barColor = match ($alert->severity) {
                            'critical' => $alert->category === 'sidewall' ? 'bg-[#074799]' : 'bg-rose-600',
                            'warning' => 'bg-amber-500',
                            default => 'bg-emerald-500',
                        };
                    @endphp
                    <a href="{{ route('alerts.index') }}" class="apple-press flex items-stretch gap-3 p-2.5 rounded-xl hover:bg-slate-50 transition-colors border border-transparent hover:border-slate-100">
                        <span class="w-1 rounded-full {{ $barColor }} shrink-0"></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-slate-900 truncate">{{ $alert->title }}</p>
                            <p class="text-[11px] text-slate-500 mt-0.5 truncate">{{ $alert->message }}</p>
                        </div>
                    </a>
                @empty
                    <div class="flex flex-col items-center justify-center py-12 text-center">
                        <div class="w-10 h-10 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mb-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <p class="text-xs font-medium text-slate-600">All alerts are resolved</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">No active issues in your scoped fleets</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Brand Share Horizontal Bar Chart -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Brand Share</h2>
                <span class="text-xs font-medium text-slate-500 tabular-nums">{{ number_format(array_sum($brandShare)) }} tyres</span>
            </div>
            <div class="relative flex-1 min-h-[210px]">
                <canvas id="brandShareChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Row 3: 3-Column Grid (Tyre Life Cycle, Vehicle Health, Failure Analysis) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Tyre Life Cycle Vertical Bar Chart -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Tyre Life Cycle</h2>
                <span class="text-xs font-medium text-slate-500 tabular-nums">{{ number_format($totalTyres) }} tyres</span>
            </div>
            <div class="relative flex-1 min-h-[190px]">
                <canvas id="lifecycleBarChart"></canvas>
            </div>
        </div>

        <!-- Vehicle Health Semi-Donut Gauge -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Vehicle Health</h2>
                <span class="text-xs font-medium text-slate-500 tabular-nums">{{ number_format($vehicleHealth['total']) }} vehicles</span>
            </div>

            <div class="relative h-44 flex items-center justify-center">
                <canvas id="vehicleHealthGauge"></canvas>
                <div class="pointer-events-none absolute inset-x-0 bottom-5 flex flex-col items-center">
                    <span class="text-2xl font-bold text-slate-900 tabular-nums tracking-tight">{{ number_format($vehicleHealth['total']) }}</span>
                    <span class="text-[11px] font-medium text-slate-400">Total Vehicles</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-4 text-xs text-slate-600 pt-3 border-t border-slate-100">
                <span class="inline-flex items-center gap-1.5 font-medium">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>Healthy <strong class="text-slate-900 tabular-nums">{{ $vehicleHealth['healthy'] }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5 font-medium">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>Warning <strong class="text-slate-900 tabular-nums">{{ $vehicleHealth['warning'] }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5 font-medium">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-600"></span>Critical <strong class="text-slate-900 tabular-nums">{{ $vehicleHealth['critical'] }}</strong>
                </span>
            </div>
        </div>

        <!-- Failure Analysis Vertical Bar Chart + MoM Badges -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Failure Analysis</h2>
                <span class="text-xs font-medium text-slate-500 tabular-nums">{{ number_format($vehicleHealth['total']) }} vehicles</span>
            </div>

            <div class="relative h-36 mb-3">
                <canvas id="failureBarChart"></canvas>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-3 border-t border-slate-100">
                @foreach ($failureAnalysis as $key => $item)
                    @php
                        $isUp = $item['mom'] > 0;
                        $isDown = $item['mom'] < 0;
                        $badgeClass = $isUp ? 'bg-rose-50 text-rose-700' : ($isDown ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600');
                        $sign = $isUp ? '+' : '';
                    @endphp
                    <div class="rounded-xl bg-slate-50/90 px-2.5 py-2">
                        <div class="text-[11px] font-medium text-slate-500">{{ $item['label'] }}</div>
                        <div class="flex items-center justify-between gap-1 mt-0.5">
                            <span class="text-sm font-bold text-slate-900 tabular-nums">{{ $item['count'] }}</span>
                            <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-md tabular-nums {{ $badgeClass }}">
                                {{ $sign }}{{ $item['mom'] }}%
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Row 4: 3-Column Grid (Cost Per KM Area Trend, Inventory Summary, Recent Inspections) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Cost Per KM Smooth Area Chart + Summary Metrics -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900 tracking-tight">Cost Per KM</h2>
                    <p class="text-xs font-bold text-amber-600 tabular-nums mt-0.5" id="cost-per-km-val">&#8377;{{ number_format($monthSummary['costPerKm'], 2) }} <span class="text-[11px] font-normal text-slate-400">/ km</span></p>
                </div>
                <select
                    id="cost-month-selector"
                    data-url="{{ route('dashboard') }}"
                    class="rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-medium text-slate-700 focus:border-[#074799] focus:outline-none cursor-pointer"
                >
                    @foreach ($monthOptions as $opt)
                        <option value="{{ $opt['value'] }}" @selected($opt['value'] === $selectedMonthStr)>{{ $opt['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="relative h-36 mb-3">
                <canvas id="costPerKmChart"></canvas>
            </div>

            <div class="divide-y divide-slate-100 border-t border-slate-100 pt-1">
                <div class="py-2 flex items-center justify-between text-xs">
                    <span class="font-medium text-slate-600">Monthly Spend</span>
                    <span id="metric-monthly-spend" class="font-bold text-[#074799] tabular-nums">&#8377;{{ number_format($monthSummary['monthlySpend'] / 100000, 1) }}L</span>
                </div>
                <div class="py-2 flex items-center justify-between text-xs">
                    <span class="font-medium text-slate-600">Retread Savings</span>
                    <span id="metric-retread-savings" class="font-bold text-emerald-600 tabular-nums">&#8377;{{ number_format($monthSummary['retreadSavings'] / 100000, 1) }}L</span>
                </div>
                <div class="py-2 flex items-center justify-between text-xs">
                    <span class="font-medium text-slate-600">Replacement Cost</span>
                    <span id="metric-replacement-cost" class="font-bold text-rose-600 tabular-nums">&#8377;{{ number_format($monthSummary['replacementCost'] / 100000, 1) }}L</span>
                </div>
            </div>
        </div>

        <!-- Inventory Summary -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Inventory Summary</h2>
                <span class="text-xs text-slate-500">As of today</span>
            </div>
            <div class="space-y-3.5 flex-1 flex flex-col justify-center">
                @php
                    $invItems = [
                        ['label' => 'New Stock', 'count' => $lifecycleCounts['new'], 'color' => 'bg-emerald-500', 'text' => 'text-emerald-600'],
                        ['label' => 'Used / Running', 'count' => $lifecycleCounts['running'], 'color' => 'bg-orange-500', 'text' => 'text-orange-600'],
                        ['label' => 'Retread Stock', 'count' => $lifecycleCounts['retread'], 'color' => 'bg-[#074799]', 'text' => 'text-[#074799]'],
                        ['label' => 'Scrap', 'count' => $lifecycleCounts['scrap'], 'color' => 'bg-rose-600', 'text' => 'text-rose-600'],
                        ['label' => 'Awaiting Retread', 'count' => $lifecycleCounts['awaiting_retread'], 'color' => 'bg-amber-400', 'text' => 'text-amber-600'],
                    ];
                @endphp
                @foreach ($invItems as $item)
                    @php $pct = round(($item['count'] / $invTotal) * 100); @endphp
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1.5">
                            <span class="font-medium text-slate-700">{{ $item['label'] }}</span>
                            <span class="font-semibold {{ $item['text'] }} tabular-nums">{{ number_format($item['count']) }} pcs</span>
                        </div>
                        <div class="h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full {{ $item['color'] }} rounded-full transition-all duration-500" style="width: {{ max(4, $pct) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Recent Inspections Card -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900 tracking-tight">Recent Inspections</h2>
                    <p class="text-[11px] text-slate-500">Latest RTD &amp; PSI logs</p>
                </div>
                @if (auth()->user()->hasPermission('inspections', 'create'))
                    <button
                        type="button"
                        onclick="window.ATS.openDrawer('add-inspection-drawer')"
                        class="apple-press inline-flex items-center gap-1 rounded-xl bg-indigo-600 hover:bg-indigo-700 px-3 py-1.5 text-[11px] font-semibold text-white shadow-xs cursor-pointer shrink-0"
                    >
                        <span>+ Add Inspections</span>
                    </button>
                @endif
            </div>

            <div class="overflow-x-auto flex-1">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                    <thead class="bg-slate-50/70 text-[10px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-3 py-2.5">Vehicle No.</th>
                            <th class="px-3 py-2.5">Driver</th>
                            <th class="px-3 py-2.5">Date</th>
                            <th class="px-3 py-2.5">Tyres</th>
                            <th class="px-3 py-2.5">Critical</th>
                            <th class="px-3 py-2.5">Inspector</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="px-3 py-2.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                        @forelse ($recentInspections as $inspection)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-3 py-2.5 font-semibold text-slate-900 whitespace-nowrap">{{ $inspection->vehicle?->registration_no }}</td>
                                <td class="px-3 py-2.5 whitespace-nowrap">{{ $inspection->driver_name }}</td>
                                <td class="px-3 py-2.5 whitespace-nowrap tabular-nums">{{ $inspection->inspection_date?->format('d M Y') }}</td>
                                <td class="px-3 py-2.5 tabular-nums">{{ $inspection->total_tyres }}</td>
                                <td class="px-3 py-2.5 tabular-nums font-semibold {{ $inspection->critical_count > 0 ? 'text-rose-600' : 'text-slate-700' }}">{{ $inspection->critical_count }}</td>
                                <td class="px-3 py-2.5 whitespace-nowrap">{{ $inspection->inspector?->name ?? 'System' }}</td>
                                <td class="px-3 py-2.5 whitespace-nowrap"><x-status-badge :status="$inspection->status" /></td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                    <a href="{{ route('inspections.index') }}" class="apple-press inline-flex items-center px-2 py-0.5 rounded-md border border-slate-200 text-[11px] font-medium text-slate-700 hover:bg-slate-50">
                                        View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-xs text-slate-400">No inspections recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('drawers')
@if (auth()->user()->hasPermission('inspections', 'create'))
    <x-slide-drawer id="add-inspection-drawer" title="Log New Tyre Inspection" subtitle="Record field RTD & pressure inspection for a fleet vehicle">
        <form method="POST" action="{{ route('inspections.store') }}" data-ajax-form data-drawer-id="add-inspection-drawer" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Vehicle</label>
                <select name="vehicle_id" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#0A4DA2] focus:outline-none">
                    @foreach ($scopedVehicles as $v)
                        <option value="{{ $v->id }}">{{ $v->registration_no }} — {{ $v->category }}</option>
                    @endforeach
                </select>
                <p data-error-for="vehicle_id" class="hidden text-xs text-rose-600 mt-1"></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Driver Name</label>
                    <input type="text" name="driver_name" required placeholder="Ramesh K" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#0A4DA2] focus:outline-none">
                    <p data-error-for="driver_name" class="hidden text-xs text-rose-600 mt-1"></p>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Odometer (KM)</label>
                    <input type="number" name="odometer_km" required min="0" value="125000" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#0A4DA2] focus:outline-none">
                    <p data-error-for="odometer_km" class="hidden text-xs text-rose-600 mt-1"></p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Date</label>
                    <input type="date" name="inspection_date" required value="{{ now()->toDateString() }}" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#0A4DA2] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Avg RTD (mm)</label>
                    <input type="number" step="0.1" name="avg_rtd_mm" required value="7.8" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#0A4DA2] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Critical Tyres</label>
                    <input type="number" name="critical_count" required min="0" value="0" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#0A4DA2] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Inspection Notes</label>
                <textarea name="notes" rows="3" placeholder="Observations on tread wear, PSI, or sidewall..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#0A4DA2] focus:outline-none"></textarea>
            </div>

            <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" onclick="window.ATS.closeDrawer('add-inspection-drawer')" class="apple-press px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                    Cancel
                </button>
                <button type="submit" class="apple-press px-5 py-2 rounded-xl bg-[#0A4DA2] hover:bg-[#074799] text-xs font-semibold text-white shadow-xs cursor-pointer">
                    Save Inspection
                </button>
            </div>
        </form>
    </x-slide-drawer>
@endif
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ChartLib = window.Chart;
    if (!ChartLib) return;

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const animDuration = reduceMotion ? 0 : 650;

    // 1. RTD Distribution Donut
    const rtdCtx = document.getElementById('rtdDonutChart');
    if (rtdCtx) {
        new ChartLib(rtdCtx, {
            type: 'doughnut',
            data: {
                labels: ['<3mm critical', '4-5mm watch', '6-10mm moderate', '>10mm healthy'],
                datasets: [{
                    data: [{{ $rtdCritical }}, {{ $rtdWatch }}, {{ $rtdModerate }}, {{ $rtdHealthy }}],
                    backgroundColor: ['#E11D48', '#F59E0B', '#074799', '#10B981'],
                    borderWidth: 2,
                    borderColor: '#FFFFFF',
                    hoverOffset: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                animation: { duration: animDuration },
                plugins: {
                    legend: { display: false },
                    tooltip: { padding: 10, cornerRadius: 10 }
                }
            }
        });
    }

    // 2. Brand Share Horizontal Bar
    const brandCtx = document.getElementById('brandShareChart');
    if (brandCtx) {
        new ChartLib(brandCtx, {
            type: 'bar',
            data: {
                labels: @json(array_keys($brandShare)),
                datasets: [{
                    label: 'Tyres',
                    data: @json(array_values($brandShare)),
                    backgroundColor: ['#074799', '#0A4DA2', '#1565C0', '#1E88E5', '#93C5FD'],
                    borderRadius: 6,
                    barThickness: 18,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: animDuration },
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { color: '#F1F5F9' }, ticks: { font: { size: 11 }, precision: 0 } },
                    y: { grid: { display: false }, ticks: { font: { size: 11, weight: '600' }, color: '#334155' } }
                }
            }
        });
    }

    // 3. Tyre Life Cycle Vertical Bar
    const lifecycleCtx = document.getElementById('lifecycleBarChart');
    if (lifecycleCtx) {
        new ChartLib(lifecycleCtx, {
            type: 'bar',
            data: {
                labels: ['New', 'Running', 'Retread', 'Scrap'],
                datasets: [{
                    label: 'Tyres',
                    data: [
                        {{ $lifecycleCounts['new'] }},
                        {{ $lifecycleCounts['running'] }},
                        {{ $lifecycleCounts['retread'] }},
                        {{ $lifecycleCounts['scrap'] }}
                    ],
                    backgroundColor: ['#10B981', '#074799', '#F59E0B', '#E11D48'],
                    borderRadius: 8,
                    barPercentage: 0.55,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: animDuration },
                plugins: { legend: { display: false } },
                scales: {
                    y: { grid: { color: '#F1F5F9' }, ticks: { font: { size: 11 }, precision: 0 } },
                    x: { grid: { display: false }, ticks: { font: { size: 11, weight: '600' }, color: '#334155' } }
                }
            }
        });
    }

    // 4. Vehicle Health Semi-Donut Gauge
    const vehicleCtx = document.getElementById('vehicleHealthGauge');
    if (vehicleCtx) {
        new ChartLib(vehicleCtx, {
            type: 'doughnut',
            data: {
                labels: ['Healthy', 'Warning', 'Critical'],
                datasets: [{
                    data: [
                        {{ $vehicleHealth['healthy'] }},
                        {{ $vehicleHealth['warning'] }},
                        {{ $vehicleHealth['critical'] }}
                    ],
                    backgroundColor: ['#10B981', '#F59E0B', '#E11D48'],
                    borderWidth: 2,
                    borderColor: '#FFFFFF',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                rotation: -90,
                circumference: 180,
                cutout: '74%',
                animation: { duration: animDuration },
                plugins: {
                    legend: { display: false },
                    tooltip: { padding: 10, cornerRadius: 10 }
                }
            }
        });
    }

    // 5. Failure Analysis Vertical Bar
    const failureCtx = document.getElementById('failureBarChart');
    if (failureCtx) {
        new ChartLib(failureCtx, {
            type: 'bar',
            data: {
                labels: @json(collect($failureAnalysis)->pluck('label')->values()),
                datasets: [{
                    label: 'Incidents',
                    data: @json(collect($failureAnalysis)->pluck('count')->values()),
                    backgroundColor: ['#E11D48', '#10B981', '#F59E0B', '#6366F1'],
                    borderRadius: 6,
                    barPercentage: 0.55,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: animDuration },
                plugins: { legend: { display: false } },
                scales: {
                    y: { grid: { color: '#F1F5F9' }, ticks: { font: { size: 10 }, precision: 0 } },
                    x: { grid: { display: false }, ticks: { font: { size: 11, weight: '600' }, color: '#334155' } }
                }
            }
        });
    }

    // 6. Cost Per KM Smooth Area Chart + Month Selector
    const costCtx = document.getElementById('costPerKmChart');
    if (costCtx) {
        const trendData = @json($costTrend);
        new ChartLib(costCtx, {
            type: 'line',
            data: {
                labels: trendData.map(d => d.label),
                datasets: [{
                    label: 'Cost/KM (₹)',
                    data: trendData.map(d => d.costPerKm),
                    borderColor: '#074799',
                    backgroundColor: 'rgba(7, 71, 153, 0.12)',
                    borderWidth: 2.5,
                    tension: 0.4,
                    fill: true,
                    pointRadius: 3.5,
                    pointBackgroundColor: '#074799',
                    pointBorderColor: '#FFFFFF',
                    pointBorderWidth: 1.5,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: animDuration },
                plugins: { legend: { display: false } },
                scales: {
                    y: { grid: { color: '#F1F5F9' }, ticks: { font: { size: 10 } } },
                    x: { grid: { display: false }, ticks: { font: { size: 10 }, color: '#64748B' } }
                }
            }
        });
    }

    const monthSelector = document.getElementById('cost-month-selector');
    if (monthSelector) {
        monthSelector.addEventListener('change', async () => {
            const url = `${monthSelector.dataset.url}?month=${encodeURIComponent(monthSelector.value)}`;
            try {
                const res = await fetch(url, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) return;
                const data = await res.json();
                document.getElementById('cost-per-km-val').innerHTML = `&#8377;${Number(data.costPerKm || 0).toFixed(2)} <span class="text-[11px] font-normal text-slate-400">/ km</span>`;
                document.getElementById('metric-monthly-spend').innerHTML = `&#8377;${((data.monthlySpend || 0) / 100000).toFixed(1)}L`;
                document.getElementById('metric-retread-savings').innerHTML = `&#8377;${((data.retreadSavings || 0) / 100000).toFixed(1)}L`;
                document.getElementById('metric-replacement-cost').innerHTML = `&#8377;${((data.replacementCost || 0) / 100000).toFixed(1)}L`;
            } catch (_) {}
        });
    }
});
</script>
@endpush
