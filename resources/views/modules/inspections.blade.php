@extends('layouts.admin')

@section('page-title', 'Inspections')

@section('content')
@php
    $canCreate = auth()->user()->hasPermission('inspections', 'create');
    $canUpdate = auth()->user()->hasPermission('inspections', 'update');
@endphp

<div class="space-y-5">
    <!-- Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Fleet Management</h1>

        @if ($canCreate)
            <button
                type="button"
                id="btn-add-inspection"
                class="apple-press inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#5B5CE6] hover:bg-[#4B4CD6] text-white text-sm font-semibold shadow-sm transition-colors cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Add Inspection</span>
            </button>
        @endif
    </div>

    <!-- Inspections List Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Inspections List</h2>
                <p class="text-xs font-semibold text-emerald-600 mt-0.5 tabular-nums">
                    Active Alerts <span id="inspections-active-alerts">{{ str_pad((string) $activeAlertsCount, 2, '0', STR_PAD_LEFT) }}</span>
                </p>
            </div>

            <form id="inspections-filter-form" data-url="{{ route('inspections.index') }}" class="flex flex-wrap items-center gap-2">
                <div class="relative w-full sm:w-56">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.35-4.35"/>
                        </svg>
                    </span>
                    <input
                        id="inspections-search"
                        name="search"
                        type="search"
                        value="{{ request('search') }}"
                        placeholder="Search"
                        autocomplete="off"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/80 pl-9 pr-3 py-1.5 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:bg-white focus:outline-none"
                    >
                </div>

                <select
                    name="status"
                    aria-label="Filter by Status"
                    class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-[#5B5CE6] focus:bg-white focus:outline-none cursor-pointer"
                >
                    <option value="">All Status</option>
                    <option value="done" @selected(request('status') === 'done')>Done</option>
                    <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                    <option value="in_progress" @selected(request('status') === 'in_progress')>In Progress</option>
                    <option value="approved" @selected(request('status') === 'approved')>Approved</option>
                </select>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3 w-10">
                            <input
                                id="inspections-select-all"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-[#5B5CE6] focus:ring-[#5B5CE6]/30 cursor-pointer"
                                aria-label="Select all inspections"
                            >
                        </th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Vehicle</th>
                        <th class="px-4 py-3">Driver</th>
                        <th class="px-4 py-3">KM</th>
                        <th class="px-4 py-3">Tyres</th>
                        <th class="px-4 py-3">RTD Avg</th>
                        <th class="px-4 py-3">Critical</th>
                        <th class="px-4 py-3">Inspector</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="inspections-table-body" class="divide-y divide-slate-100 text-slate-700 bg-white">
                    @include('modules.partials.inspections-table-body', ['inspections' => $inspections])
                </tbody>
            </table>
        </div>

        <div class="px-5 py-3.5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500">
            <span>Showing data {{ $inspections->firstItem() ?? 0 }} to {{ $inspections->lastItem() ?? 0 }} of {{ $inspections->total() }} entries</span>
            <div id="inspections-pagination">
                @if ($inspections->hasPages())
                    {{ $inspections->onEachSide(1)->links() }}
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('drawers')
@if ($canCreate || $canUpdate)
    <!-- Wide Responsive Slide-Over Drawer for Inspection Entry Form -->
    <div
        id="inspection-entry-drawer"
        data-drawer-root
        aria-hidden="true"
        class="fixed inset-0 z-50 hidden pointer-events-none"
    >
        <div
            data-drawer-backdrop
            onclick="window.ATS.closeDrawer('inspection-entry-drawer')"
            class="apple-backdrop fixed inset-0 bg-slate-900/40 backdrop-blur-xs opacity-0"
        ></div>

        <div class="fixed inset-y-0 right-0 flex max-w-full pl-4 sm:pl-10">
            <div
                data-drawer-panel
                class="apple-drawer-panel pointer-events-auto w-screen max-w-full sm:max-w-2xl translate-x-full bg-white shadow-2xl flex flex-col border-l border-slate-200/70"
            >
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-white/95 backdrop-blur-md sticky top-0 z-10">
                    <div>
                        <h2 id="inspection-drawer-title" class="text-base font-semibold text-slate-900 tracking-tight">Inspection Entry Form</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Select vehicle to render 2D axle layout &amp; inspect each tyre</p>
                    </div>
                    <button
                        type="button"
                        onclick="window.ATS.closeDrawer('inspection-entry-drawer')"
                        class="apple-press rounded-lg p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer"
                        aria-label="Close drawer"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form id="inspection-entry-form" method="POST" action="{{ route('inspections.store') }}" enctype="multipart/form-data" class="flex-1 flex flex-col overflow-hidden">
                    @csrf
                    <input type="hidden" id="insp-method" name="_method" value="POST">

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-5">
                        <!-- Top Vehicle & Inspector Metadata -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Fleet / Customer Name</label>
                                <input
                                    type="text"
                                    name="fleet_name"
                                    id="insp-fleet-name"
                                    placeholder="Enter Customer Name"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Vehicle Number</label>
                                <select
                                    name="vehicle_id"
                                    id="insp-vehicle-id"
                                    required
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white focus:border-[#5B5CE6] focus:outline-none"
                                >
                                    <option value="">Select Vehicle Number</option>
                                    @foreach ($vehicles as $v)
                                        <option value="{{ $v->id }}">{{ $v->registration_no }} — {{ $v->category }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Driver Name</label>
                                <input
                                    type="text"
                                    name="driver_name"
                                    id="insp-driver-name"
                                    required
                                    placeholder="Enter Driver Name"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                                >
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Date</label>
                                    <input
                                        type="date"
                                        name="inspection_date"
                                        id="insp-date"
                                        required
                                        value="{{ now()->toDateString() }}"
                                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                                    >
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Time</label>
                                    <input
                                        type="text"
                                        name="inspection_time"
                                        id="insp-time"
                                        value="{{ now()->format('h:i A') }}"
                                        placeholder="06:00 PM"
                                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                                    >
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Speedometer KM</label>
                                <input
                                    type="number"
                                    name="odometer_km"
                                    id="insp-odometer-km"
                                    required
                                    min="0"
                                    placeholder="Enter Speedometer KM"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Prepared By (Inspector)</label>
                                <input
                                    type="text"
                                    name="inspector_name"
                                    id="insp-inspector-name"
                                    value="{{ auth()->user()->name }}"
                                    placeholder="Enter Prepared By (Inspector)"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Location</label>
                                <input
                                    type="text"
                                    name="location"
                                    id="insp-location"
                                    placeholder="e.g. Chennai Hub"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Recommended PSI</label>
                                <input
                                    type="number"
                                    name="recommended_psi"
                                    id="insp-recommended-psi"
                                    value="100"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                                >
                            </div>
                        </div>

                        <!-- Interactive 2D Top-Down Tyre Grid -->
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-xs font-bold text-slate-900">Tyre Grid — Select a position to fill details</h3>
                                    <p id="insp-grid-subtitle" class="text-[11px] text-slate-500">Select a vehicle above to load its axle layout</p>
                                </div>
                                <div class="flex items-center gap-2 text-[10px] font-semibold">
                                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Good</span>
                                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Watch</span>
                                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Critical</span>
                                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span> Unfilled</span>
                                </div>
                            </div>

                            <div id="insp-axle-grid-container" class="py-3 flex flex-col items-center gap-3 min-h-[120px] justify-center">
                                <span class="text-xs text-slate-400">Choose a Vehicle Number to render the interactive 2D truck axle diagram.</span>
                            </div>
                        </div>

                        <!-- Tyre Position Details Sub-Panel -->
                        <div id="insp-slot-editor" class="hidden rounded-2xl border border-indigo-200 bg-white p-4 space-y-4 shadow-xs">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                <h4 class="text-xs font-bold text-slate-900">
                                    Tyre Position Details — <span id="slot-editor-badge" class="text-[#5B5CE6]"></span>
                                </h4>
                                <span id="slot-editor-status-pill" class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">Unfilled</span>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-700 mb-1">Position</label>
                                    <input type="text" id="slot-position" readonly class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-700 mb-1">Brand</label>
                                    <select id="slot-brand" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        <option value="">Select Brand</option>
                                        @foreach (['Apollo', 'Bridgestone', 'CEAT', 'MRF', 'JK Tyre', 'BKT', 'Michelin'] as $b)
                                            <option value="{{ $b }}">{{ $b }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-700 mb-1">Type</label>
                                    <select id="slot-type" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        <option value="Original">Original</option>
                                        <option value="Retread">Retread</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-700 mb-1">PSI</label>
                                    <input type="number" id="slot-psi" min="0" max="200" placeholder="e.g. 95" class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-700 mb-1">RTD (mm)</label>
                                    <input type="number" id="slot-rtd" step="0.1" min="0" max="30" placeholder="e.g. 7.5" class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-700 mb-1">Condition</label>
                                    <select id="slot-condition" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        <option value="healthy">Good</option>
                                        <option value="watch">Watchlist</option>
                                        <option value="critical">Critical</option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-700 mb-1">Damage Type</label>
                                    <select id="slot-damage-type" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                        <option value="">None</option>
                                        <option value="Alignment Wear">Alignment Wear</option>
                                        <option value="Uneven Wear">Uneven Wear</option>
                                        <option value="Sidewall Damage">Sidewall Damage</option>
                                        <option value="Puncture">Puncture</option>
                                        <option value="Dual Mismatch">Dual Mismatch</option>
                                        <option value="Mechanical Damage">Mechanical Damage</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-700 mb-1">Tyre Image</label>
                                    <input type="file" id="slot-image" accept="image/*" class="w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-[#5B5CE6] hover:file:bg-indigo-100">
                                    <p id="slot-image-name" class="text-[10px] text-slate-400 mt-0.5 truncate"></p>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-medium text-slate-700 mb-1">Remarks</label>
                                <textarea id="slot-remarks" rows="2" placeholder="Enter details for this tyre position..." class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs"></textarea>
                            </div>
                        </div>

                        <!-- Observations, Recommendations, Work Done Checkboxes -->
                        <div class="space-y-4 pt-1">
                            <div>
                                <h4 class="text-xs font-bold text-slate-800 mb-2">Observations</h4>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs text-slate-700">
                                    @foreach (['High Pressure', 'Low Pressure', 'Alignment Wear', 'Dual Mismatch', 'Puncture', 'Sidewall Damage', 'Uneven Wear', 'Mechanical Damage'] as $obs)
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" data-slot-obs value="{{ $obs }}" class="h-3.5 w-3.5 rounded border-slate-300 text-[#5B5CE6]">
                                            <span>{{ $obs }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <h4 class="text-xs font-bold text-slate-800 mb-2">Recommendations</h4>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs text-slate-700">
                                    @foreach (['Check Alignment', 'Rotate Tyres', 'Repair Tyres', 'Remove Wornout', 'Mechanical Check'] as $rec)
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" data-slot-rec value="{{ $rec }}" class="h-3.5 w-3.5 rounded border-slate-300 text-[#5B5CE6]">
                                            <span>{{ $rec }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <h4 class="text-xs font-bold text-slate-800 mb-2">Work Done</h4>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs text-slate-700">
                                    @foreach (['Pressure Correction', 'Valve Cap Fitted'] as $wd)
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" data-slot-work value="{{ $wd }}" class="h-3.5 w-3.5 rounded border-slate-300 text-[#5B5CE6]">
                                            <span>{{ $wd }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">General Comments / Notes</label>
                                <textarea name="notes" id="insp-notes" rows="2" placeholder="Overall inspection comments..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="px-6 py-3.5 border-t border-slate-100 bg-white flex items-center justify-end gap-2">
                        <button
                            type="button"
                            onclick="window.ATS.closeDrawer('inspection-entry-drawer')"
                            class="apple-press px-5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-[#5B5CE6] hover:bg-slate-50 cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            id="insp-submit-btn"
                            class="apple-press px-6 py-2 rounded-xl bg-[#5B5CE6] hover:bg-[#4B4CD6] text-white text-xs font-semibold shadow-sm cursor-pointer"
                        >
                            Submit Inspection
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const thresholds = @json($thresholds);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const filterForm = document.getElementById('inspections-filter-form');
    const searchInput = document.getElementById('inspections-search');
    const tableBody = document.getElementById('inspections-table-body');
    const paginationEl = document.getElementById('inspections-pagination');
    const activeAlertsEl = document.getElementById('inspections-active-alerts');
    const selectAll = document.getElementById('inspections-select-all');

    let searchTimer = null;
    async function fetchInspections(urlOverride = null) {
        if (!filterForm || !tableBody) return;
        const params = new URLSearchParams(new FormData(filterForm));
        const url = urlOverride || `${filterForm.dataset.url}?${params.toString()}`;
        try {
            const res = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            if (res.ok) {
                tableBody.innerHTML = data.html;
                if (paginationEl) paginationEl.innerHTML = data.pagination || '';
                if (activeAlertsEl && data.activeAlertsCount !== undefined) {
                    activeAlertsEl.textContent = String(data.activeAlertsCount).padStart(2, '0');
                }
            }
        } catch (err) {
            console.error(err);
        }
    }

    searchInput?.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => fetchInspections(), 260);
    });
    filterForm?.querySelector('select')?.addEventListener('change', () => fetchInspections());
    paginationEl?.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (!link) return;
        e.preventDefault();
        fetchInspections(link.href);
    });
    selectAll?.addEventListener('change', () => {
        document.querySelectorAll('[data-inspection-checkbox]').forEach((cb) => {
            cb.checked = selectAll.checked;
        });
    });

    // Interactive Axle-Grid State
    const formEl = document.getElementById('inspection-entry-form');
    const methodEl = document.getElementById('insp-method');
    const drawerTitle = document.getElementById('inspection-drawer-title');
    const vehicleSelect = document.getElementById('insp-vehicle-id');
    const gridContainer = document.getElementById('insp-axle-grid-container');
    const gridSubtitle = document.getElementById('insp-grid-subtitle');
    const slotEditor = document.getElementById('insp-slot-editor');

    let currentAxles = [];
    let slotStates = {}; // keyed by slot code e.g. 'P1 FR'
    let activeSlotCode = null;

    function computeCondition(rtd, psi, damageType, obs) {
        const hasSidewall = damageType === 'Sidewall Damage' || (obs || []).includes('Sidewall Damage');
        const r = parseFloat(rtd);
        const p = parseInt(psi, 10);
        if (isNaN(r)) return null;
        if (r < thresholds.critical_rtd_mm || hasSidewall) return 'critical';
        if (r <= thresholds.watchlist_rtd_max_mm || (!isNaN(p) && p > 0 && (p < thresholds.min_psi || p > thresholds.max_psi))) return 'watch';
        return 'healthy';
    }

    function renderAxleGrid() {
        if (!gridContainer) return;
        if (!currentAxles.length) {
            gridContainer.innerHTML = '<span class="text-xs text-slate-400">Choose a Vehicle Number to render the interactive 2D truck axle diagram.</span>';
            return;
        }

        const slotButton = (slot) => {
            const st = slotStates[slot.code] || {};
            const filled = st.rtd_mm !== undefined && st.rtd_mm !== '' && st.psi !== undefined && st.psi !== '';
            const cond = filled ? (st.condition || computeCondition(st.rtd_mm, st.psi, st.damage_type, st.observations)) : null;
            const isActive = activeSlotCode === slot.code;

            let colorClass = 'bg-slate-100 border-slate-300 text-slate-600 hover:border-slate-400';
            if (cond === 'healthy') colorClass = 'bg-emerald-50 border-emerald-500 text-emerald-800';
            else if (cond === 'watch') colorClass = 'bg-amber-50 border-amber-500 text-amber-800';
            else if (cond === 'critical') colorClass = 'bg-rose-50 border-rose-500 text-rose-800';

            const ringClass = isActive ? 'ring-2 ring-[#5B5CE6] ring-offset-1 shadow-sm' : '';
            const rtdText = filled ? `${Number(st.rtd_mm).toFixed(1)}mm` : 'Tap';
            const psiText = filled ? `${st.psi} PSI` : slot.code;

            return `
                <button
                    type="button"
                    data-select-slot="${slot.code}"
                    class="apple-press w-20 sm:w-24 rounded-xl border-2 px-2 py-1.5 text-center transition-all cursor-pointer ${colorClass} ${ringClass}"
                >
                    <div class="text-[10px] font-bold leading-tight">${slot.num} · ${slot.code.replace(/^P\d+\s*/, '') || slot.code}</div>
                    <div class="text-[11px] font-extrabold tabular-nums mt-0.5">${rtdText}</div>
                    <div class="text-[9px] opacity-80 truncate">${psiText}</div>
                </button>
            `;
        };

        gridContainer.innerHTML = `
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">▲ Front Side</div>
            <div class="w-full max-w-md space-y-3">
                ${currentAxles.map((axle) => `
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 justify-end flex-1">
                            ${axle.left.map(slotButton).join('')}
                        </div>
                        <div class="w-16 sm:w-20 flex flex-col items-center justify-center shrink-0">
                            <div class="w-full h-1.5 bg-slate-300 rounded-full relative">
                                <span class="absolute left-1/2 -translate-x-1/2 -top-2.5 bg-white border border-slate-300 text-[9px] font-bold text-slate-600 px-1.5 rounded-full">${axle.track}</span>
                            </div>
                            <span class="text-[9px] text-slate-400 mt-1 text-center leading-tight">${axle.name}</span>
                        </div>
                        <div class="flex items-center gap-1.5 justify-start flex-1">
                            ${axle.right.map(slotButton).join('')}
                        </div>
                    </div>
                `).join('')}
            </div>
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mt-1">▼ Rear Side</div>
        `;
    }

    function saveCurrentSlotFromEditor() {
        if (!activeSlotCode) return;
        const st = slotStates[activeSlotCode] || { slot_position: activeSlotCode };
        st.brand = document.getElementById('slot-brand').value;
        st.tyre_type = document.getElementById('slot-type').value;
        st.psi = document.getElementById('slot-psi').value;
        st.rtd_mm = document.getElementById('slot-rtd').value;
        st.damage_type = document.getElementById('slot-damage-type').value;
        st.remarks = document.getElementById('slot-remarks').value;
        st.observations = Array.from(document.querySelectorAll('[data-slot-obs]:checked')).map((el) => el.value);
        st.recommendations = Array.from(document.querySelectorAll('[data-slot-rec]:checked')).map((el) => el.value);
        st.work_done = Array.from(document.querySelectorAll('[data-slot-work]:checked')).map((el) => el.value);
        st.condition = document.getElementById('slot-condition').value;

        const fileInput = document.getElementById('slot-image');
        if (fileInput?.files?.length) {
            st.imageFile = fileInput.files[0];
        }

        slotStates[activeSlotCode] = st;
    }

    function openSlotEditor(code) {
        if (activeSlotCode && activeSlotCode !== code) {
            saveCurrentSlotFromEditor();
        }
        activeSlotCode = code;
        const st = slotStates[code] || { slot_position: code };

        slotEditor?.classList.remove('hidden');
        document.getElementById('slot-editor-badge').textContent = code;
        document.getElementById('slot-position').value = code;
        document.getElementById('slot-brand').value = st.brand || '';
        document.getElementById('slot-type').value = st.tyre_type || 'Original';
        document.getElementById('slot-psi').value = st.psi ?? '';
        document.getElementById('slot-rtd').value = st.rtd_mm ?? '';
        document.getElementById('slot-damage-type').value = st.damage_type || '';
        document.getElementById('slot-remarks').value = st.remarks || '';
        document.getElementById('slot-image').value = '';
        document.getElementById('slot-image-name').textContent = st.imageFile ? st.imageFile.name : (st.existing_image_path ? 'Existing image attached' : '');

        const autoCond = computeCondition(st.rtd_mm, st.psi, st.damage_type, st.observations) || 'healthy';
        document.getElementById('slot-condition').value = st.condition || autoCond;

        const obsSet = new Set(st.observations || []);
        document.querySelectorAll('[data-slot-obs]').forEach((cb) => { cb.checked = obsSet.has(cb.value); });

        const recSet = new Set(st.recommendations || []);
        document.querySelectorAll('[data-slot-rec]').forEach((cb) => { cb.checked = recSet.has(cb.value); });

        const workSet = new Set(st.work_done || []);
        document.querySelectorAll('[data-slot-work]').forEach((cb) => { cb.checked = workSet.has(cb.value); });

        updateSlotStatusPill();
        renderAxleGrid();
    }

    function updateSlotStatusPill() {
        const pill = document.getElementById('slot-editor-status-pill');
        const rtd = document.getElementById('slot-rtd').value;
        const psi = document.getElementById('slot-psi').value;
        const dmg = document.getElementById('slot-damage-type').value;
        const obs = Array.from(document.querySelectorAll('[data-slot-obs]:checked')).map((el) => el.value);
        const cond = computeCondition(rtd, psi, dmg, obs);
        if (cond) {
            document.getElementById('slot-condition').value = cond;
            pill.textContent = cond === 'healthy' ? 'Good' : (cond === 'watch' ? 'Watchlist' : 'Critical');
            pill.className = 'text-[11px] font-semibold px-2.5 py-0.5 rounded-full ' + (
                cond === 'healthy' ? 'bg-emerald-100 text-emerald-700' :
                cond === 'watch' ? 'bg-amber-100 text-amber-700' :
                'bg-rose-100 text-rose-700'
            );
        } else {
            pill.textContent = 'Unfilled';
            pill.className = 'text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600';
        }
    }

    ['slot-rtd', 'slot-psi', 'slot-damage-type'].forEach((id) => {
        document.getElementById(id)?.addEventListener('input', () => {
            updateSlotStatusPill();
            saveCurrentSlotFromEditor();
            renderAxleGrid();
        });
    });

    document.querySelectorAll('[data-slot-obs], [data-slot-rec], [data-slot-work]').forEach((cb) => {
        cb.addEventListener('change', () => {
            if (activeSlotCode) {
                updateSlotStatusPill();
                saveCurrentSlotFromEditor();
                renderAxleGrid();
            }
        });
    });

    gridContainer?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-select-slot]');
        if (!btn) return;
        openSlotEditor(btn.dataset.selectSlot);
    });

    async function loadVehicleContext(vehicleId, prefillItems = null) {
        if (!vehicleId) {
            currentAxles = [];
            slotStates = {};
            activeSlotCode = null;
            slotEditor?.classList.add('hidden');
            renderAxleGrid();
            return;
        }
        try {
            const res = await fetch(`/inspections/vehicle-context/${vehicleId}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            if (!res.ok) return;

            if (!prefillItems) {
                document.getElementById('insp-fleet-name').value = data.vehicle.fleet_name || '';
                document.getElementById('insp-driver-name').value = data.vehicle.driver_name || '';
                document.getElementById('insp-odometer-km').value = data.vehicle.odometer_km ?? 0;
                document.getElementById('insp-location').value = data.vehicle.location || '';
            }

            currentAxles = data.axles || [];
            gridSubtitle.textContent = `${data.vehicle.registration_no} (${data.vehicle.type} ${data.vehicle.layout}) — Click any tyre to inspect`;
            slotStates = {};

            const mounted = data.mounted_tyres || {};
            currentAxles.forEach((axle) => {
                [...axle.left, ...axle.right].forEach((slot) => {
                    const m = mounted[slot.code];
                    slotStates[slot.code] = {
                        slot_position: slot.code,
                        tyre_id: m?.tyre_id || null,
                        brand: m?.brand || '',
                        tyre_type: m?.tyre_type || 'Original',
                        rtd_mm: m ? m.rtd_mm : '',
                        psi: m ? m.psi : '',
                        condition: m ? computeCondition(m.rtd_mm, m.psi, '', []) : null,
                        observations: [],
                        recommendations: [],
                        work_done: [],
                    };
                });
            });

            if (Array.isArray(prefillItems)) {
                prefillItems.forEach((item) => {
                    const key = Object.keys(slotStates).find((k) => k.toUpperCase() === String(item.slot_position).toUpperCase() || k.startsWith(String(item.slot_position).toUpperCase() + ' '));
                    const targetKey = key || item.slot_position;
                    slotStates[targetKey] = {
                        slot_position: targetKey,
                        tyre_id: item.tyre_id || slotStates[targetKey]?.tyre_id || null,
                        brand: item.brand || '',
                        tyre_type: item.tyre_type || 'Original',
                        rtd_mm: item.rtd_mm,
                        psi: item.psi,
                        condition: item.condition,
                        damage_type: item.damage_type || '',
                        existing_image_path: item.image_path || '',
                        remarks: item.remarks || '',
                        observations: item.observations || [],
                        recommendations: item.recommendations || [],
                        work_done: item.work_done || [],
                    };
                });
            }

            const firstCode = currentAxles[0]?.left?.[0]?.code || currentAxles[0]?.right?.[0]?.code;
            renderAxleGrid();
            if (firstCode) openSlotEditor(firstCode);
        } catch (err) {
            console.error(err);
        }
    }

    vehicleSelect?.addEventListener('change', () => loadVehicleContext(vehicleSelect.value));

    document.getElementById('btn-add-inspection')?.addEventListener('click', () => {
        formEl.reset();
        formEl.action = "{{ route('inspections.store') }}";
        methodEl.value = 'POST';
        drawerTitle.textContent = 'Inspection Entry Form';
        document.getElementById('insp-date').value = "{{ now()->toDateString() }}";
        document.getElementById('insp-time').value = "{{ now()->format('h:i A') }}";
        document.getElementById('insp-inspector-name').value = "{{ auth()->user()->name }}";
        document.getElementById('insp-recommended-psi').value = '100';
        currentAxles = [];
        slotStates = {};
        activeSlotCode = null;
        slotEditor?.classList.add('hidden');
        renderAxleGrid();
        window.ATS.openDrawer('inspection-entry-drawer');
    });

    // Submit Inspection via FormData
    formEl?.addEventListener('submit', async (e) => {
        e.preventDefault();
        saveCurrentSlotFromEditor();

        const submitBtn = document.getElementById('insp-submit-btn');
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-70');

        try {
            const fd = new FormData(formEl);
            let idx = 0;
            Object.values(slotStates).forEach((st) => {
                if (st.rtd_mm === '' && st.psi === '') return;
                fd.append(`items[${idx}][slot_position]`, st.slot_position);
                if (st.tyre_id) fd.append(`items[${idx}][tyre_id]`, st.tyre_id);
                if (st.brand) fd.append(`items[${idx}][brand]`, st.brand);
                if (st.tyre_type) fd.append(`items[${idx}][tyre_type]`, st.tyre_type);
                fd.append(`items[${idx}][rtd_mm]`, st.rtd_mm || 0);
                fd.append(`items[${idx}][psi]`, st.psi || 0);
                if (st.condition) fd.append(`items[${idx}][condition]`, st.condition);
                if (st.damage_type) fd.append(`items[${idx}][damage_type]`, st.damage_type);
                if (st.existing_image_path) fd.append(`items[${idx}][existing_image_path]`, st.existing_image_path);
                if (st.remarks) fd.append(`items[${idx}][remarks]`, st.remarks);
                (st.observations || []).forEach((v) => fd.append(`items[${idx}][observations][]`, v));
                (st.recommendations || []).forEach((v) => fd.append(`items[${idx}][recommendations][]`, v));
                (st.work_done || []).forEach((v) => fd.append(`items[${idx}][work_done][]`, v));
                if (st.imageFile) {
                    fd.append(`item_images[${idx}]`, st.imageFile);
                }
                idx++;
            });

            if (idx === 0) {
                window.dynaura?.error({ title: 'Missing tyre data', description: 'Please fill at least one tyre position in the grid.' });
                return;
            }

            const res = await fetch(formEl.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrf,
                },
                body: fd,
            });

            const payload = await res.json().catch(() => ({}));
            if (!res.ok) {
                window.dynaura?.error({ title: 'Validation error', description: payload.message || 'Please check required fields.' });
                return;
            }

            window.dynaura?.success({ title: 'Success', description: payload.message || 'Inspection saved.' });
            window.ATS.closeDrawer('inspection-entry-drawer');
            fetchInspections();
        } catch (err) {
            window.dynaura?.error({ title: 'Network error', description: 'Could not reach server.' });
        } finally {
            submitBtn.disabled = false;
            submitBtn.classList.remove('opacity-70');
        }
    });

    // Approve / Edit / Delete row actions
    document.addEventListener('click', async (e) => {
        const approveBtn = e.target.closest('[data-approve-inspection]');
        if (approveBtn) {
            const id = approveBtn.dataset.approveInspection;
            const res = await fetch(`/inspections/${id}/approve`, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf },
            });
            const payload = await res.json().catch(() => ({}));
            if (res.ok) {
                window.dynaura?.success({ title: 'Approved', description: payload.message || 'Inspection approved.' });
                fetchInspections();
            } else {
                window.dynaura?.error({ title: 'Error', description: payload.message || 'Could not approve.' });
            }
            return;
        }

        const editBtn = e.target.closest('[data-edit-inspection]');
        if (editBtn) {
            const id = editBtn.dataset.editInspection;
            const res = await fetch(`/inspections/${id}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            if (!res.ok) return;

            const insp = data.inspection;
            formEl.reset();
            formEl.action = `/inspections/${insp.id}`;
            methodEl.value = 'PUT';
            drawerTitle.textContent = 'Edit Inspection Entry';

            document.getElementById('insp-fleet-name').value = insp.fleet_name || '';
            document.getElementById('insp-vehicle-id').value = insp.vehicle_id;
            document.getElementById('insp-driver-name').value = insp.driver_name || '';
            document.getElementById('insp-date').value = insp.inspection_date || '';
            document.getElementById('insp-time').value = insp.inspection_time || '';
            document.getElementById('insp-odometer-km').value = insp.odometer_km ?? 0;
            document.getElementById('insp-inspector-name').value = insp.inspector_name || '';
            document.getElementById('insp-location').value = insp.location || '';
            document.getElementById('insp-recommended-psi').value = insp.recommended_psi ?? 100;
            document.getElementById('insp-notes').value = insp.notes || '';

            window.ATS.openDrawer('inspection-entry-drawer');
            await loadVehicleContext(insp.vehicle_id, data.items || []);
            return;
        }

        const delBtn = e.target.closest('[data-delete-inspection]');
        if (delBtn) {
            if (!confirm('Delete this inspection record?')) return;
            const id = delBtn.dataset.deleteInspection;
            const res = await fetch(`/inspections/${id}`, {
                method: 'DELETE',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf },
            });
            const payload = await res.json().catch(() => ({}));
            if (res.ok) {
                window.dynaura?.success({ title: 'Deleted', description: payload.message || 'Inspection deleted.' });
                fetchInspections();
            } else {
                window.dynaura?.error({ title: 'Error', description: payload.message || 'Could not delete.' });
            }
        }
    });
});
</script>
@endpush
