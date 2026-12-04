@extends('layouts.admin')

@section('page-title', 'Admin')

@section('content')
@php
    $canCreate = auth()->user()->hasPermission('roles', 'create');
@endphp

<div class="space-y-5">
    <!-- Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Roles &amp; Permission</h1>

        @if ($canCreate)
            <button
                type="button"
                id="btn-add-role"
                class="apple-press inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#5B5CE6] hover:bg-[#4B4CD6] text-white text-sm font-semibold shadow-sm transition-colors cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Add Role</span>
            </button>
        @endif
    </div>

    <!-- Roles Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Roles &amp; Permission</h2>
                <p class="text-xs font-semibold text-emerald-600 mt-0.5 tabular-nums">
                    Active <span id="roles-active-count">{{ str_pad((string) $activeCount, 2, '0', STR_PAD_LEFT) }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="relative w-full sm:w-64">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.35-4.35"/>
                        </svg>
                    </span>
                    <input
                        id="roles-search"
                        type="search"
                        value="{{ request('search') }}"
                        placeholder="Search"
                        autocomplete="off"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/80 pl-9 pr-3 py-2 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:bg-white focus:outline-none"
                    >
                </div>

                <select
                    id="roles-status-filter"
                    aria-label="Filter by status"
                    class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-xs font-medium text-slate-700 focus:border-[#5B5CE6] focus:bg-white focus:outline-none cursor-pointer"
                >
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3 w-10">
                            <input id="roles-select-all" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-[#5B5CE6] focus:ring-[#5B5CE6]/30 cursor-pointer">
                        </th>
                        <th class="px-4 py-3">Role Name</th>
                        <th class="px-4 py-3">Created Date</th>
                        <th class="px-4 py-3">Created by</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="roles-table-body" class="divide-y divide-slate-100 bg-white text-slate-700">
                    @include('modules.partials.roles-table-body', ['roles' => $roles])
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / Edit Role Slide-Over Drawer -->
<x-slide-drawer id="role-drawer" title="Add Roles">
    <form id="role-form" method="POST" action="{{ route('roles.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="_method" id="role-form-method" value="POST">

        <div>
            <label for="role-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Role Name</label>
            <input id="role-name" type="text" name="name" required placeholder="Enter Role Name"
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none">
            <p data-error-for="name" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="role-created-by" class="block text-xs font-semibold text-slate-700 mb-1.5">Created by</label>
                <input id="role-created-by" type="text" name="created_by" value="{{ auth()->user()->name }}"
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#5B5CE6] focus:outline-none">
            </div>

            <div>
                <label for="role-status" class="block text-xs font-semibold text-slate-700 mb-1.5">Status</label>
                <select id="role-status" name="status" required
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#5B5CE6] focus:outline-none">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>

        <!-- Module Permission Matrix -->
        <div class="pt-2">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-slate-700">Module Permission Matrix</span>
                <button type="button" id="role-toggle-all" class="text-[11px] font-semibold text-[#5B5CE6] hover:underline cursor-pointer">
                    Toggle All
                </button>
            </div>

            <div class="rounded-xl border border-slate-200 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-[11px] font-semibold text-slate-600">
                        <tr>
                            <th class="px-3 py-2 text-left">Module</th>
                            @foreach ($actions as $actionKey => $actionLabel)
                                <th class="px-2 py-2 text-center">{{ $actionLabel }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($modules as $modKey => $modLabel)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-3 py-2 font-medium text-slate-800 whitespace-nowrap">{{ $modLabel }}</td>
                                @foreach ($actions as $actionKey => $actionLabel)
                                    <td class="px-2 py-2 text-center">
                                        <input
                                            type="checkbox"
                                            name="permissions[{{ $modKey }}][{{ $actionKey }}]"
                                            value="1"
                                            data-perm-module="{{ $modKey }}"
                                            data-perm-action="{{ $actionKey }}"
                                            class="role-perm-checkbox h-4 w-4 rounded border-slate-300 text-[#5B5CE6] focus:ring-[#5B5CE6]/30 cursor-pointer"
                                        >
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 grid grid-cols-2 gap-3">
            <button type="button" onclick="window.ATS.closeDrawer('role-drawer')"
                class="apple-press rounded-xl border border-[#5B5CE6] px-4 py-2.5 text-sm font-semibold text-[#5B5CE6] hover:bg-indigo-50 cursor-pointer">
                Cancel
            </button>
            <button type="submit"
                class="apple-press rounded-xl bg-[#5B5CE6] hover:bg-[#4B4CD6] px-4 py-2.5 text-sm font-semibold text-white shadow-sm cursor-pointer">
                Save
            </button>
        </div>
    </form>
</x-slide-drawer>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const baseUrl = @json(route('roles.index'));
    const storeUrl = @json(route('roles.store'));
    const currentUserName = @json(auth()->user()->name);

    const searchInput = document.getElementById('roles-search');
    const statusFilter = document.getElementById('roles-status-filter');
    const tableBody = document.getElementById('roles-table-body');
    const activeCountEl = document.getElementById('roles-active-count');
    const selectAll = document.getElementById('roles-select-all');

    const drawerId = 'role-drawer';
    const form = document.getElementById('role-form');
    const methodInput = document.getElementById('role-form-method');
    const drawerTitle = document.querySelector('#role-drawer h2');
    const permCheckboxes = document.querySelectorAll('.role-perm-checkbox');

    let debounceTimer = null;

    async function fetchRoles() {
        const params = new URLSearchParams();
        if (searchInput.value.trim()) params.set('search', searchInput.value.trim());
        if (statusFilter.value) params.set('status', statusFilter.value);

        const res = await fetch(`${baseUrl}?${params.toString()}`, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!res.ok) return;
        const data = await res.json();
        tableBody.innerHTML = data.html;
        activeCountEl.textContent = String(data.activeCount).padStart(2, '0');
    }

    searchInput?.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(fetchRoles, 260);
    });
    statusFilter?.addEventListener('change', fetchRoles);

    selectAll?.addEventListener('change', () => {
        document.querySelectorAll('.role-row-checkbox').forEach((cb) => {
            cb.checked = selectAll.checked;
        });
    });

    document.getElementById('role-toggle-all')?.addEventListener('click', () => {
        const allChecked = Array.from(permCheckboxes).every((cb) => cb.checked);
        permCheckboxes.forEach((cb) => {
            cb.checked = !allChecked;
        });
    });

    document.getElementById('btn-add-role')?.addEventListener('click', () => {
        form.reset();
        form.action = storeUrl;
        methodInput.value = 'POST';
        drawerTitle.textContent = 'Add Roles';
        document.getElementById('role-created-by').value = currentUserName;
        document.getElementById('role-status').value = 'active';
        permCheckboxes.forEach((cb) => {
            cb.checked = false;
        });
        window.ATS.openDrawer(drawerId);
    });

    tableBody.addEventListener('click', async (e) => {
        const editBtn = e.target.closest('[data-edit-role]');
        if (editBtn) {
            const role = JSON.parse(editBtn.getAttribute('data-edit-role'));
            form.reset();
            form.action = role.update_url;
            methodInput.value = 'PUT';
            drawerTitle.textContent = 'Edit Role';
            document.getElementById('role-name').value = role.name;
            document.getElementById('role-created-by').value = role.created_by || 'Admin';
            document.getElementById('role-status').value = role.status || 'active';

            const perms = role.permissions || {};
            permCheckboxes.forEach((cb) => {
                const mod = cb.getAttribute('data-perm-module');
                const act = cb.getAttribute('data-perm-action');
                cb.checked = Boolean(perms[mod]?.[act]);
            });

            window.ATS.openDrawer(drawerId);
            return;
        }

        const delBtn = e.target.closest('[data-delete-role]');
        if (delBtn) {
            const name = delBtn.getAttribute('data-name');
            if (!confirm(`Delete role "${name}"?`)) return;
            const res = await fetch(delBtn.getAttribute('data-url'), {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
            });
            const payload = await res.json().catch(() => ({}));
            if (res.ok) {
                window.dynaura?.success({ title: 'Deleted', description: payload.message || 'Role deleted.' });
                fetchRoles();
            } else {
                window.dynaura?.error({ title: 'Error', description: payload.message || 'Could not delete role.' });
            }
        }
    });

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        window.ATS.submitAjaxForm(form, {
            drawerId,
            onSuccess: fetchRoles,
        });
    });
});
</script>
@endsection
