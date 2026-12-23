@extends('layouts.admin')

@section('page-title', 'Vehicles')

@section('content')
@php
    $canCreate = auth()->user()->hasPermission('vehicles', 'create');
    $isAdmin = auth()->user()->isAdmin();
@endphp

<div class="space-y-5">
    <!-- Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Vehicles</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Active <span id="vehicles-active-count" class="font-semibold text-emerald-600 tabular-nums">{{ str_pad((string) $activeVehiclesCount, 2, '0', STR_PAD_LEFT) }}</span>
                vehicles across {{ $isAdmin ? 'all fleets' : (auth()->user()->fleet?->name ?? 'your fleet') }}
            </p>
        </div>

        @if ($canCreate)
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    id="btn-add-vehicle"
                    class="apple-press inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#5B5CE6] hover:bg-[#4B4CD6] text-white text-sm font-semibold shadow-sm transition-colors cursor-pointer"
                >
                    <x-icons.add-vehicle-truck class="w-4 h-4" />
                    <span>+ Add Vehicle</span>
                </button>
                <button
                    type="button"
                    id="btn-add-coach"
                    class="apple-press inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-[#5B5CE6]/30 bg-white hover:bg-indigo-50/70 text-[#074799] text-sm font-semibold shadow-2xs transition-colors cursor-pointer"
                >
                    <x-icons.add-vehicle-coach class="w-4 h-4" />
                    <span>Add Coach</span>
                </button>
            </div>
        @endif
    </div>

    <!-- Vehicles Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <!-- Card Header + 8 Live Filter Dropdowns -->
        <div class="px-5 py-4 border-b border-slate-100 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <h2 class="text-base font-bold text-slate-900 tracking-tight">Fleet Vehicles</h2>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 tabular-nums">
                        Showing <span id="vehicles-filtered-count" class="ml-1">{{ $vehicles->total() }}</span>
                    </span>
                </div>

                <button
                    type="button"
                    id="vehicles-reset-filters"
                    class="text-xs font-semibold text-slate-500 hover:text-[#5B5CE6] transition-colors cursor-pointer"
                >
                    Reset Filters
                </button>
            </div>

            <form id="vehicles-filter-form" data-url="{{ route('vehicles.index') }}" class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-8 gap-2">
                @if ($isAdmin)
                    <select
                        name="tmc_id"
                        aria-label="Filter by TMC Name"
                        class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-[#5B5CE6] focus:bg-white focus:outline-none cursor-pointer"
                    >
                        <option value="">All TMC Name</option>
                        @foreach ($tmcs as $tmc)
                            <option value="{{ $tmc->id }}" @selected(request('tmc_id') == $tmc->id)>{{ $tmc->name }}</option>
                        @endforeach
                    </select>

                    <select
                        name="fleet_id"
                        aria-label="Filter by Fleet Name"
                        class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-[#5B5CE6] focus:bg-white focus:outline-none cursor-pointer"
                    >
                        <option value="">All Fleet Name</option>
                        @foreach ($fleets as $fleet)
                            <option value="{{ $fleet->id }}" @selected(request('fleet_id') == $fleet->id)>{{ $fleet->name }}</option>
                        @endforeach
                    </select>
                @endif

                <select
                    name="registration_no"
                    aria-label="Filter by Registration"
                    class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-[#5B5CE6] focus:bg-white focus:outline-none cursor-pointer"
                >
                    <option value="">All Registration</option>
                    @foreach ($registrations as $reg)
                        <option value="{{ $reg }}" @selected(request('registration_no') === $reg)>{{ $reg }}</option>
                    @endforeach
                </select>

                <select
                    name="vehicle_type"
                    aria-label="Filter by Vehicle Type"
                    class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-[#5B5CE6] focus:bg-white focus:outline-none cursor-pointer"
                >
                    <option value="">All Vehicle Type</option>
                    @foreach ($vehicleTypes as $vType)
                        <option value="{{ $vType }}" @selected(request('vehicle_type') === $vType)>{{ $vType }}</option>
                    @endforeach
                </select>

                <select
                    name="axle_layout"
                    aria-label="Filter by Axle Configuration"
                    class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-[#5B5CE6] focus:bg-white focus:outline-none cursor-pointer"
                >
                    <option value="">All Axle Config</option>
                    @foreach ($axleLayouts as $layout)
                        <option value="{{ $layout }}" @selected(request('axle_layout') === $layout)>{{ $layout }}</option>
                    @endforeach
                </select>

                <select
                    name="inspection_location"
                    aria-label="Filter by Inspection Location"
                    class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-[#5B5CE6] focus:bg-white focus:outline-none cursor-pointer"
                >
                    <option value="">All Inspection Location</option>
                    @foreach ($inspectionLocations as $loc)
                        <option value="{{ $loc }}" @selected(request('inspection_location') === $loc)>{{ $loc }}</option>
                    @endforeach
                </select>

                <select
                    name="inspection_month"
                    aria-label="Filter by Last Inspection Month"
                    class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-[#5B5CE6] focus:bg-white focus:outline-none cursor-pointer"
                >
                    <option value="">Last Insp. Month</option>
                    @foreach ($inspectionMonths as $monthVal)
                        <option value="{{ $monthVal }}" @selected(request('inspection_month') === $monthVal)>
                            {{ \Carbon\Carbon::createFromFormat('Y-m', $monthVal)->format('M Y') }}
                        </option>
                    @endforeach
                </select>

                <select
                    name="inspection_date"
                    aria-label="Filter by Last Inspection Date"
                    class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-[#5B5CE6] focus:bg-white focus:outline-none cursor-pointer"
                >
                    <option value="">Last Insp. Date</option>
                    @foreach ($inspectionDates as $dateVal)
                        <option value="{{ $dateVal }}" @selected(request('inspection_date') === $dateVal)>
                            {{ \Carbon\Carbon::parse($dateVal)->format('d M Y') }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        <!-- Responsive 10-Column Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3">S.No</th>
                        <th class="px-4 py-3">Registration</th>
                        <th class="px-4 py-3">Remaining Tread (mm)</th>
                        <th class="px-4 py-3">Health Score</th>
                        <th class="px-4 py-3">Inflation Pressure</th>
                        <th class="px-4 py-3">Problem Vs Rectification</th>
                        <th class="px-4 py-3">Last Inspection</th>
                        <th class="px-4 py-3">Alignment</th>
                        <th class="px-4 py-3">Rotation</th>
                        <th class="px-4 py-3 text-right">Last Inspection Sheet</th>
                    </tr>
                </thead>
                <tbody id="vehicles-table-body" class="divide-y divide-slate-100 bg-white text-slate-700">
                    @include('modules.partials.vehicles-table-body', ['vehicles' => $vehicles, 'thresholds' => $thresholds])
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div id="vehicles-pagination" class="{{ $vehicles->hasPages() ? 'px-5 py-3.5 border-t border-slate-100 bg-slate-50/40' : 'hidden' }}">
            @if ($vehicles->hasPages())
                {{ $vehicles->onEachSide(1)->links() }}
            @endif
        </div>
    </div>
</div>

<!-- Delete Vehicle Confirmation Modal -->
<div id="delete-vehicle-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" aria-hidden="true">
    <div id="delete-vehicle-backdrop" class="apple-backdrop fixed inset-0 bg-slate-900/40 backdrop-blur-xs opacity-0"></div>
    <div class="relative z-10 w-full max-w-md rounded-2xl bg-white shadow-2xl border border-slate-100 p-6">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <h3 class="text-base font-bold text-slate-900">Delete Vehicle</h3>
                <p class="text-xs text-slate-500 mt-1">
                    Are you sure you want to remove vehicle <span id="delete-vehicle-reg" class="font-semibold text-slate-800"></span>? Inspection and maintenance history for this vehicle will also be removed.
                </p>
            </div>
        </div>
        <div class="mt-5 flex items-center justify-end gap-2.5">
            <button
                type="button"
                id="delete-vehicle-cancel"
                class="apple-press px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
            >
                Cancel
            </button>
            <button
                type="button"
                id="delete-vehicle-confirm"
                class="apple-press px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-xs font-semibold text-white cursor-pointer"
            >
                Delete Vehicle
            </button>
        </div>
    </div>
</div>
@endsection

@push('drawers')
<!-- Add / Edit Vehicle Drawer -->
<x-slide-drawer id="vehicle-drawer" title="Add Vehicle">
    <form id="vehicle-form" method="POST" action="{{ route('vehicles.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="_method" id="vehicle-form-method" value="POST">

        <div>
            <label for="vehicle-reg-no" class="block text-xs font-semibold text-slate-700 mb-1.5">Vehicle Number</label>
            <input
                id="vehicle-reg-no"
                name="registration_no"
                type="text"
                placeholder="Enter Vehicle Number"
                required
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 uppercase focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15"
            >
            <p data-error-for="registration_no" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="vehicle-fleet" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Fleet</label>
            <select
                id="vehicle-fleet"
                name="fleet_id"
                required
                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15 cursor-pointer"
            >
                <option value="">Select Fleet</option>
                @foreach ($fleets as $fleet)
                    <option value="{{ $fleet->id }}" data-branch="{{ $fleet->branch_city }}">{{ $fleet->name }}</option>
                @endforeach
            </select>
            <p data-error-for="fleet_id" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="vehicle-type" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Vehicle Type</label>
            <select
                id="vehicle-type"
                name="vehicle_type"
                required
                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15 cursor-pointer"
            >
                <option value="">Select Vehicle Type</option>
                <option value="HCV">HCV</option>
                <option value="Trailer">Trailer</option>
                <option value="MCV">MCV</option>
                <option value="Bus">Bus</option>
                <option value="LCV">LCV</option>
            </select>
            <p data-error-for="vehicle_type" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="vehicle-layout" class="block text-xs font-semibold text-slate-700 mb-1.5">Layout</label>
            <select
                id="vehicle-layout"
                name="axle_layout"
                required
                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15 cursor-pointer"
            >
                <option value="">Select Layout</option>
                <option value="4x2">4x2</option>
                <option value="6x2">6x2</option>
                <option value="6x4">6x4</option>
                <option value="8x2">8x2</option>
                <option value="Coach">Coach</option>
            </select>
            <p data-error-for="axle_layout" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="vehicle-driver-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Driver Name</label>
            <input
                id="vehicle-driver-name"
                name="driver_name"
                type="text"
                placeholder="Enter Driver Name"
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15"
            >
            <p data-error-for="driver_name" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="vehicle-driver-phone" class="block text-xs font-semibold text-slate-700 mb-1.5">Driver Phone</label>
            <input
                id="vehicle-driver-phone"
                name="driver_phone"
                type="text"
                placeholder="Enter Driver Phone"
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15"
            >
            <p data-error-for="driver_phone" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="vehicle-branch" class="block text-xs font-semibold text-slate-700 mb-1.5">Branch</label>
            <input
                id="vehicle-branch"
                name="branch"
                type="text"
                placeholder="Enter Branch"
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15"
            >
            <p data-error-for="branch" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="vehicle-odometer" class="block text-xs font-semibold text-slate-700 mb-1.5">Current KM</label>
            <input
                id="vehicle-odometer"
                name="odometer_km"
                type="number"
                min="0"
                placeholder="Enter Current KM"
                required
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15"
            >
            <p data-error-for="odometer_km" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="vehicle-status" class="block text-xs font-semibold text-slate-700 mb-1.5">Status</label>
            <select
                id="vehicle-status"
                name="status"
                required
                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15 cursor-pointer"
            >
                <option value="running">Running</option>
                <option value="maintenance">Maintenance</option>
                <option value="breakdown">Breakdown</option>
                <option value="idle">Idle</option>
            </select>
            <p data-error-for="status" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div class="pt-4 flex items-center gap-3">
            <button
                type="button"
                onclick="window.ATS.closeDrawer('vehicle-drawer')"
                class="apple-press flex-1 px-4 py-2.5 rounded-xl border border-[#5B5CE6] text-[#5B5CE6] text-sm font-semibold hover:bg-indigo-50/60 transition-colors cursor-pointer"
            >
                Cancel
            </button>
            <button
                type="submit"
                class="apple-press flex-1 px-4 py-2.5 rounded-xl bg-[#5B5CE6] hover:bg-[#4B4CD6] text-white text-sm font-semibold shadow-sm transition-colors cursor-pointer"
            >
                Save
            </button>
        </div>
    </form>
</x-slide-drawer>

<!-- View Vehicle Detail Drawer -->
<x-slide-drawer id="vehicle-detail-drawer" title="Vehicle Details" subtitle="Health score, tyre slots, and recent inspections">
    <div id="vehicle-detail-body" class="space-y-5 text-sm">
        <p class="text-xs text-slate-400">Loading vehicle details...</p>
    </div>
</x-slide-drawer>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const filterForm = document.getElementById('vehicles-filter-form');
    const searchInput = document.getElementById('vehicles-search');
    const tbody = document.getElementById('vehicles-table-body');
    const paginationEl = document.getElementById('vehicles-pagination');
    const activeCountEl = document.getElementById('vehicles-active-count');
    const filteredCountEl = document.getElementById('vehicles-filtered-count');
    const resetFiltersBtn = document.getElementById('vehicles-reset-filters');
    const selectAll = document.getElementById('vehicles-select-all');

    const drawer = document.getElementById('vehicle-drawer');
    const drawerTitle = drawer?.querySelector('h2');
    const form = document.getElementById('vehicle-form');
    const methodInput = document.getElementById('vehicle-form-method');
    const fleetSelect = document.getElementById('vehicle-fleet');
    const branchInput = document.getElementById('vehicle-branch');

    const detailBody = document.getElementById('vehicle-detail-body');

    const storeUrl = @json(route('vehicles.store'));
    const baseUrl = @json(url('/vehicles'));

    let searchTimer = null;
    let currentPageUrl = null;

    async function fetchVehicles(url = null) {
        const targetUrl = new URL(url || filterForm.dataset.url, window.location.origin);
        if (!url) {
            const formData = new FormData(filterForm);
            for (const [key, val] of formData.entries()) {
                if (String(val).trim() !== '') {
                    targetUrl.searchParams.set(key, String(val).trim());
                } else {
                    targetUrl.searchParams.delete(key);
                }
            }
        }

        const res = await fetch(targetUrl.toString(), {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!res.ok) return;
        const data = await res.json();

        tbody.innerHTML = data.html;
        if (activeCountEl) activeCountEl.textContent = String(data.activeVehiclesCount).padStart(2, '0');
        if (filteredCountEl) filteredCountEl.textContent = String(data.filteredCount ?? 0);

        if (data.pagination) {
            paginationEl.innerHTML = data.pagination;
            paginationEl.classList.remove('hidden');
            paginationEl.classList.add('px-5', 'py-3.5', 'border-t', 'border-slate-100', 'bg-slate-50/40');
        } else {
            paginationEl.innerHTML = '';
            paginationEl.classList.add('hidden');
        }

        if (selectAll) selectAll.checked = false;
        currentPageUrl = targetUrl.toString();
    }

    searchInput?.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => fetchVehicles(), 200);
    });

    filterForm?.querySelectorAll('select').forEach((sel) => {
        sel.addEventListener('change', () => fetchVehicles());
    });

    resetFiltersBtn?.addEventListener('click', () => {
        filterForm?.querySelectorAll('select').forEach((sel) => {
            sel.value = '';
        });
        fetchVehicles();
    });

    paginationEl?.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (!link) return;
        e.preventDefault();
        fetchVehicles(link.href);
    });

    selectAll?.addEventListener('change', () => {
        tbody.querySelectorAll('.vehicle-row-checkbox').forEach((cb) => {
            cb.checked = selectAll.checked;
        });
    });

    fleetSelect?.addEventListener('change', () => {
        const opt = fleetSelect.selectedOptions[0];
        if (opt && opt.dataset.branch && !branchInput.value.trim()) {
            branchInput.value = opt.dataset.branch;
        }
    });

    function clearErrors() {
        form.querySelectorAll('[data-error-for]').forEach((el) => {
            el.textContent = '';
            el.classList.add('hidden');
        });
    }

    function openAddVehicle() {
        clearErrors();
        form.reset();
        form.action = storeUrl;
        methodInput.value = 'POST';
        if (drawerTitle) drawerTitle.textContent = 'Add Vehicle';
        window.ATS.openDrawer('vehicle-drawer');
    }

    function openEditVehicle(vehicle) {
        clearErrors();
        form.reset();
        form.action = `${baseUrl}/${vehicle.id}`;
        methodInput.value = 'PUT';
        if (drawerTitle) drawerTitle.textContent = 'Edit Vehicle';

        document.getElementById('vehicle-reg-no').value = vehicle.registration_no || '';
        document.getElementById('vehicle-fleet').value = vehicle.fleet_id || '';
        document.getElementById('vehicle-type').value = vehicle.vehicle_type || '';
        document.getElementById('vehicle-layout').value = vehicle.axle_layout || '';
        document.getElementById('vehicle-driver-name').value = vehicle.driver_name || '';
        document.getElementById('vehicle-driver-phone').value = vehicle.driver_phone || '';
        document.getElementById('vehicle-branch').value = vehicle.branch || '';
        document.getElementById('vehicle-odometer').value = vehicle.odometer_km ?? 0;
        document.getElementById('vehicle-status').value = vehicle.status || 'running';

        window.ATS.openDrawer('vehicle-drawer');
    }

    document.getElementById('btn-add-vehicle')?.addEventListener('click', openAddVehicle);
    document.getElementById('btn-add-coach')?.addEventListener('click', () => {
        openAddVehicle();
        const typeEl = document.getElementById('vehicle-type');
        if (typeEl) {
            typeEl.value = 'Bus';
        }
    });

    form?.addEventListener('submit', (e) => {
        e.preventDefault();
        window.ATS.submitAjaxForm(form, {
            drawerId: 'vehicle-drawer',
            onSuccess: () => fetchVehicles(currentPageUrl),
        });
    });

    async function openDetailDrawer(id) {
        detailBody.innerHTML = '<p class="text-xs text-slate-400">Loading vehicle details...</p>';
        window.ATS.openDrawer('vehicle-detail-drawer');

        const res = await fetch(`${baseUrl}/${id}`, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!res.ok) {
            detailBody.innerHTML = '<p class="text-xs text-rose-600">Failed to load vehicle details.</p>';
            return;
        }

        const data = await res.json();
        const v = data.vehicle;
        const scoreColor = v.health_score >= 80 ? 'text-emerald-600 bg-emerald-50' : (v.health_score >= 50 ? 'text-amber-600 bg-amber-50' : 'text-rose-600 bg-rose-50');

        const tyresHtml = data.tyres.length
            ? data.tyres.map((t) => `
                <tr class="border-b border-slate-100 last:border-b-0">
                    <td class="py-2 font-mono text-xs font-semibold text-[#074799]">${t.slot_position || '—'}</td>
                    <td class="py-2 text-xs font-medium text-slate-800">${t.serial_no}</td>
                    <td class="py-2 text-xs text-slate-600">${t.brand}</td>
                    <td class="py-2 text-xs tabular-nums font-semibold ${t.current_rtd_mm <= 3 ? 'text-rose-600' : 'text-slate-700'}">${t.current_rtd_mm} mm</td>
                    <td class="py-2 text-xs tabular-nums text-slate-700">${t.current_psi} PSI</td>
                </tr>
            `).join('')
            : '<tr><td colspan="5" class="py-4 text-center text-xs text-slate-400">No tyres mounted yet.</td></tr>';

        detailBody.innerHTML = `
            <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-4 flex items-center justify-between gap-4">
                <div>
                    <p class="text-base font-bold text-slate-900">${v.registration_no}</p>
                    <p class="text-xs text-slate-500 mt-0.5">${v.fleet_name || '—'} · ${v.type} ${v.layout} (${v.total_tyre_slots} slots)</p>
                </div>
                <div class="px-3 py-1.5 rounded-xl text-xs font-bold tabular-nums ${scoreColor}">
                    Health: ${v.health_score}/100
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 text-xs">
                <div class="p-3 rounded-xl border border-slate-100">
                    <p class="text-slate-400">Driver</p>
                    <p class="font-semibold text-slate-800 mt-0.5">${v.driver_name}</p>
                    <p class="text-slate-500">${v.driver_phone}</p>
                </div>
                <div class="p-3 rounded-xl border border-slate-100">
                    <p class="text-slate-400">Branch &amp; Odometer</p>
                    <p class="font-semibold text-slate-800 mt-0.5">${v.branch}</p>
                    <p class="text-slate-500 tabular-nums">${v.formatted_odometer} KM</p>
                </div>
            </div>

            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Mounted Tyres (${data.tyres.length}/${v.total_tyre_slots})</h3>
                <div class="overflow-x-auto rounded-xl border border-slate-100 px-3">
                    <table class="min-w-full text-left">
                        <thead class="text-[11px] font-semibold text-slate-400 border-b border-slate-100">
                            <tr>
                                <th class="py-2">Slot</th>
                                <th class="py-2">Serial</th>
                                <th class="py-2">Brand</th>
                                <th class="py-2">RTD</th>
                                <th class="py-2">PSI</th>
                            </tr>
                        </thead>
                        <tbody>${tyresHtml}</tbody>
                    </table>
                </div>
            </div>
        `;
    }

    // Delete Modal
    const deleteModal = document.getElementById('delete-vehicle-modal');
    const deleteBackdrop = document.getElementById('delete-vehicle-backdrop');
    const deleteRegEl = document.getElementById('delete-vehicle-reg');
    const deleteConfirmBtn = document.getElementById('delete-vehicle-confirm');
    const deleteCancelBtn = document.getElementById('delete-vehicle-cancel');
    let pendingDeleteId = null;

    function openDeleteModal(id, reg) {
        pendingDeleteId = id;
        deleteRegEl.textContent = reg;
        deleteModal.classList.remove('hidden');
        deleteModal.classList.add('flex');
        requestAnimationFrame(() => deleteBackdrop.classList.replace('opacity-0', 'opacity-100'));
    }

    function closeDeleteModal() {
        pendingDeleteId = null;
        deleteBackdrop.classList.replace('opacity-100', 'opacity-0');
        setTimeout(() => {
            deleteModal.classList.add('hidden');
            deleteModal.classList.remove('flex');
        }, 200);
    }

    deleteCancelBtn?.addEventListener('click', closeDeleteModal);
    deleteBackdrop?.addEventListener('click', closeDeleteModal);

    deleteConfirmBtn?.addEventListener('click', async () => {
        if (!pendingDeleteId) return;
        deleteConfirmBtn.disabled = true;
        try {
            const res = await fetch(`${baseUrl}/${pendingDeleteId}`, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok) {
                window.dynaura?.success({ title: 'Deleted', description: data.message || 'Vehicle deleted.' });
                closeDeleteModal();
                fetchVehicles(currentPageUrl);
            } else {
                window.dynaura?.error({ title: 'Failed', description: data.message || 'Could not delete vehicle.' });
            }
        } finally {
            deleteConfirmBtn.disabled = false;
        }
    });

    tbody.addEventListener('click', (e) => {
        const viewBtn = e.target.closest('[data-view-vehicle]');
        if (viewBtn) {
            openDetailDrawer(viewBtn.getAttribute('data-view-vehicle'));
            return;
        }

        const editBtn = e.target.closest('[data-edit-vehicle]');
        if (editBtn) {
            const vehicle = JSON.parse(editBtn.getAttribute('data-edit-vehicle'));
            openEditVehicle(vehicle);
            return;
        }

        const delBtn = e.target.closest('[data-delete-vehicle]');
        if (delBtn) {
            openDeleteModal(
                delBtn.getAttribute('data-delete-vehicle'),
                delBtn.getAttribute('data-vehicle-reg')
            );
        }
    });
});
</script>
@endpush
