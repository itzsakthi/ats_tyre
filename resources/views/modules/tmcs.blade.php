@extends('layouts.admin')

@section('page-title', 'TMC Master')

@section('content')
<div class="space-y-5">
    <!-- Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">TMC Management</h1>

        <button
            type="button"
            id="btn-add-tmc"
            class="apple-press inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#5B5CE6] hover:bg-[#4B4CD6] text-white text-sm font-semibold shadow-sm transition-colors cursor-pointer"
        >
            <x-icons.add-tmc class="w-4 h-4" />
            <span>Add TMC</span>
        </button>
    </div>

    <!-- TMC Master Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <!-- Card Header -->
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 tracking-tight">
                    TMC Master (<span id="tmcs-total-count" class="tabular-nums">{{ $totalTmcs }}</span> TMCs)
                </h2>
                <p class="text-xs font-semibold text-emerald-600 mt-0.5 tabular-nums">
                    Active <span id="tmcs-active-count">{{ str_pad((string) $activeTmcs, 2, '0', STR_PAD_LEFT) }}</span>
                </p>
            </div>

            <div class="relative w-full sm:w-72">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.35-4.35"/>
                    </svg>
                </span>
                <input
                    id="tmcs-search"
                    type="search"
                    value="{{ request('search') }}"
                    data-url="{{ route('tmcs.index') }}"
                    placeholder="Search TMC..."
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
                        <th class="px-4 py-3">TMC Name</th>
                        <th class="px-4 py-3">Code</th>
                        <th class="px-4 py-3">Location</th>
                        <th class="px-4 py-3">Contact Person</th>
                        <th class="px-4 py-3">Phone</th>
                        <th class="px-4 py-3">Mapped Fleets</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="tmcs-table-body" class="divide-y divide-slate-100 bg-white text-slate-700">
                    @include('modules.partials.tmcs-table-body', ['tmcs' => $tmcs])
                </tbody>
            </table>
        </div>

        <!-- Footer / Pagination -->
        <div id="tmcs-pagination" class="{{ $tmcs->hasPages() ? 'px-5 py-3.5 border-t border-slate-100 bg-slate-50/40' : 'hidden' }}">
            @if ($tmcs->hasPages())
                {{ $tmcs->onEachSide(1)->links() }}
            @endif
        </div>
    </div>
</div>

<!-- Delete TMC Confirmation Modal -->
<div id="delete-tmc-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" aria-hidden="true">
    <div id="delete-tmc-backdrop" class="apple-backdrop fixed inset-0 bg-slate-900/40 backdrop-blur-xs opacity-0"></div>
    <div class="relative z-10 w-full max-w-md rounded-2xl bg-white shadow-2xl border border-slate-100 p-6">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <h3 class="text-base font-bold text-slate-900">Delete TMC</h3>
                <p class="text-xs text-slate-500 mt-1">
                    Are you sure you want to delete <span id="delete-tmc-name" class="font-semibold text-slate-800"></span>? Mapped fleets and users will be unlinked.
                </p>
            </div>
        </div>
        <div class="mt-5 flex items-center justify-end gap-2.5">
            <button
                type="button"
                id="delete-tmc-cancel"
                class="apple-press px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
            >
                Cancel
            </button>
            <button
                type="button"
                id="delete-tmc-confirm"
                class="apple-press px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-xs font-semibold text-white cursor-pointer"
            >
                Delete TMC
            </button>
        </div>
    </div>
</div>
@endsection

@push('drawers')
<x-slide-drawer id="tmc-drawer" title="Add TMC">
    <form id="tmc-form" method="POST" action="{{ route('tmcs.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="_method" id="tmc-form-method" value="POST">

        <div>
            <label for="tmc-name" class="block text-xs font-semibold text-slate-700 mb-1.5">TMC Name</label>
            <input
                id="tmc-name"
                name="name"
                type="text"
                placeholder="Enter TMC Name (e.g. EATS Trichy TMC)"
                required
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15"
            >
            <p data-error-for="name" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="tmc-code" class="block text-xs font-semibold text-slate-700 mb-1.5">
                TMC Code
                <span class="font-normal text-slate-400">(optional — auto-generated if blank)</span>
            </label>
            <input
                id="tmc-code"
                name="code"
                type="text"
                placeholder="e.g. TMC-TRY"
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 uppercase focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15"
            >
            <p data-error-for="code" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="tmc-location" class="block text-xs font-semibold text-slate-700 mb-1.5">Location</label>
            <input
                id="tmc-location"
                name="location"
                type="text"
                placeholder="Enter City / Hub Location"
                required
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15"
            >
            <p data-error-for="location" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="tmc-contact-person" class="block text-xs font-semibold text-slate-700 mb-1.5">Contact Person Name</label>
            <input
                id="tmc-contact-person"
                name="contact_person"
                type="text"
                placeholder="Enter Contact Person Name"
                required
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15"
            >
            <p data-error-for="contact_person" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="tmc-phone" class="block text-xs font-semibold text-slate-700 mb-1.5">Phone</label>
            <input
                id="tmc-phone"
                name="phone"
                type="text"
                placeholder="Enter Phone"
                required
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15"
            >
            <p data-error-for="phone" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="tmc-status" class="block text-xs font-semibold text-slate-700 mb-1.5">Status</label>
            <select
                id="tmc-status"
                name="status"
                required
                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-[#5B5CE6] focus:outline-none focus:ring-2 focus:ring-[#5B5CE6]/15 cursor-pointer"
            >
                <option value="active">Active</option>
                <option value="inactive">In-Active</option>
            </select>
            <p data-error-for="status" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div class="pt-4 flex items-center gap-3">
            <button
                type="button"
                onclick="window.ATS.closeDrawer('tmc-drawer')"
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
    const searchInput = document.getElementById('tmcs-search');
    const tbody = document.getElementById('tmcs-table-body');
    const paginationEl = document.getElementById('tmcs-pagination');
    const totalCountEl = document.getElementById('tmcs-total-count');
    const activeCountEl = document.getElementById('tmcs-active-count');

    const drawer = document.getElementById('tmc-drawer');
    const drawerTitle = drawer?.querySelector('h2');
    const form = document.getElementById('tmc-form');
    const methodInput = document.getElementById('tmc-form-method');

    const storeUrl = @json(route('tmcs.store'));
    const baseUrl = @json(url('/tmcs'));

    let searchTimer = null;
    let currentPageUrl = null;

    async function fetchTmcs(url = null) {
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
        totalCountEl.textContent = data.totalTmcs;
        activeCountEl.textContent = String(data.activeTmcs).padStart(2, '0');

        if (data.pagination) {
            paginationEl.innerHTML = data.pagination;
            paginationEl.classList.remove('hidden');
            paginationEl.classList.add('px-5', 'py-3.5', 'border-t', 'border-slate-100', 'bg-slate-50/40');
        } else {
            paginationEl.innerHTML = '';
            paginationEl.classList.add('hidden');
        }

        currentPageUrl = targetUrl.toString();
    }

    searchInput?.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => fetchTmcs(), 200);
    });

    paginationEl?.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (!link) return;
        e.preventDefault();
        fetchTmcs(link.href);
    });

    function clearErrors() {
        form.querySelectorAll('[data-error-for]').forEach((el) => {
            el.textContent = '';
            el.classList.add('hidden');
        });
    }

    function openAddTmc() {
        clearErrors();
        form.reset();
        form.action = storeUrl;
        methodInput.value = 'POST';
        if (drawerTitle) drawerTitle.textContent = 'Add TMC';
        window.ATS.openDrawer('tmc-drawer');
    }

    function openEditTmc(tmc) {
        clearErrors();
        form.reset();
        form.action = `${baseUrl}/${tmc.id}`;
        methodInput.value = 'PUT';
        if (drawerTitle) drawerTitle.textContent = 'Edit TMC';

        document.getElementById('tmc-name').value = tmc.name || '';
        document.getElementById('tmc-code').value = tmc.code || '';
        document.getElementById('tmc-location').value = tmc.location || '';
        document.getElementById('tmc-contact-person').value = tmc.contact_person || '';
        document.getElementById('tmc-phone').value = tmc.phone || '';
        document.getElementById('tmc-status').value = tmc.status || 'active';

        window.ATS.openDrawer('tmc-drawer');
    }

    document.getElementById('btn-add-tmc')?.addEventListener('click', openAddTmc);

    form?.addEventListener('submit', (e) => {
        e.preventDefault();
        window.ATS.submitAjaxForm(form, {
            drawerId: 'tmc-drawer',
            onSuccess: () => fetchTmcs(currentPageUrl),
        });
    });

    const deleteModal = document.getElementById('delete-tmc-modal');
    const deleteBackdrop = document.getElementById('delete-tmc-backdrop');
    const deleteNameEl = document.getElementById('delete-tmc-name');
    const deleteConfirmBtn = document.getElementById('delete-tmc-confirm');
    const deleteCancelBtn = document.getElementById('delete-tmc-cancel');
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
                window.dynaura?.success({ title: 'Deleted', description: data.message || 'TMC deleted.' });
                closeDeleteModal();
                fetchTmcs(currentPageUrl);
            } else {
                window.dynaura?.error({ title: 'Failed', description: data.message || 'Could not delete TMC.' });
            }
        } finally {
            deleteConfirmBtn.disabled = false;
        }
    });

    tbody.addEventListener('click', (e) => {
        const editBtn = e.target.closest('[data-edit-tmc]');
        if (editBtn) {
            const tmc = JSON.parse(editBtn.getAttribute('data-edit-tmc'));
            openEditTmc(tmc);
            return;
        }

        const delBtn = e.target.closest('[data-delete-tmc]');
        if (delBtn) {
            openDeleteModal(
                delBtn.getAttribute('data-delete-tmc'),
                delBtn.getAttribute('data-tmc-name')
            );
        }
    });
});
</script>
@endpush
