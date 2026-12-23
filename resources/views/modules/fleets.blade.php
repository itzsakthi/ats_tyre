@extends('layouts.admin')

@section('page-title', 'Fleet Master')

@section('content')
@php
    $canCreate = auth()->user()->hasPermission('fleets', 'create');
@endphp

<div class="space-y-5">
    <!-- Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Fleet Management</h1>

        @if ($canCreate)
            <button
                type="button"
                id="btn-add-fleet"
                class="apple-press inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#5B5CE6] hover:bg-[#4B4CD6] text-white text-sm font-semibold shadow-sm transition-colors cursor-pointer"
            >
                <x-icons.add-fleet class="w-4 h-4" />
                <span>Add Fleet</span>
            </button>
        @endif
    </div>

    <!-- Fleet Master Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <!-- Card Header -->
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 tracking-tight">
                    Fleet Master (<span id="fleets-total-count" class="tabular-nums">{{ $totalFleets }}</span> Fleets)
                </h2>
                <p class="text-xs font-semibold text-emerald-600 mt-0.5 tabular-nums">
                    Active Alerts <span id="fleets-active-alerts">{{ str_pad((string) $activeAlertsCount, 2, '0', STR_PAD_LEFT) }}</span>
                </p>
            </div>

            <div class="relative w-full sm:w-72">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.35-4.35"/>
                    </svg>
                </span>
                <input
                    id="fleets-search"
                    type="search"
                    value="{{ request('search') }}"
                    data-url="{{ route('fleets.index') }}"
                    placeholder="Search"
                    autocomplete="off"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/80 pl-9 pr-3 py-2 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:bg-white focus:outline-none"
                >
            </div>
        </div>

        <!-- Responsive Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3 w-10">
                            <input
                                id="fleets-select-all"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-[#5B5CE6] focus:ring-[#5B5CE6]/30 cursor-pointer"
                                aria-label="Select all fleets"
                            >
                        </th>
                        <th class="px-4 py-3">Fleet Name</th>
                        <th class="px-4 py-3">TMC Name</th>
                        <th class="px-4 py-3">Branch</th>
                        <th class="px-4 py-3">Vehicles</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Contact</th>
                        <th class="px-4 py-3">Last inspection date</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="fleets-table-body" class="divide-y divide-slate-100 bg-white text-slate-700">
                    @include('modules.partials.fleets-table-body', ['fleets' => $fleets])
                </tbody>
            </table>
        </div>

        <!-- Footer / Pagination -->
        <div id="fleets-pagination" class="{{ $fleets->hasPages() ? 'px-5 py-3.5 border-t border-slate-100 bg-slate-50/40' : 'hidden' }}">
            @if ($fleets->hasPages())
                {{ $fleets->onEachSide(1)->links() }}
            @endif
        </div>
    </div>
</div>

<!-- Delete Fleet Confirmation Modal -->
<div id="delete-fleet-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" aria-hidden="true">
    <div id="delete-fleet-backdrop" class="apple-backdrop fixed inset-0 bg-slate-900/40 backdrop-blur-xs opacity-0"></div>
    <div class="relative z-10 w-full max-w-md rounded-2xl bg-white shadow-2xl border border-slate-100 p-6">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <h3 class="text-base font-bold text-slate-900">Delete Fleet</h3>
                <p class="text-xs text-slate-500 mt-1">
                    Are you sure you want to delete <span id="delete-fleet-name" class="font-semibold text-slate-800"></span>? Linked vehicles and records will also be removed.
                </p>
            </div>
        </div>
        <div class="mt-5 flex items-center justify-end gap-2.5">
            <button
                type="button"
                id="delete-fleet-cancel"
                class="apple-press px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
            >
                Cancel
            </button>
            <button
                type="button"
                id="delete-fleet-confirm"
                class="apple-press px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-xs font-semibold text-white cursor-pointer"
            >
                Delete Fleet
            </button>
        </div>
    </div>
</div>
@endsection

@push('drawers')
<x-slide-drawer id="fleet-drawer" title="Add Fleet">
    <form id="fleet-form" method="POST" action="{{ route('fleets.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="_method" id="fleet-form-method" value="POST">

        <div>
            <label for="fleet-tmc-id" class="block text-xs font-semibold text-slate-700 mb-1.5">TMC Name</label>
            <select
                id="fleet-tmc-id"
                name="tmc_id"
                required
                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15 cursor-pointer"
            >
                <option value="">Select TMC</option>
                @foreach ($tmcs ?? [] as $tmc)
                    <option value="{{ $tmc->id }}">{{ $tmc->name }}</option>
                @endforeach
            </select>
            <p data-error-for="tmc_id" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="fleet-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Fleet Name</label>
            <input
                id="fleet-name"
                name="name"
                type="text"
                placeholder="Enter Fleet Name"
                required
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15"
            >
            <p data-error-for="name" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="fleet-branch" class="block text-xs font-semibold text-slate-700 mb-1.5">Branch / Location</label>
            <input
                id="fleet-branch"
                name="branch_city"
                type="text"
                placeholder="Enter Branch / Location"
                required
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15"
            >
            <p data-error-for="branch_city" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="fleet-contact-person" class="block text-xs font-semibold text-slate-700 mb-1.5">Contact Person Name</label>
            <input
                id="fleet-contact-person"
                name="contact_person"
                type="text"
                placeholder="Enter Contact Person Name"
                required
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15"
            >
            <p data-error-for="contact_person" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="fleet-phone" class="block text-xs font-semibold text-slate-700 mb-1.5">Phone</label>
            <input
                id="fleet-phone"
                name="contact_phone"
                type="text"
                placeholder="Enter Phone"
                required
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15"
            >
            <p data-error-for="contact_phone" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="fleet-password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                Password
                <span id="fleet-password-hint" class="font-normal text-slate-400">(optional — creates Fleet Manager login)</span>
            </label>
            <input
                id="fleet-password"
                name="password"
                type="password"
                placeholder="Enter Password"
                autocomplete="new-password"
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15"
            >
            <p data-error-for="password" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="fleet-password-confirm" class="block text-xs font-semibold text-slate-700 mb-1.5">Confirm Password</label>
            <input
                id="fleet-password-confirm"
                name="password_confirmation"
                type="password"
                placeholder="Enter Password"
                autocomplete="new-password"
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15"
            >
            <p data-error-for="password_confirmation" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="fleet-status" class="block text-xs font-semibold text-slate-700 mb-1.5">Status</label>
            <select
                id="fleet-status"
                name="status"
                required
                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15 cursor-pointer"
            >
                <option value="active">Active</option>
                <option value="on_hold">On-hold</option>
                <option value="inactive">In-Active</option>
            </select>
            <p data-error-for="status" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div class="pt-4 flex items-center gap-3">
            <button
                type="button"
                onclick="window.ATS.closeDrawer('fleet-drawer')"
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
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('fleets-search');
    const tbody = document.getElementById('fleets-table-body');
    const paginationEl = document.getElementById('fleets-pagination');
    const totalCountEl = document.getElementById('fleets-total-count');
    const alertsCountEl = document.getElementById('fleets-active-alerts');
    const selectAll = document.getElementById('fleets-select-all');

    const drawer = document.getElementById('fleet-drawer');
    const drawerTitle = drawer?.querySelector('h2');
    const form = document.getElementById('fleet-form');
    const methodInput = document.getElementById('fleet-form-method');
    const passwordHint = document.getElementById('fleet-password-hint');

    const storeUrl = @json(route('fleets.store'));
    const baseUrl = @json(url('/fleets'));

    let searchTimer = null;
    let currentPageUrl = null;

    async function fetchFleets(url = null) {
        const targetUrl = new URL(url || searchInput.dataset.url, window.location.origin);
        const q = searchInput.value.trim();
        if (q) {
            targetUrl.searchParams.set('search', q);
        } else if (!url) {
            targetUrl.searchParams.delete('search');
        }

        const res = await fetch(targetUrl.toString(), {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!res.ok) return;
        const data = await res.json();

        tbody.innerHTML = data.html;
        totalCountEl.textContent = data.totalFleets;
        alertsCountEl.textContent = String(data.activeAlertsCount).padStart(2, '0');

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
        searchTimer = setTimeout(() => fetchFleets(), 200);
    });

    paginationEl?.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (!link) return;
        e.preventDefault();
        fetchFleets(link.href);
    });

    selectAll?.addEventListener('change', () => {
        tbody.querySelectorAll('.fleet-row-checkbox').forEach((cb) => {
            cb.checked = selectAll.checked;
        });
    });

    function clearErrors() {
        form.querySelectorAll('[data-error-for]').forEach((el) => {
            el.textContent = '';
            el.classList.add('hidden');
        });
    }

    function openAddFleet() {
        clearErrors();
        form.reset();
        form.action = storeUrl;
        methodInput.value = 'POST';
        if (drawerTitle) drawerTitle.textContent = 'Add Fleet';
        if (passwordHint) passwordHint.textContent = '(optional — creates Fleet Manager login)';
        window.ATS.openDrawer('fleet-drawer');
    }

    function openEditFleet(fleet) {
        clearErrors();
        form.reset();
        form.action = `${baseUrl}/${fleet.id}`;
        methodInput.value = 'PUT';
        if (drawerTitle) drawerTitle.textContent = 'Edit Fleet';
        if (passwordHint) passwordHint.textContent = '(leave blank to keep current password)';

        document.getElementById('fleet-tmc-id').value = fleet.tmc_id || '';
        document.getElementById('fleet-name').value = fleet.name || '';
        document.getElementById('fleet-branch').value = fleet.branch_city || '';
        document.getElementById('fleet-contact-person').value = fleet.contact_person || '';
        document.getElementById('fleet-phone').value = fleet.contact_phone || '';
        document.getElementById('fleet-status').value = fleet.status || 'active';

        window.ATS.openDrawer('fleet-drawer');
    }

    document.getElementById('btn-add-fleet')?.addEventListener('click', openAddFleet);

    form?.addEventListener('submit', (e) => {
        e.preventDefault();
        window.ATS.submitAjaxForm(form, {
            drawerId: 'fleet-drawer',
            onSuccess: () => fetchFleets(currentPageUrl),
        });
    });

    // Delete Modal
    const deleteModal = document.getElementById('delete-fleet-modal');
    const deleteBackdrop = document.getElementById('delete-fleet-backdrop');
    const deleteNameEl = document.getElementById('delete-fleet-name');
    const deleteConfirmBtn = document.getElementById('delete-fleet-confirm');
    const deleteCancelBtn = document.getElementById('delete-fleet-cancel');
    let pendingDeleteId = null;

    function openDeleteModal(id, name) {
        pendingDeleteId = id;
        deleteNameEl.textContent = name;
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
                window.dynaura?.success({ title: 'Deleted', description: data.message || 'Fleet deleted.' });
                closeDeleteModal();
                fetchFleets(currentPageUrl);
            } else {
                window.dynaura?.error({ title: 'Failed', description: data.message || 'Could not delete fleet.' });
            }
        } finally {
            deleteConfirmBtn.disabled = false;
        }
    });

    tbody.addEventListener('click', (e) => {
        const editBtn = e.target.closest('[data-edit-fleet]');
        if (editBtn) {
            const fleet = JSON.parse(editBtn.getAttribute('data-edit-fleet'));
            openEditFleet(fleet);
            return;
        }

        const delBtn = e.target.closest('[data-delete-fleet]');
        if (delBtn) {
            openDeleteModal(
                delBtn.getAttribute('data-delete-fleet'),
                delBtn.getAttribute('data-fleet-name')
            );
        }
    });
});
</script>
@endpush
