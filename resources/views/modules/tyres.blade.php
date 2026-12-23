@extends('layouts.admin')

@section('page-title', 'Tyre Master')

@section('content')
@php
    $canCreate = auth()->user()->hasPermission('tyres', 'create');
    $canUpdate = auth()->user()->hasPermission('tyres', 'update');
@endphp

<div class="space-y-5">
    <!-- Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Tyre Master</h1>

        @if ($canCreate)
            <button
                type="button"
                id="btn-add-tyre"
                class="apple-press inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#5B5CE6] hover:bg-[#4B4CD6] text-white text-sm font-semibold shadow-sm transition-colors cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Add Tyre</span>
            </button>
        @endif
    </div>

    <!-- Tyre Master Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <!-- Card Header + Search + Status Filter -->
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Tyre Master</h2>
                <p class="text-xs font-semibold text-emerald-600 mt-0.5 tabular-nums">
                    Active <span id="tyres-active-count">{{ str_pad((string) $activeAlertCount, 2, '0', STR_PAD_LEFT) }}</span>
                </p>
            </div>

            <form id="tyres-filter-form" data-url="{{ route('tyres.index') }}" class="flex flex-wrap items-center gap-2">
                <div class="relative w-full sm:w-56">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.35-4.35"/>
                        </svg>
                    </span>
                    <input
                        id="tyres-search"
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
                    <option value="healthy" @selected(request('status') === 'healthy')>Healthy</option>
                    <option value="watchlist" @selected(request('status') === 'watchlist')>Watchlist</option>
                    <option value="critical" @selected(request('status') === 'critical')>Critical</option>
                </select>
            </form>
        </div>

        <!-- Responsive Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3 w-10">
                            <input
                                id="tyres-select-all"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-[#5B5CE6] focus:ring-[#5B5CE6]/30 cursor-pointer"
                                aria-label="Select all tyres"
                            >
                        </th>
                        <th class="px-4 py-3">Serial No.</th>
                        <th class="px-4 py-3">Brand</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Size</th>
                        <th class="px-4 py-3">Fitted On</th>
                        <th class="px-4 py-3">Position</th>
                        <th class="px-4 py-3">RTD</th>
                        <th class="px-4 py-3">PSI</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="tyres-table-body" class="divide-y divide-slate-100 text-slate-700 bg-white">
                    @include('modules.partials.tyres-table-body', ['tyres' => $tyres, 'thresholds' => $thresholds])
                </tbody>
            </table>
        </div>

        <!-- Footer & Pagination -->
        <div class="px-5 py-3.5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500">
            <span id="tyres-showing-text">
                Showing data {{ $tyres->firstItem() ?? 0 }} to {{ $tyres->lastItem() ?? 0 }} of {{ $tyres->total() }} entries
            </span>
            <div id="tyres-pagination">
                @if ($tyres->hasPages())
                    {{ $tyres->onEachSide(1)->links() }}
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('drawers')
@if ($canCreate || $canUpdate)
    <x-slide-drawer id="tyre-form-drawer" title="Add Tyre">
        <form id="tyre-crud-form" method="POST" action="{{ route('tyres.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="_method" id="tyre-form-method" value="POST">

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Serial Number</label>
                <input
                    type="text"
                    name="serial_no"
                    id="tyre-serial-no"
                    required
                    placeholder="Enter Serial Number"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                >
                <p class="text-[11px] text-rose-600 mt-1 hidden" data-error-for="serial_no"></p>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Brand</label>
                <select
                    name="brand"
                    id="tyre-brand"
                    required
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white focus:border-[#5B5CE6] focus:outline-none"
                >
                    <option value="">Select Brand</option>
                    @foreach (['Apollo', 'Bridgestone', 'CEAT', 'MRF', 'JK Tyre', 'BKT', 'Michelin'] as $brand)
                        <option value="{{ $brand }}">{{ $brand }}</option>
                    @endforeach
                </select>
                <p class="text-[11px] text-rose-600 mt-1 hidden" data-error-for="brand"></p>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Type</label>
                <select
                    name="tyre_type"
                    id="tyre-type"
                    required
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white focus:border-[#5B5CE6] focus:outline-none"
                >
                    <option value="">Select Type</option>
                    <option value="Original">Original</option>
                    <option value="Retread">Retread</option>
                </select>
                <p class="text-[11px] text-rose-600 mt-1 hidden" data-error-for="tyre_type"></p>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Size</label>
                <select
                    name="size"
                    id="tyre-size"
                    required
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white focus:border-[#5B5CE6] focus:outline-none"
                >
                    <option value="">Select Size</option>
                    @foreach (['295/80R22.5', '315/80R22.5', '10.00R20', '11R22.5', '235/75R17.5'] as $size)
                        <option value="{{ $size }}">{{ $size }}</option>
                    @endforeach
                </select>
                <p class="text-[11px] text-rose-600 mt-1 hidden" data-error-for="size"></p>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Fitted Vehicle</label>
                <select
                    name="vehicle_id"
                    id="tyre-vehicle-id"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white focus:border-[#5B5CE6] focus:outline-none"
                >
                    <option value="">In Stock (Unmounted)</option>
                    @foreach ($vehicles as $v)
                        <option value="{{ $v->id }}">{{ $v->registration_no }} — {{ $v->category }}</option>
                    @endforeach
                </select>
                <p class="text-[11px] text-rose-600 mt-1 hidden" data-error-for="vehicle_id"></p>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Position</label>
                <input
                    type="text"
                    name="slot_position"
                    id="tyre-slot-position"
                    placeholder="Enter Position (e.g. P1 FL, P2 FR, P3)"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                >
                <p class="text-[11px] text-rose-600 mt-1 hidden" data-error-for="slot_position"></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Current RTD (mm)</label>
                    <input
                        type="number"
                        step="0.1"
                        min="0"
                        max="30"
                        name="current_rtd_mm"
                        id="tyre-current-rtd"
                        required
                        placeholder="Enter Current RTD (mm)"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                    >
                    <p class="text-[11px] text-rose-600 mt-1 hidden" data-error-for="current_rtd_mm"></p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Current PSI</label>
                    <input
                        type="number"
                        min="0"
                        max="200"
                        name="current_psi"
                        id="tyre-current-psi"
                        required
                        placeholder="Enter Current PSI"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                    >
                    <p class="text-[11px] text-rose-600 mt-1 hidden" data-error-for="current_psi"></p>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Lifecycle Stage</label>
                <select
                    name="lifecycle_stage"
                    id="tyre-lifecycle-stage"
                    required
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white focus:border-[#5B5CE6] focus:outline-none"
                >
                    <option value="new">New</option>
                    <option value="running" selected>Running</option>
                    <option value="retread">Retread</option>
                    <option value="awaiting_retread">Worn Out-Good casing</option>
                    <option value="Damaged-Repairable">Damaged-Repairable</option>
                    <option value="scrap">Scrap</option>
                </select>
                <p class="text-[11px] text-rose-600 mt-1 hidden" data-error-for="lifecycle_stage"></p>
            </div>

            <div class="pt-4 flex items-center justify-end gap-2 border-t border-slate-100">
                <button
                    type="button"
                    onclick="window.ATS.closeDrawer('tyre-form-drawer')"
                    class="apple-press px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-[#5B5CE6] hover:bg-slate-50 cursor-pointer"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="apple-press px-6 py-2.5 rounded-xl bg-[#5B5CE6] hover:bg-[#4B4CD6] text-white text-xs font-semibold shadow-sm cursor-pointer"
                >
                    Save
                </button>
            </div>
        </form>
    </x-slide-drawer>
@endif
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const filterForm = document.getElementById('tyres-filter-form');
    const searchInput = document.getElementById('tyres-search');
    const tableBody = document.getElementById('tyres-table-body');
    const paginationEl = document.getElementById('tyres-pagination');
    const activeCountEl = document.getElementById('tyres-active-count');
    const selectAll = document.getElementById('tyres-select-all');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    let searchTimer = null;

    async function fetchTyres(urlOverride = null) {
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
                if (activeCountEl && data.activeCount !== undefined) {
                    activeCountEl.textContent = String(data.activeCount).padStart(2, '0');
                }
            }
        } catch (err) {
            console.error('Failed to load tyres:', err);
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => fetchTyres(), 260);
        });
    }

    filterForm?.querySelectorAll('select').forEach((sel) => {
        sel.addEventListener('change', () => fetchTyres());
    });

    paginationEl?.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (!link) return;
        e.preventDefault();
        fetchTyres(link.href);
    });

    selectAll?.addEventListener('change', () => {
        document.querySelectorAll('[data-tyre-checkbox]').forEach((cb) => {
            cb.checked = selectAll.checked;
        });
    });

    // Drawer Add / Edit
    const drawerEl = document.getElementById('tyre-form-drawer');
    const formEl = document.getElementById('tyre-crud-form');
    const methodEl = document.getElementById('tyre-form-method');
    const titleEl = drawerEl?.querySelector('h2');

    function openAddTyre() {
        if (!formEl) return;
        formEl.reset();
        formEl.action = "{{ route('tyres.store') }}";
        methodEl.value = 'POST';
        if (titleEl) titleEl.textContent = 'Add Tyre';
        window.ATS.openDrawer('tyre-form-drawer');
    }

    function openEditTyre(tyre) {
        if (!formEl) return;
        formEl.reset();
        formEl.action = `/tyres/${tyre.id}`;
        methodEl.value = 'PUT';
        if (titleEl) titleEl.textContent = 'Edit Tyre';

        document.getElementById('tyre-serial-no').value = tyre.serial_no || '';
        document.getElementById('tyre-brand').value = tyre.brand || '';
        document.getElementById('tyre-type').value = tyre.tyre_type || 'Original';
        document.getElementById('tyre-size').value = tyre.size || '';
        document.getElementById('tyre-vehicle-id').value = tyre.vehicle_id || '';
        document.getElementById('tyre-slot-position').value = tyre.slot_position || '';
        document.getElementById('tyre-current-rtd').value = tyre.current_rtd_mm ?? '';
        document.getElementById('tyre-current-psi').value = tyre.current_psi ?? '';
        document.getElementById('tyre-lifecycle-stage').value = tyre.lifecycle_stage || 'running';

        window.ATS.openDrawer('tyre-form-drawer');
    }

    document.getElementById('btn-add-tyre')?.addEventListener('click', openAddTyre);

    formEl?.addEventListener('submit', (e) => {
        e.preventDefault();
        window.ATS.submitAjaxForm(formEl, {
            drawerId: 'tyre-form-drawer',
            onSuccess: () => fetchTyres(),
        });
    });

    document.addEventListener('click', async (e) => {
        const editBtn = e.target.closest('[data-edit-tyre]');
        if (editBtn) {
            const tyre = JSON.parse(editBtn.dataset.editTyre);
            openEditTyre(tyre);
            return;
        }

        const delBtn = e.target.closest('[data-delete-tyre]');
        if (delBtn) {
            const id = delBtn.dataset.deleteTyre;
            const serial = delBtn.dataset.tyreSerial;
            if (!confirm(`Delete tyre ${serial}? This cannot be undone.`)) return;

            try {
                const res = await fetch(`/tyres/${id}`, {
                    method: 'DELETE',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                    },
                });
                const payload = await res.json().catch(() => ({}));
                if (res.ok) {
                    window.dynaura?.success({ title: 'Deleted', description: payload.message || 'Tyre deleted.' });
                    fetchTyres();
                } else {
                    window.dynaura?.error({ title: 'Error', description: payload.message || 'Could not delete tyre.' });
                }
            } catch {
                window.dynaura?.error({ title: 'Network error', description: 'Could not reach server.' });
            }
        }
    });
});
</script>
@endpush
