@extends('layouts.admin')

@section('page-title', 'Operations')

@section('content')
@php
    $canCreate = auth()->user()->hasPermission('maintenance', 'create');
    $canUpdate = auth()->user()->hasPermission('maintenance', 'update');
@endphp

<div class="space-y-5">
    <!-- Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Maintenance</h1>

            <!-- Sub-navigation Toggle -->
            <div class="inline-flex items-center rounded-xl bg-slate-100 p-1 border border-slate-200/70">
                <a
                    href="{{ route('maintenance.index') }}"
                    class="px-3 py-1 rounded-lg text-xs font-semibold bg-white text-slate-900 shadow-xs"
                >
                    Schedules
                </a>
                <a
                    href="{{ route('maintenance.history') }}"
                    class="px-3 py-1 rounded-lg text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors"
                >
                    Maintenance History
                </a>
            </div>
        </div>

        @if ($canCreate)
            <button
                type="button"
                id="btn-add-maintenance"
                class="apple-press inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#5B5CE6] hover:bg-[#4B4CD6] text-white text-sm font-semibold shadow-sm transition-colors cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Add Task</span>
            </button>
        @endif
    </div>

    <!-- Maintenance Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <!-- Card Header + Search + Task Type Filter -->
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Maintenance</h2>
                <p class="text-xs font-semibold text-emerald-600 mt-0.5 tabular-nums">
                    Active <span id="maintenance-active-count">{{ str_pad((string) $activeCount, 2, '0', STR_PAD_LEFT) }}</span>
                </p>
            </div>

            <form id="maintenance-filter-form" data-url="{{ route('maintenance.index') }}" class="flex flex-wrap items-center gap-2">
                <div class="relative w-full sm:w-56">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.35-4.35"/>
                        </svg>
                    </span>
                    <input
                        id="maintenance-search"
                        name="search"
                        type="search"
                        value="{{ request('search') }}"
                        placeholder="Search"
                        autocomplete="off"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/80 pl-9 pr-3 py-1.5 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:bg-white focus:outline-none"
                    >
                </div>

                <select
                    name="task_type"
                    aria-label="Filter by Task Type"
                    class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-[#5B5CE6] focus:bg-white focus:outline-none cursor-pointer"
                >
                    <option value="">All Task</option>
                    @foreach ($taskTypes as $key => $label)
                        <option value="{{ $key }}" @selected(request('task_type') === $key)>{{ $label }}</option>
                    @endforeach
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
                                id="maintenance-select-all"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-[#5B5CE6] focus:ring-[#5B5CE6]/30 cursor-pointer"
                                aria-label="Select all maintenance tasks"
                            >
                        </th>
                        <th class="px-4 py-3">Vehicle</th>
                        <th class="px-4 py-3">Task Type</th>
                        <th class="px-4 py-3">Last Done KM</th>
                        <th class="px-4 py-3">Last Date</th>
                        <th class="px-4 py-3">Interval</th>
                        <th class="px-4 py-3">Scheduling</th>
                        <th class="px-4 py-3">Due at KM</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="maintenance-table-body" class="divide-y divide-slate-100 text-slate-700 bg-white">
                    @include('modules.partials.maintenance-table-body', ['schedules' => $schedules, 'dueSoonBuffer' => $dueSoonBuffer])
                </tbody>
            </table>
        </div>

        <!-- Footer & Pagination -->
        <div class="px-5 py-3.5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500">
            <span id="maintenance-showing-text">
                Showing data {{ $schedules->firstItem() ?? 0 }} to {{ $schedules->lastItem() ?? 0 }} of {{ $schedules->total() }} entries
            </span>
            <div id="maintenance-pagination">
                @if ($schedules->hasPages())
                    {{ $schedules->onEachSide(1)->links() }}
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Complete Task Confirmation Modal -->
@if ($canUpdate)
<div id="complete-maintenance-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" aria-hidden="true">
    <div id="complete-modal-backdrop" class="apple-backdrop fixed inset-0 bg-slate-900/40 backdrop-blur-xs opacity-0"></div>
    <div class="relative z-10 w-full max-w-md rounded-2xl bg-white shadow-2xl border border-slate-100 p-6">
        <div class="flex items-start justify-between gap-3 mb-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Mark Task Completed</h3>
                <p id="complete-modal-subtitle" class="text-xs text-slate-500 mt-0.5"></p>
            </div>
            <button type="button" id="complete-modal-close" class="rounded-lg p-1 text-slate-400 hover:text-slate-600 hover:bg-slate-100 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="complete-maintenance-form" method="POST" class="space-y-3.5">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">KM at Service</label>
                    <input
                        type="number"
                        name="odometer_km"
                        id="complete-odometer-km"
                        min="0"
                        required
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                    >
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Service Date</label>
                    <input
                        type="date"
                        name="performed_at"
                        id="complete-performed-at"
                        required
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                    >
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Technician</label>
                    <input
                        type="text"
                        name="technician_name"
                        id="complete-technician-name"
                        value="{{ auth()->user()->name }}"
                        placeholder="Technician name"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                    >
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Cost (&#8377;)</label>
                    <input
                        type="number"
                        name="cost"
                        id="complete-cost"
                        min="0"
                        step="0.01"
                        placeholder="0.00"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                    >
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Notes</label>
                <textarea
                    name="notes"
                    id="complete-notes"
                    rows="2"
                    placeholder="Service observations or work completed"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                ></textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2.5">
                <button type="button" id="complete-modal-cancel" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                    Complete &amp; Log
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('drawers')
@if ($canCreate || $canUpdate)
    <x-slide-drawer id="maintenance-form-drawer" title="Maintenance Task">
        <form id="maintenance-crud-form" method="POST" action="{{ route('maintenance.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="_method" id="maintenance-form-method" value="POST">

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Vehicle</label>
                <select
                    name="vehicle_id"
                    id="maintenance-vehicle-id"
                    required
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white focus:border-[#5B5CE6] focus:outline-none"
                >
                    <option value="">Select Vehicle</option>
                    @foreach ($vehicles as $vehicle)
                        <option value="{{ $vehicle->id }}" data-odometer="{{ $vehicle->odometer_km }}">
                            {{ $vehicle->registration_no }} ({{ \App\Models\MaintenanceSchedule::formatKm($vehicle->odometer_km) }} KM)
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-rose-600 mt-1 hidden" data-error-for="vehicle_id"></p>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Task Type</label>
                <select
                    name="task_type"
                    id="maintenance-task-type"
                    required
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white focus:border-[#5B5CE6] focus:outline-none"
                >
                    <option value="">Select Task Type</option>
                    @foreach ($taskTypes as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
                <p class="text-[11px] text-rose-600 mt-1 hidden" data-error-for="task_type"></p>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Done At KM</label>
                <input
                    type="number"
                    name="last_done_km"
                    id="maintenance-last-done-km"
                    min="0"
                    required
                    placeholder="Enter Done At KM"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                >
                <p class="text-[11px] text-rose-600 mt-1 hidden" data-error-for="last_done_km"></p>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Done On Date</label>
                <input
                    type="date"
                    name="last_done_date"
                    id="maintenance-last-done-date"
                    required
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                >
                <p class="text-[11px] text-rose-600 mt-1 hidden" data-error-for="last_done_date"></p>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Interval (KM)</label>
                <input
                    type="number"
                    name="interval_km"
                    id="maintenance-interval-km"
                    min="100"
                    step="100"
                    required
                    placeholder="e.g. 10000"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                >
                <p class="text-[11px] text-rose-600 mt-1 hidden" data-error-for="interval_km"></p>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Notes</label>
                <textarea
                    name="notes"
                    id="maintenance-notes"
                    rows="3"
                    placeholder="Enter Notes"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                ></textarea>
                <p class="text-[11px] text-rose-600 mt-1 hidden" data-error-for="notes"></p>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Maintenance Scheduling</label>
                <input
                    type="datetime-local"
                    name="scheduled_at"
                    id="maintenance-scheduled-at"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#5B5CE6] focus:outline-none"
                >
                <p class="text-[11px] text-rose-600 mt-1 hidden" data-error-for="scheduled_at"></p>
            </div>

            <div class="pt-3 border-t border-slate-100 grid grid-cols-2 gap-3">
                <button
                    type="button"
                    onclick="window.ATS.closeDrawer('maintenance-form-drawer')"
                    class="apple-press w-full rounded-xl border border-[#5B5CE6] bg-white px-4 py-2.5 text-sm font-semibold text-[#5B5CE6] hover:bg-indigo-50/50 cursor-pointer"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="apple-press w-full rounded-xl bg-[#5B5CE6] hover:bg-[#4B4CD6] px-4 py-2.5 text-sm font-semibold text-white shadow-sm cursor-pointer"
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
    const filterForm = document.getElementById('maintenance-filter-form');
    const searchInput = document.getElementById('maintenance-search');
    const tbody = document.getElementById('maintenance-table-body');
    const pagination = document.getElementById('maintenance-pagination');
    const activeCountEl = document.getElementById('maintenance-active-count');
    const selectAll = document.getElementById('maintenance-select-all');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    let debounceTimer = null;

    const loadMaintenance = async (urlOverride = null) => {
        if (!filterForm || !tbody) return;
        const params = new URLSearchParams(new FormData(filterForm));
        const url = urlOverride || `${filterForm.dataset.url}?${params.toString()}`;

        try {
            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await response.json();
            tbody.innerHTML = data.html || '';
            if (pagination) {
                pagination.innerHTML = data.pagination || '';
            }
            if (activeCountEl && typeof data.activeCount === 'number') {
                activeCountEl.textContent = String(data.activeCount).padStart(2, '0');
            }
            bindRowActions();
        } catch (err) {
            console.error('Failed to load maintenance schedules:', err);
        }
    };

    if (filterForm) {
        filterForm.addEventListener('submit', (e) => {
            e.preventDefault();
            loadMaintenance();
        });
        filterForm.querySelectorAll('select').forEach((sel) => {
            sel.addEventListener('change', () => loadMaintenance());
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => loadMaintenance(), 260);
        });
    }

    if (pagination) {
        pagination.addEventListener('click', (e) => {
            const link = e.target.closest('a[href]');
            if (!link) return;
            e.preventDefault();
            loadMaintenance(link.href);
        });
    }

    if (selectAll) {
        selectAll.addEventListener('change', () => {
            document.querySelectorAll('.maintenance-row-checkbox').forEach((cb) => {
                cb.checked = selectAll.checked;
            });
        });
    }

    // Drawer Create / Edit
    const drawerId = 'maintenance-form-drawer';
    const crudForm = document.getElementById('maintenance-crud-form');
    const methodInput = document.getElementById('maintenance-form-method');
    const vehicleSelect = document.getElementById('maintenance-vehicle-id');
    const taskTypeSelect = document.getElementById('maintenance-task-type');
    const doneKmInput = document.getElementById('maintenance-last-done-km');
    const doneDateInput = document.getElementById('maintenance-last-done-date');
    const intervalInput = document.getElementById('maintenance-interval-km');
    const notesInput = document.getElementById('maintenance-notes');
    const scheduledInput = document.getElementById('maintenance-scheduled-at');

    const btnAdd = document.getElementById('btn-add-maintenance');
    if (btnAdd && crudForm) {
        btnAdd.addEventListener('click', () => {
            crudForm.action = "{{ route('maintenance.store') }}";
            methodInput.value = 'POST';
            crudForm.reset();
            doneDateInput.value = new Date().toISOString().slice(0, 10);
            intervalInput.value = '10000';
            window.ATS.openDrawer(drawerId);
        });
    }

    if (crudForm) {
        crudForm.addEventListener('submit', (e) => {
            e.preventDefault();
            window.ATS.submitAjaxForm(crudForm, {
                drawerId,
                onSuccess: () => loadMaintenance(),
            });
        });
    }

    // Complete Modal
    const completeModal = document.getElementById('complete-maintenance-modal');
    const completeBackdrop = document.getElementById('complete-modal-backdrop');
    const completeForm = document.getElementById('complete-maintenance-form');
    const completeSubtitle = document.getElementById('complete-modal-subtitle');
    const completeOdometer = document.getElementById('complete-odometer-km');
    const completeDate = document.getElementById('complete-performed-at');
    const completeCost = document.getElementById('complete-cost');
    const completeNotes = document.getElementById('complete-notes');

    const closeCompleteModal = () => {
        if (!completeModal) return;
        completeModal.classList.add('hidden');
        completeModal.classList.remove('flex');
        if (completeBackdrop) completeBackdrop.classList.replace('opacity-100', 'opacity-0');
    };

    ['complete-modal-close', 'complete-modal-cancel', 'complete-modal-backdrop'].forEach((id) => {
        document.getElementById(id)?.addEventListener('click', closeCompleteModal);
    });

    if (completeForm) {
        completeForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            window.ATS.submitAjaxForm(completeForm, {
                onSuccess: (payload) => {
                    closeCompleteModal();
                    if (typeof payload.remainingActiveAlerts === 'number') {
                        window.ATS.updateAlertBadges(payload.remainingActiveAlerts);
                    }
                    loadMaintenance();
                },
            });
        });
    }

    function bindRowActions() {
        document.querySelectorAll('[data-edit-schedule]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const data = JSON.parse(btn.dataset.editSchedule);
                if (!crudForm) return;
                crudForm.action = `/maintenance/${data.id}`;
                methodInput.value = 'PUT';
                vehicleSelect.value = data.vehicle_id || '';
                taskTypeSelect.value = data.task_type || '';
                doneKmInput.value = data.last_done_km ?? '';
                doneDateInput.value = data.last_done_date || '';
                intervalInput.value = data.interval_km ?? '10000';
                notesInput.value = data.notes || '';
                scheduledInput.value = data.scheduled_at || '';
                window.ATS.openDrawer(drawerId);
            });
        });

        document.querySelectorAll('[data-complete-schedule]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const data = JSON.parse(btn.dataset.completeSchedule);
                if (!completeModal || !completeForm) return;
                completeForm.action = `/maintenance/${data.id}/complete`;
                completeSubtitle.textContent = `${data.vehicle_reg} — ${data.task_type_label}`;
                completeOdometer.value = data.vehicle_odometer_km || data.due_at_km || 0;
                completeDate.value = new Date().toISOString().slice(0, 10);
                completeCost.value = '';
                completeNotes.value = data.notes || '';
                completeModal.classList.remove('hidden');
                completeModal.classList.add('flex');
                requestAnimationFrame(() => {
                    if (completeBackdrop) completeBackdrop.classList.replace('opacity-0', 'opacity-100');
                });
            });
        });

        document.querySelectorAll('[data-delete-schedule]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const id = btn.dataset.deleteSchedule;
                const label = btn.dataset.deleteLabel || 'this task';
                if (!confirm(`Delete maintenance task for ${label}?`)) return;

                try {
                    const response = await fetch(`/maintenance/${id}`, {
                        method: 'DELETE',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });
                    const payload = await response.json().catch(() => ({}));
                    if (response.ok) {
                        window.dynaura?.success({ title: 'Deleted', description: payload.message || 'Task deleted.' });
                        loadMaintenance();
                    } else {
                        window.dynaura?.error({ title: 'Error', description: payload.message || 'Could not delete task.' });
                    }
                } catch (err) {
                    console.error(err);
                }
            });
        });
    }

    bindRowActions();
});
</script>
@endpush
