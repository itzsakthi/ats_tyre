@extends('layouts.admin')

@section('page-title', $dashboardTitle)

@section('content')
<div class="space-y-4">
    <!-- Top Context Bar -->
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs px-4 py-3 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="inline-flex items-center px-3.5 py-1.5 rounded-lg bg-[#074799] text-white text-sm font-bold tracking-tight shadow-2xs">
                {{ $dashboardTitle }}
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#0066b2] text-white text-xs sm:text-sm font-semibold tabular-nums">
                <span>Status as on :</span>
                <span id="dashboard-status-date">{{ $statusAsOn }}</span>
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#b8501c] text-white text-xs sm:text-sm font-semibold tabular-nums">
                <span>Last Visit :</span>
                <span id="dashboard-last-visit">{{ $lastVisit }}</span>
            </span>
        </div>

        <div class="flex items-center gap-2 text-xs text-slate-500">
            <span id="dashboard-loading-indicator" class="hidden inline-flex items-center gap-1.5 text-[#074799] font-medium">
                <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
                Updating...
            </span>
            <button
                type="button"
                id="dashboard-reset-filters"
                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 font-medium transition cursor-pointer"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                Reset Filters
            </button>
        </div>
    </div>

    <!-- 6 Dynamic Filters Bar -->
    <form id="dashboard-filters-form" class="bg-white rounded-xl border border-slate-200/80 shadow-xs p-3.5">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 {{ $isAdmin ? 'xl:grid-cols-6' : 'xl:grid-cols-4' }} gap-3">
            @if ($isAdmin)
                <div>
                    <label for="filter-tmc" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">TMC Name</label>
                    <select id="filter-tmc" name="tmc_id" class="dashboard-filter w-full rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-xs font-medium text-slate-800 focus:border-[#074799] focus:bg-white focus:outline-none">
                        <option value="">All TMCs</option>
                        @foreach ($filterOptions['tmcs'] as $tmc)
                            <option value="{{ $tmc->id }}" @selected($activeFilters['tmc_id'] === $tmc->id)>{{ $tmc->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-fleet" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Customer Name</label>
                    <select id="filter-fleet" name="fleet_id" class="dashboard-filter w-full rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-xs font-medium text-slate-800 focus:border-[#074799] focus:bg-white focus:outline-none">
                        <option value="">All Customers</option>
                        @foreach ($filterOptions['fleets'] as $fleet)
                            <option value="{{ $fleet->id }}" @selected($activeFilters['fleet_id'] === $fleet->id)>{{ $fleet->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label for="filter-location" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Location / Site</label>
                <select id="filter-location" name="location" class="dashboard-filter w-full rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-xs font-medium text-slate-800 focus:border-[#074799] focus:bg-white focus:outline-none">
                    <option value="">All Locations</option>
                    @foreach ($filterOptions['locations'] as $loc)
                        <option value="{{ $loc }}" @selected($activeFilters['location'] === $loc)>{{ $loc }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-vehicle-type" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Vehicle Type</label>
                <select id="filter-vehicle-type" name="vehicle_type" class="dashboard-filter w-full rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-xs font-medium text-slate-800 focus:border-[#074799] focus:bg-white focus:outline-none">
                    <option value="">All Vehicle Types</option>
                    @foreach ($filterOptions['vehicleTypes'] as $vType)
                        <option value="{{ $vType }}" @selected($activeFilters['vehicle_type'] === $vType)>{{ $vType }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-route" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Route</label>
                <select id="filter-route" name="route" class="dashboard-filter w-full rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-xs font-medium text-slate-800 focus:border-[#074799] focus:bg-white focus:outline-none">
                    <option value="">All Routes</option>
                    @foreach ($filterOptions['routes'] as $routeName)
                        <option value="{{ $routeName }}" @selected($activeFilters['route'] === $routeName)>{{ $routeName }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-axle-layout" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Vehicle Configuration</label>
                <select id="filter-axle-layout" name="axle_layout" class="dashboard-filter w-full rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-xs font-medium text-slate-800 focus:border-[#074799] focus:bg-white focus:outline-none">
                    <option value="">All Configurations</option>
                    @foreach ($filterOptions['axleLayouts'] as $layout)
                        <option value="{{ $layout }}" @selected($activeFilters['axle_layout'] === $layout)>{{ $layout }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </form>

    <!-- ROW 1: 4 Monthly Activity Bar Charts -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs p-4 flex flex-col">
            <h2 class="text-sm font-bold text-slate-800 text-center mb-2">ATS Visit</h2>
            <div class="relative h-52 w-full">
                <canvas id="chart-ats-visit"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs p-4 flex flex-col">
            <h2 class="text-sm font-bold text-slate-800 text-center mb-2">Total Vehicle Checked</h2>
            <div class="relative h-52 w-full">
                <canvas id="chart-total-vehicle-checked"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs p-4 flex flex-col">
            <h2 class="text-sm font-bold text-slate-800 text-center mb-2">Unique Vehicle Check</h2>
            <div class="relative h-52 w-full">
                <canvas id="chart-unique-vehicle-check"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs p-4 flex flex-col">
            <h2 class="text-sm font-bold text-slate-800 text-center mb-2">Tyres Checked</h2>
            <div class="relative h-52 w-full">
                <canvas id="chart-tyres-checked"></canvas>
            </div>
        </div>
    </div>

    <!-- ROW 2: 4 Tyre Health & Inventory Charts -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs p-4 flex flex-col">
            <h2 class="text-sm font-bold text-slate-800 text-center mb-2">Remaining Tread Depth</h2>
            <div class="relative h-56 w-full">
                <canvas id="chart-remaining-tread-depth"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs p-4 flex flex-col">
            <h2 class="text-sm font-bold text-slate-800 text-center mb-2">Retread Ratio</h2>
            <div class="relative h-56 w-full">
                <canvas id="chart-retread-ratio"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs p-4 flex flex-col">
            <h2 class="text-sm font-bold text-slate-800 text-center mb-2">Tyre Brand Ratio</h2>
            <div class="relative h-56 w-full">
                <canvas id="chart-tyre-brand-ratio"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs p-4 flex flex-col">
            <h2 class="text-sm font-bold text-slate-800 text-center mb-2">Tyre Stock</h2>
            <div class="relative h-56 w-full">
                <canvas id="chart-tyre-stock"></canvas>
            </div>
        </div>
    </div>

    <!-- ROW 3: 4 Pressure, Tyre Life & Rectification Charts -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs p-4 flex flex-col">
            <h2 class="text-sm font-bold text-slate-800 text-center mb-2">Inflation Pressure</h2>
            <div class="relative h-56 w-full">
                <canvas id="chart-inflation-pressure"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs p-4 flex flex-col">
            <h2 class="text-sm font-bold text-slate-800 text-center mb-2">Tyre Life - Completed</h2>
            <div class="relative h-56 w-full">
                <canvas id="chart-tyre-life-completed"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs p-4 flex flex-col">
            <h2 class="text-sm font-bold text-slate-800 text-center mb-2">Tyre Life - Projection</h2>
            <div class="relative h-56 w-full">
                <canvas id="chart-tyre-life-projection"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs p-4 flex flex-col">
            <h2 class="text-sm font-bold text-slate-800 text-center mb-2">Problem Vs Rectification</h2>
            <div class="relative h-56 w-full">
                <canvas id="chart-problem-vs-rectification"></canvas>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const initialCharts = @json($charts);
    const dashboardUrl = @json(route('dashboard'));
    const isAdmin = @json($isAdmin);

    const barValueLabelsPlugin = {
        id: 'barValueLabels',
        afterDatasetsDraw(chart) {
            const opts = chart.options.plugins?.barValueLabels;
            if (!opts || opts.enabled === false) return;

            const { ctx } = chart;
            const isHorizontal = chart.options.indexAxis === 'y';
            const mode = opts.mode || 'top';
            const suffix = opts.suffix || '';

            ctx.save();
            ctx.font = '600 10px Inter, system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';

            chart.data.datasets.forEach((dataset, datasetIndex) => {
                const meta = chart.getDatasetMeta(datasetIndex);
                if (meta.hidden) return;

                meta.data.forEach((element, index) => {
                    const rawVal = dataset.data[index];
                    if (rawVal === null || rawVal === undefined) return;
                    const num = Number(rawVal);
                    if (mode === 'inside' && num <= 0) return;

                    const label = `${num}${suffix}`;

                    if (mode === 'inside') {
                        const props = element.getProps(['x', 'y', 'base'], true);
                        const height = Math.abs(props.base - props.y);
                        if (height < 14) return;
                        ctx.fillStyle = opts.color || '#ffffff';
                        ctx.fillText(label, props.x, (props.y + props.base) / 2);
                    } else if (isHorizontal) {
                        const props = element.getProps(['x', 'y'], true);
                        ctx.fillStyle = opts.color || '#334155';
                        ctx.textAlign = 'left';
                        ctx.fillText(label, props.x + 5, props.y);
                        ctx.textAlign = 'center';
                    } else {
                        const props = element.getProps(['x', 'y'], true);
                        ctx.fillStyle = opts.color || '#1e293b';
                        ctx.textBaseline = 'bottom';
                        ctx.fillText(label, props.x, props.y - 4);
                        ctx.textBaseline = 'middle';
                    }
                });
            });

            ctx.restore();
        },
    };

    const pieSliceLabelsPlugin = {
        id: 'pieSliceLabels',
        afterDatasetsDraw(chart) {
            const opts = chart.options.plugins?.pieSliceLabels;
            if (!opts || opts.enabled === false) return;

            const { ctx } = chart;
            const meta = chart.getDatasetMeta(0);
            if (!meta || !meta.data.length) return;

            const data = chart.data.datasets[0].data.map(Number);
            const total = data.reduce((acc, v) => acc + v, 0);
            if (total <= 0) return;

            ctx.save();
            ctx.font = '700 10px Inter, system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';

            meta.data.forEach((arc, index) => {
                const value = data[index];
                if (value <= 0) return;
                const pct = Math.round((value / total) * 100);
                if (pct < 4) return;

                const { x, y, startAngle, endAngle, outerRadius } = arc.getProps(
                    ['x', 'y', 'startAngle', 'endAngle', 'outerRadius'],
                    true
                );
                const angle = (startAngle + endAngle) / 2;
                const radius = outerRadius * 0.62;
                const lx = x + Math.cos(angle) * radius;
                const ly = y + Math.sin(angle) * radius;

                ctx.fillStyle = '#ffffff';
                ctx.shadowColor = 'rgba(15, 23, 42, 0.45)';
                ctx.shadowBlur = 3;
                ctx.fillText(`${value}, ${pct}%`, lx, ly);
            });

            ctx.restore();
        },
    };

    const instances = {};

    function mountOrUpdate(key, canvasId, config) {
        if (instances[key]) {
            instances[key].destroy();
        }
        const ctx = document.getElementById(canvasId);
        if (!ctx) return;
        instances[key] = new Chart(ctx, config);
    }

    const baseFont = { family: 'Inter, system-ui, sans-serif', size: 10 };

    function renderAllCharts(data) {
        // 1. ATS Visit
        mountOrUpdate('atsVisit', 'chart-ats-visit', {
            type: 'bar',
            data: {
                labels: data.atsVisit.labels,
                datasets: [{
                    label: 'Visits',
                    data: data.atsVisit.values,
                    backgroundColor: '#0c5679',
                    borderRadius: 4,
                    barPercentage: 0.45,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 20 } },
                plugins: {
                    legend: { display: false },
                    barValueLabels: { enabled: true, mode: 'top' },
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0, font: baseFont }, grid: { color: '#f1f5f9' } },
                    x: { ticks: { font: baseFont }, grid: { display: false } },
                },
            },
            plugins: [barValueLabelsPlugin],
        });

        // 2. Total Vehicle Checked
        mountOrUpdate('totalVehicleChecked', 'chart-total-vehicle-checked', {
            type: 'bar',
            data: {
                labels: data.totalVehicleChecked.labels,
                datasets: [{
                    label: 'Vehicles',
                    data: data.totalVehicleChecked.values,
                    backgroundColor: '#0c5679',
                    borderRadius: 4,
                    barPercentage: 0.45,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 20 } },
                plugins: {
                    legend: { display: false },
                    barValueLabels: { enabled: true, mode: 'top' },
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0, font: baseFont }, grid: { color: '#f1f5f9' } },
                    x: { ticks: { font: baseFont }, grid: { display: false } },
                },
            },
            plugins: [barValueLabelsPlugin],
        });

        // 3. Unique Vehicle Check
        mountOrUpdate('uniqueVehicleCheck', 'chart-unique-vehicle-check', {
            type: 'bar',
            data: {
                labels: data.uniqueVehicleCheck.labels,
                datasets: [
                    {
                        label: 'Checked',
                        data: data.uniqueVehicleCheck.checked,
                        backgroundColor: '#0c5679',
                        barPercentage: 0.55,
                    },
                    {
                        label: 'Not Checked',
                        data: data.uniqueVehicleCheck.notChecked,
                        backgroundColor: '#e07030',
                        barPercentage: 0.55,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: baseFont } },
                    barValueLabels: { enabled: true, mode: 'inside' },
                },
                scales: {
                    x: { stacked: true, ticks: { font: baseFont }, grid: { display: false } },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0, font: baseFont }, grid: { color: '#f1f5f9' } },
                },
            },
            plugins: [barValueLabelsPlugin],
        });

        // 4. Tyres Checked
        mountOrUpdate('tyresChecked', 'chart-tyres-checked', {
            type: 'bar',
            data: {
                labels: data.tyresChecked.labels,
                datasets: [{
                    label: 'Tyres',
                    data: data.tyresChecked.values,
                    backgroundColor: '#0c5679',
                    borderRadius: 4,
                    barPercentage: 0.45,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 20 } },
                plugins: {
                    legend: { display: false },
                    barValueLabels: { enabled: true, mode: 'top' },
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0, font: baseFont }, grid: { color: '#f1f5f9' } },
                    x: { ticks: { font: baseFont }, grid: { display: false } },
                },
            },
            plugins: [barValueLabelsPlugin],
        });

        // 5. Remaining Tread Depth
        mountOrUpdate('remainingTreadDepth', 'chart-remaining-tread-depth', {
            type: 'pie',
            data: {
                labels: data.remainingTreadDepth.labels,
                datasets: [{
                    data: data.remainingTreadDepth.values,
                    backgroundColor: ['#dc2626', '#f59e0b', '#84cc16', '#15803d'],
                    borderColor: '#ffffff',
                    borderWidth: 2,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: baseFont } },
                    pieSliceLabels: { enabled: true },
                    tooltip: {
                        callbacks: {
                            label(ctx) {
                                const total = ctx.dataset.data.reduce((a, b) => a + b, 0) || 1;
                                const pct = Math.round((ctx.raw / total) * 100);
                                return `${ctx.label}: ${ctx.raw} (${pct}%)`;
                            },
                        },
                    },
                },
            },
            plugins: [pieSliceLabelsPlugin],
        });

        // 6. Retread Ratio
        mountOrUpdate('retreadRatio', 'chart-retread-ratio', {
            type: 'bar',
            data: {
                labels: data.retreadRatio.labels,
                datasets: [
                    {
                        label: 'New',
                        data: data.retreadRatio.new,
                        backgroundColor: '#0c5679',
                        barPercentage: 0.5,
                    },
                    {
                        label: 'Retread',
                        data: data.retreadRatio.retread,
                        backgroundColor: '#e07030',
                        barPercentage: 0.5,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: baseFont } },
                    barValueLabels: { enabled: true, mode: 'inside' },
                },
                scales: {
                    x: { stacked: true, ticks: { font: baseFont }, grid: { display: false } },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0, font: baseFont }, grid: { color: '#f1f5f9' } },
                },
            },
            plugins: [barValueLabelsPlugin],
        });

        // 7. Tyre Brand Ratio
        mountOrUpdate('tyreBrandRatio', 'chart-tyre-brand-ratio', {
            type: 'bar',
            data: {
                labels: data.tyreBrandRatio.labels,
                datasets: [
                    { label: 'AP', data: data.tyreBrandRatio.AP, backgroundColor: '#0c5679', barPercentage: 0.5 },
                    { label: 'BS', data: data.tyreBrandRatio.BS, backgroundColor: '#e07030', barPercentage: 0.5 },
                    { label: 'MI', data: data.tyreBrandRatio.MI, backgroundColor: '#15803d', barPercentage: 0.5 },
                    { label: 'MRF', data: data.tyreBrandRatio.MRF, backgroundColor: '#0284c7', barPercentage: 0.5 },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: baseFont } },
                    barValueLabels: { enabled: true, mode: 'inside' },
                },
                scales: {
                    x: { stacked: true, ticks: { font: baseFont }, grid: { display: false } },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0, font: baseFont }, grid: { color: '#f1f5f9' } },
                },
            },
            plugins: [barValueLabelsPlugin],
        });

        // 8. Tyre Stock
        mountOrUpdate('tyreStock', 'chart-tyre-stock', {
            type: 'pie',
            data: {
                labels: data.tyreStock.labels,
                datasets: [{
                    data: data.tyreStock.values,
                    backgroundColor: ['#0c5679', '#e07030', '#475569', '#16a34a', '#9333ea'],
                    borderColor: '#ffffff',
                    borderWidth: 2,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: { ...baseFont, size: 9 } } },
                    pieSliceLabels: { enabled: true },
                    tooltip: {
                        callbacks: {
                            label(ctx) {
                                const total = ctx.dataset.data.reduce((a, b) => a + b, 0) || 1;
                                const pct = Math.round((ctx.raw / total) * 100);
                                return `${ctx.label}: ${ctx.raw} (${pct}%)`;
                            },
                        },
                    },
                },
            },
            plugins: [pieSliceLabelsPlugin],
        });

        // 9. Inflation Pressure (100% stacked)
        mountOrUpdate('inflationPressure', 'chart-inflation-pressure', {
            type: 'bar',
            data: {
                labels: data.inflationPressure.labels,
                datasets: [
                    { label: 'Correct IP', data: data.inflationPressure.correct, backgroundColor: '#16a34a', barPercentage: 0.5 },
                    { label: 'Low IP', data: data.inflationPressure.low, backgroundColor: '#dc2626', barPercentage: 0.5 },
                    { label: 'High IP', data: data.inflationPressure.high, backgroundColor: '#eab308', barPercentage: 0.5 },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: baseFont } },
                    barValueLabels: { enabled: true, mode: 'inside', suffix: '%' },
                },
                scales: {
                    x: { stacked: true, ticks: { font: baseFont }, grid: { display: false } },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        max: 100,
                        ticks: { callback: (v) => `${v}%`, font: baseFont },
                        grid: { color: '#f1f5f9' },
                    },
                },
            },
            plugins: [barValueLabelsPlugin],
        });

        // 10. Tyre Life - Completed (Horizontal grouped)
        mountOrUpdate('tyreLifeCompleted', 'chart-tyre-life-completed', {
            type: 'bar',
            data: {
                labels: data.tyreLifeCompleted.brands,
                datasets: [
                    { label: 'Retread', data: data.tyreLifeCompleted.retread, backgroundColor: '#e07030', barPercentage: 0.7 },
                    { label: 'New', data: data.tyreLifeCompleted.new, backgroundColor: '#0c5679', barPercentage: 0.7 },
                ],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { right: 32 } },
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: baseFont } },
                    barValueLabels: { enabled: true, mode: 'top' },
                },
                scales: {
                    x: { beginAtZero: true, title: { display: true, text: 'Lakh KM', font: baseFont }, ticks: { font: baseFont }, grid: { color: '#f1f5f9' } },
                    y: { ticks: { font: baseFont }, grid: { display: false } },
                },
            },
            plugins: [barValueLabelsPlugin],
        });

        // 11. Tyre Life - Projection (Horizontal grouped)
        mountOrUpdate('tyreLifeProjection', 'chart-tyre-life-projection', {
            type: 'bar',
            data: {
                labels: data.tyreLifeProjection.brands,
                datasets: [
                    { label: 'Retread', data: data.tyreLifeProjection.retread, backgroundColor: '#e07030', barPercentage: 0.7 },
                    { label: 'New', data: data.tyreLifeProjection.new, backgroundColor: '#0c5679', barPercentage: 0.7 },
                ],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { right: 32 } },
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: baseFont } },
                    barValueLabels: { enabled: true, mode: 'top' },
                },
                scales: {
                    x: { beginAtZero: true, title: { display: true, text: 'Lakh KM', font: baseFont }, ticks: { font: baseFont }, grid: { color: '#f1f5f9' } },
                    y: { ticks: { font: baseFont }, grid: { display: false } },
                },
            },
            plugins: [barValueLabelsPlugin],
        });

        // 12. Problem Vs Rectification (Grouped stacked: Problem vs Not Rectified per month)
        const pvr = data.problemVsRectification;
        mountOrUpdate('problemVsRectification', 'chart-problem-vs-rectification', {
            type: 'bar',
            data: {
                labels: pvr.labels,
                datasets: [
                    { label: 'Inflation Pressure', data: pvr.problem.inflation, backgroundColor: '#0c5679', stack: 'Problem', barPercentage: 0.75 },
                    { label: 'Wear', data: pvr.problem.wear, backgroundColor: '#e07030', stack: 'Problem', barPercentage: 0.75 },
                    { label: 'Damages', data: pvr.problem.damages, backgroundColor: '#15803d', stack: 'Problem', barPercentage: 0.75 },
                    { label: 'Vehicle Parts', data: pvr.problem.vehicleParts, backgroundColor: '#0891b2', stack: 'Problem', barPercentage: 0.75 },
                    { label: 'Inflation Pressure (Open)', data: pvr.notRectified.inflation, backgroundColor: '#0c5679', stack: 'Not Rectified', barPercentage: 0.75 },
                    { label: 'Wear (Open)', data: pvr.notRectified.wear, backgroundColor: '#e07030', stack: 'Not Rectified', barPercentage: 0.75 },
                    { label: 'Damages (Open)', data: pvr.notRectified.damages, backgroundColor: '#15803d', stack: 'Not Rectified', barPercentage: 0.75 },
                    { label: 'Vehicle Parts (Open)', data: pvr.notRectified.vehicleParts, backgroundColor: '#0891b2', stack: 'Not Rectified', barPercentage: 0.75 },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 10,
                            font: { ...baseFont, size: 9 },
                            filter: (item) => !item.text.includes('(Open)'),
                        },
                    },
                    barValueLabels: { enabled: true, mode: 'inside' },
                    tooltip: {
                        callbacks: {
                            title(items) {
                                if (!items.length) return '';
                                const item = items[0];
                                return `${item.label} — ${item.dataset.stack}`;
                            },
                        },
                    },
                },
                scales: {
                    x: { stacked: true, ticks: { font: baseFont }, grid: { display: false } },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0, font: baseFont }, grid: { color: '#f1f5f9' } },
                },
            },
            plugins: [barValueLabelsPlugin],
        });
    }

    renderAllCharts(initialCharts);

    // Live AJAX filtering
    const form = document.getElementById('dashboard-filters-form');
    const loadingEl = document.getElementById('dashboard-loading-indicator');
    const lastVisitEl = document.getElementById('dashboard-last-visit');
    const resetBtn = document.getElementById('dashboard-reset-filters');
    const tmcSelect = document.getElementById('filter-tmc');
    const fleetSelect = document.getElementById('filter-fleet');

    async function reloadDashboard(tmcChanged = false) {
        const params = new URLSearchParams(new FormData(form));
        for (const [key, val] of [...params.entries()]) {
            if (!val) params.delete(key);
        }

        if (loadingEl) loadingEl.classList.remove('hidden');

        try {
            const url = params.toString() ? `${dashboardUrl}?${params.toString()}` : dashboardUrl;
            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) return;
            const payload = await response.json();

            if (lastVisitEl && payload.lastVisit) {
                lastVisitEl.textContent = payload.lastVisit;
            }

            if (isAdmin && tmcChanged && fleetSelect && Array.isArray(payload.fleets)) {
                const currentFleet = fleetSelect.value;
                fleetSelect.innerHTML = '<option value="">All Customers</option>';
                payload.fleets.forEach((f) => {
                    const opt = document.createElement('option');
                    opt.value = f.id;
                    opt.textContent = f.name;
                    if (String(f.id) === currentFleet) opt.selected = true;
                    fleetSelect.appendChild(opt);
                });
            }

            if (payload.charts) {
                renderAllCharts(payload.charts);
            }
        } finally {
            if (loadingEl) loadingEl.classList.add('hidden');
        }
    }

    form.querySelectorAll('.dashboard-filter').forEach((select) => {
        select.addEventListener('change', (e) => {
            const isTmc = e.target === tmcSelect;
            if (isTmc && fleetSelect) {
                fleetSelect.value = '';
            }
            reloadDashboard(isTmc);
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            form.querySelectorAll('.dashboard-filter').forEach((select) => {
                select.value = '';
            });
            reloadDashboard(true);
        });
    }
});
</script>
@endpush
