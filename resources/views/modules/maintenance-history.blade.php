@extends('layouts.admin')

@section('page-title', 'Operations')

@section('content')
<div class="space-y-5">
    <!-- Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Maintenance History</h1>

            <!-- Sub-navigation Toggle -->
            <div class="inline-flex items-center rounded-xl bg-slate-100 p-1 border border-slate-200/70">
                <a
                    href="{{ route('maintenance.index') }}"
                    class="px-3 py-1 rounded-lg text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors"
                >
                    Schedules
                </a>
                <a
                    href="{{ route('maintenance.history') }}"
                    class="px-3 py-1 rounded-lg text-xs font-semibold bg-white text-slate-900 shadow-xs"
                >
                    Maintenance History
                </a>
            </div>
        </div>
    </div>

    <!-- Maintenance History Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <!-- Card Header + Search + Task Type Filter -->
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Maintenance History</h2>
                <p class="text-xs font-semibold text-emerald-600 mt-0.5 tabular-nums">
                    Active <span id="history-active-count">{{ str_pad((string) $activeCount, 2, '0', STR_PAD_LEFT) }}</span>
                </p>
            </div>

            <form id="history-filter-form" data-url="{{ route('maintenance.history') }}" class="flex flex-wrap items-center gap-2">
                <div class="relative w-full sm:w-56">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.35-4.35"/>
                        </svg>
                    </span>
                    <input
                        id="history-search"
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
                                id="history-select-all"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-[#5B5CE6] focus:ring-[#5B5CE6]/30 cursor-pointer"
                                aria-label="Select all history records"
                            >
                        </th>
                        <th class="px-4 py-3">Vehicle</th>
                        <th class="px-4 py-3">Fleet</th>
                        <th class="px-4 py-3">Task Type</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">KM at Service</th>
                        <th class="px-4 py-3">Technician</th>
                        <th class="px-4 py-3">Notes</th>
                        <th class="px-4 py-3">Next Due</th>
                    </tr>
                </thead>
                <tbody id="history-table-body" class="divide-y divide-slate-100 text-slate-700 bg-white">
                    @include('modules.partials.maintenance-history-table-body', ['histories' => $histories])
                </tbody>
            </table>
        </div>

        <!-- Footer & Pagination -->
        <div class="px-5 py-3.5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500">
            <span>
                Showing data {{ $histories->firstItem() ?? 0 }} to {{ $histories->lastItem() ?? 0 }} of {{ $histories->total() }} entries
            </span>
            <div id="history-pagination">
                @if ($histories->hasPages())
                    {{ $histories->onEachSide(1)->links() }}
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const filterForm = document.getElementById('history-filter-form');
    const searchInput = document.getElementById('history-search');
    const tbody = document.getElementById('history-table-body');
    const pagination = document.getElementById('history-pagination');
    const activeCountEl = document.getElementById('history-active-count');
    const selectAll = document.getElementById('history-select-all');
    let debounceTimer = null;

    const loadHistory = async (urlOverride = null) => {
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
        } catch (err) {
            console.error('Failed to load maintenance history:', err);
        }
    };

    if (filterForm) {
        filterForm.addEventListener('submit', (e) => {
            e.preventDefault();
            loadHistory();
        });
        filterForm.querySelectorAll('select').forEach((sel) => {
            sel.addEventListener('change', () => loadHistory());
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => loadHistory(), 260);
        });
    }

    if (pagination) {
        pagination.addEventListener('click', (e) => {
            const link = e.target.closest('a[href]');
            if (!link) return;
            e.preventDefault();
            loadHistory(link.href);
        });
    }

    if (selectAll) {
        selectAll.addEventListener('change', () => {
            document.querySelectorAll('.history-row-checkbox').forEach((cb) => {
                cb.checked = selectAll.checked;
            });
        });
    }
});
</script>
@endpush
