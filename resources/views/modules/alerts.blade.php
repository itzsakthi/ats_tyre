@extends('layouts.admin')

@section('page-title', 'Alerts')

@section('content')
<div class="space-y-5">
    <!-- Page Header -->
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Alerts Management</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
            <span id="alerts-subtitle-count" class="font-semibold text-slate-700 tabular-nums">{{ $activeCount }}</span>
            active alerts across {{ auth()->user()->isAdmin() ? 'all fleets' : (auth()->user()->fleet?->name ?? 'your fleet') }}
        </p>
    </div>

    <!-- Active Alerts Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <!-- Card Header + 4 Live Filter Dropdowns -->
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <h2 class="text-base font-bold text-slate-900 tracking-tight">
                    Active Alerts (<span id="alerts-card-count" class="tabular-nums">{{ $activeCount }}</span>)
                </h2>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 tabular-nums">
                    Active Alerts {{ str_pad((string) $alerts->total(), 2, '0', STR_PAD_LEFT) }}
                </span>
            </div>

            <form id="alerts-filter-form" data-url="{{ route('alerts.index') }}" class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                <select
                    name="fleet_id"
                    aria-label="Filter by Fleet"
                    class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-[#074799] focus:bg-white focus:outline-none cursor-pointer"
                >
                    <option value="">All Fleets</option>
                    @foreach ($fleets as $fleet)
                        <option value="{{ $fleet->id }}" @selected(request('fleet_id') == $fleet->id)>{{ $fleet->name }}</option>
                    @endforeach
                </select>

                <select
                    name="vehicle_id"
                    aria-label="Filter by Vehicle"
                    class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-[#074799] focus:bg-white focus:outline-none cursor-pointer"
                >
                    <option value="">All Vehicle</option>
                    @foreach ($vehicles as $vehicle)
                        <option value="{{ $vehicle->id }}" @selected(request('vehicle_id') == $vehicle->id)>{{ $vehicle->registration_no }}</option>
                    @endforeach
                </select>

                <select
                    name="category"
                    aria-label="Filter by Alert Type"
                    class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-[#074799] focus:bg-white focus:outline-none cursor-pointer"
                >
                    <option value="">All Alert Type</option>
                    @foreach ($alertTypes as $key => $label)
                        <option value="{{ $key }}" @selected(request('category') === $key)>{{ $label }}</option>
                    @endforeach
                </select>

                <select
                    name="severity"
                    aria-label="Filter by Severity"
                    class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-[#074799] focus:bg-white focus:outline-none cursor-pointer"
                >
                    <option value="">All Severity</option>
                    <option value="high" @selected(request('severity') === 'high')>High</option>
                    <option value="medium" @selected(request('severity') === 'medium')>Medium</option>
                    <option value="low" @selected(request('severity') === 'low')>Low</option>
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
                                id="alerts-select-all"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-[#074799] focus:ring-[#074799]/30 cursor-pointer"
                                aria-label="Select all alerts"
                            >
                        </th>
                        <th class="px-4 py-3">Fleet</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Vehicle</th>
                        <th class="px-4 py-3">Tyre Pos.</th>
                        <th class="px-4 py-3">Detail</th>
                        <th class="px-4 py-3">Raised</th>
                        <th class="px-4 py-3">Priority</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody id="alerts-table-body" class="divide-y divide-slate-100 bg-white text-slate-700">
                    @include('modules.partials.alerts-table-body', ['alerts' => $alerts])
                </tbody>
            </table>
        </div>

        <div id="alerts-pagination" class="{{ $alerts->hasPages() ? 'px-5 py-3.5 border-t border-slate-100 bg-slate-50/40' : 'hidden' }}">
            @if ($alerts->hasPages())
                {{ $alerts->onEachSide(1)->links() }}
            @endif
        </div>
    </div>
</div>

<!-- Resolve Confirmation Modal -->
<div id="resolve-alert-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" aria-hidden="true">
    <div id="resolve-modal-backdrop" class="apple-backdrop fixed inset-0 bg-slate-900/40 backdrop-blur-xs opacity-0"></div>
    <div class="relative z-10 w-full max-w-md rounded-2xl bg-white shadow-2xl border border-slate-100 p-6">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="min-w-0 flex-1">
                <h3 class="text-base font-bold text-slate-900 tracking-tight">Resolve Alert?</h3>
                <p id="resolve-modal-title" class="text-xs font-semibold text-slate-700 mt-1"></p>
                <p id="resolve-modal-detail" class="text-xs text-slate-500 mt-0.5"></p>
            </div>
        </div>

        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
            <button
                type="button"
                id="resolve-modal-cancel"
                class="apple-press px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
            >
                Cancel
            </button>
            <button
                type="button"
                id="resolve-modal-confirm"
                class="apple-press px-4 py-2 rounded-xl bg-[#074799] hover:bg-[#0A4DA2] text-xs font-semibold text-white shadow-xs cursor-pointer"
            >
                Confirm Resolve
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const filterForm = document.getElementById('alerts-filter-form');
    const tableBody = document.getElementById('alerts-table-body');
    const paginationWrap = document.getElementById('alerts-pagination');
    const subtitleCount = document.getElementById('alerts-subtitle-count');
    const cardCount = document.getElementById('alerts-card-count');
    const selectAll = document.getElementById('alerts-select-all');

    // Bulk checkbox toggle
    selectAll?.addEventListener('change', () => {
        document.querySelectorAll('.alert-row-checkbox').forEach((cb) => {
            cb.checked = selectAll.checked;
        });
    });

    // Live AJAX filter dropdowns
    async function loadFilteredAlerts(pageUrl = null) {
        if (!filterForm || !tableBody) return;
        const params = new URLSearchParams(new FormData(filterForm));
        const url = pageUrl || `${filterForm.dataset.url}?${params.toString()}`;

        try {
            const res = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const data = await res.json();
            tableBody.innerHTML = data.html;
            if (subtitleCount) subtitleCount.textContent = data.activeCount;
            if (cardCount) cardCount.textContent = data.activeCount;
            window.ATS?.updateAlertBadges(data.activeCount);

            if (paginationWrap) {
                if (data.pagination) {
                    paginationWrap.innerHTML = data.pagination;
                    paginationWrap.classList.remove('hidden');
                    paginationWrap.classList.add('px-5', 'py-3.5', 'border-t', 'border-slate-100', 'bg-slate-50/40');
                } else {
                    paginationWrap.innerHTML = '';
                    paginationWrap.classList.add('hidden');
                }
            }

            if (selectAll) selectAll.checked = false;
            window.history.replaceState({}, '', url);
        } catch (_) {}
    }

    filterForm?.querySelectorAll('select').forEach((sel) => {
        sel.addEventListener('change', () => loadFilteredAlerts());
    });

    // Resolve Modal logic
    const modal = document.getElementById('resolve-alert-modal');
    const backdrop = document.getElementById('resolve-modal-backdrop');
    const modalTitle = document.getElementById('resolve-modal-title');
    const modalDetail = document.getElementById('resolve-modal-detail');
    const cancelBtn = document.getElementById('resolve-modal-cancel');
    const confirmBtn = document.getElementById('resolve-modal-confirm');

    let pendingResolve = null;

    function openResolveModal(payload) {
        pendingResolve = payload;
        modalTitle.textContent = payload.title || '';
        modalDetail.textContent = payload.detail || '';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
        requestAnimationFrame(() => backdrop?.classList.replace('opacity-0', 'opacity-100'));
    }

    function closeResolveModal() {
        backdrop?.classList.replace('opacity-100', 'opacity-0');
        modal.setAttribute('aria-hidden', 'true');
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            pendingResolve = null;
        }, 200);
    }

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-resolve-alert]');
        if (!btn) return;
        openResolveModal({
            id: btn.dataset.alertId,
            url: btn.dataset.resolveUrl,
            title: btn.dataset.alertTitle,
            detail: btn.dataset.alertDetail,
        });
    });

    cancelBtn?.addEventListener('click', closeResolveModal);
    backdrop?.addEventListener('click', closeResolveModal);

    confirmBtn?.addEventListener('click', async () => {
        if (!pendingResolve) return;
        const { id, url } = pendingResolve;
        confirmBtn.disabled = true;
        confirmBtn.classList.add('opacity-70');

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
            });
            const data = await res.json().catch(() => ({}));

            if (!res.ok) {
                window.dynaura?.error({
                    title: 'Failed to resolve',
                    description: data.message || 'Could not resolve this alert.',
                });
                return;
            }

            // Update row visually & remove active row smoothly
            const row = document.getElementById(`alert-row-${id}`);
            if (row) {
                row.style.transition = 'opacity 220ms ease, transform 220ms ease';
                row.style.opacity = '0';
                row.style.transform = 'translateX(8px)';
                setTimeout(() => row.remove(), 230);
            }

            const remaining = data.remainingActive ?? 0;
            if (subtitleCount) subtitleCount.textContent = remaining;
            if (cardCount) cardCount.textContent = remaining;
            window.ATS?.updateAlertBadges(remaining);

            window.dynaura?.success({
                title: 'Alert Resolved',
                description: data.message || 'Alert marked as resolved.',
            });
            closeResolveModal();
        } catch (_) {
            window.dynaura?.error({
                title: 'Network error',
                description: 'Could not reach the server.',
            });
        } finally {
            confirmBtn.disabled = false;
            confirmBtn.classList.remove('opacity-70');
        }
    });
});
</script>
@endpush
