@extends('layouts.admin')

@section('page-title', 'Admin')

@section('content')
@php
    $canCreate = auth()->user()->hasPermission('users', 'create');
@endphp

<div class="space-y-5">
    <!-- Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">User List</h1>

        @if ($canCreate)
            <button
                type="button"
                id="btn-add-user"
                class="apple-press inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#5B5CE6] hover:bg-[#4B4CD6] text-white text-sm font-semibold shadow-sm transition-colors cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Add User</span>
            </button>
        @endif
    </div>

    <!-- User List Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <!-- Card Header -->
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 tracking-tight">User List</h2>
                <p class="text-xs font-semibold text-emerald-600 mt-0.5 tabular-nums">
                    Active <span id="users-active-count">{{ str_pad((string) $activeCount, 2, '0', STR_PAD_LEFT) }}</span>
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
                        id="users-search"
                        type="search"
                        value="{{ request('search') }}"
                        placeholder="Search"
                        autocomplete="off"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/80 pl-9 pr-3 py-2 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-[#5B5CE6] focus:bg-white focus:outline-none"
                    >
                </div>

                <select
                    id="users-role-filter"
                    aria-label="Filter by role"
                    class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-xs font-medium text-slate-700 focus:border-[#5B5CE6] focus:bg-white focus:outline-none cursor-pointer"
                >
                    <option value="">All Roles</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected((int) request('role_id') === (int) $role->id)>{{ $role->name }}</option>
                    @endforeach
                </select>

                <select
                    id="users-status-filter"
                    aria-label="Filter by status"
                    class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-xs font-medium text-slate-700 focus:border-[#5B5CE6] focus:bg-white focus:outline-none cursor-pointer"
                >
                    <option value="">All Status</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
            </div>
        </div>

        <!-- Responsive Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3 w-10">
                            <input id="users-select-all" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-[#5B5CE6] focus:ring-[#5B5CE6]/30 cursor-pointer">
                        </th>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Fleet</th>
                        <th class="px-4 py-3">Branch</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="users-table-body" class="divide-y divide-slate-100 bg-white text-slate-700">
                    @include('modules.partials.users-table-body', ['users' => $users])
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div id="users-pagination" class="{{ $users->hasPages() ? 'px-5 py-3.5 border-t border-slate-100 bg-slate-50/40' : 'hidden' }}">
            @if ($users->hasPages())
                {{ $users->onEachSide(1)->links() }}
            @endif
        </div>
    </div>
</div>

<!-- Add / Edit User Slide-Over Drawer -->
<x-slide-drawer id="user-drawer" title="Add User">
    <form id="user-form" method="POST" action="{{ route('users.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="_method" id="user-form-method" value="POST">

        <div>
            <label for="user-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Full Name</label>
            <input id="user-name" type="text" name="name" required placeholder="Enter Full Name"
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none">
            <p data-error-for="name" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="user-email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email</label>
            <input id="user-email" type="email" name="email" required placeholder="Enter Email"
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none">
            <p data-error-for="email" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="user-role" class="block text-xs font-semibold text-slate-700 mb-1.5">Role</label>
            <select id="user-role" name="role_id" required
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#5B5CE6] focus:outline-none">
                <option value="">Select Role</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                @endforeach
            </select>
            <p data-error-for="role_id" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="user-phone" class="block text-xs font-semibold text-slate-700 mb-1.5">Phone</label>
            <input id="user-phone" type="text" name="phone" placeholder="Enter Phone Number"
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none">
            <p data-error-for="phone" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="user-fleet" class="block text-xs font-semibold text-slate-700 mb-1.5">Assigned Fleet</label>
            <select id="user-fleet" name="fleet_id"
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#5B5CE6] focus:outline-none">
                <option value="">All Fleets (Global)</option>
                @foreach ($fleets as $fleet)
                    <option value="{{ $fleet->id }}">{{ $fleet->name }} ({{ $fleet->branch_city }})</option>
                @endforeach
            </select>
            <p data-error-for="fleet_id" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="user-branch" class="block text-xs font-semibold text-slate-700 mb-1.5">Branch</label>
            <input id="user-branch" type="text" name="branch" placeholder="e.g. Madurai, Chennai, Head Office"
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none">
            <p data-error-for="branch" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="user-status" class="block text-xs font-semibold text-slate-700 mb-1.5">Status</label>
            <select id="user-status" name="status" required
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#5B5CE6] focus:outline-none">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
            <p data-error-for="status" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
            <label for="user-password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                Password <span id="user-password-hint" class="font-normal text-slate-400">(required)</span>
            </label>
            <input id="user-password" type="password" name="password" placeholder="Minimum 6 characters"
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#5B5CE6] focus:outline-none">
            <p data-error-for="password" class="hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div class="pt-4 border-t border-slate-100 grid grid-cols-2 gap-3">
            <button type="button" onclick="window.ATS.closeDrawer('user-drawer')"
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
    const baseUrl = @json(route('users.index'));
    const storeUrl = @json(route('users.store'));
    const searchInput = document.getElementById('users-search');
    const roleFilter = document.getElementById('users-role-filter');
    const statusFilter = document.getElementById('users-status-filter');
    const tableBody = document.getElementById('users-table-body');
    const paginationBox = document.getElementById('users-pagination');
    const activeCountEl = document.getElementById('users-active-count');
    const selectAll = document.getElementById('users-select-all');

    const drawerId = 'user-drawer';
    const form = document.getElementById('user-form');
    const methodInput = document.getElementById('user-form-method');
    const drawerTitle = document.querySelector('#user-drawer h2');
    const passwordInput = document.getElementById('user-password');
    const passwordHint = document.getElementById('user-password-hint');

    let debounceTimer = null;

    async function fetchUsers(url = null) {
        const params = new URLSearchParams();
        if (searchInput.value.trim()) params.set('search', searchInput.value.trim());
        if (roleFilter.value) params.set('role_id', roleFilter.value);
        if (statusFilter.value) params.set('status', statusFilter.value);

        const targetUrl = url || `${baseUrl}?${params.toString()}`;
        const res = await fetch(targetUrl, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!res.ok) return;
        const data = await res.json();
        tableBody.innerHTML = data.html;
        activeCountEl.textContent = String(data.activeCount).padStart(2, '0');
        if (data.pagination) {
            paginationBox.innerHTML = data.pagination;
            paginationBox.classList.remove('hidden');
        } else {
            paginationBox.innerHTML = '';
            paginationBox.classList.add('hidden');
        }
    }

    searchInput?.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => fetchUsers(), 260);
    });
    roleFilter?.addEventListener('change', () => fetchUsers());
    statusFilter?.addEventListener('change', () => fetchUsers());

    paginationBox?.addEventListener('click', (e) => {
        const link = e.target.closest('a');
        if (!link) return;
        e.preventDefault();
        fetchUsers(link.href);
    });

    selectAll?.addEventListener('change', () => {
        document.querySelectorAll('.user-row-checkbox').forEach((cb) => {
            cb.checked = selectAll.checked;
        });
    });

    document.getElementById('btn-add-user')?.addEventListener('click', () => {
        form.reset();
        form.action = storeUrl;
        methodInput.value = 'POST';
        drawerTitle.textContent = 'Add User';
        passwordInput.required = true;
        passwordHint.textContent = '(required)';
        window.ATS.openDrawer(drawerId);
    });

    tableBody.addEventListener('click', async (e) => {
        const editBtn = e.target.closest('[data-edit-user]');
        if (editBtn) {
            const u = JSON.parse(editBtn.getAttribute('data-edit-user'));
            form.reset();
            form.action = u.update_url;
            methodInput.value = 'PUT';
            drawerTitle.textContent = 'Edit User';
            document.getElementById('user-name').value = u.name;
            document.getElementById('user-email').value = u.email;
            document.getElementById('user-role').value = u.role_id || '';
            document.getElementById('user-phone').value = u.phone || '';
            document.getElementById('user-fleet').value = u.fleet_id || '';
            document.getElementById('user-branch').value = u.branch || '';
            document.getElementById('user-status').value = u.status || 'active';
            passwordInput.required = false;
            passwordHint.textContent = '(leave blank to keep current)';
            window.ATS.openDrawer(drawerId);
            return;
        }

        const delBtn = e.target.closest('[data-delete-user]');
        if (delBtn) {
            const name = delBtn.getAttribute('data-name');
            if (!confirm(`Delete user "${name}"?`)) return;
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
                window.dynaura?.success({ title: 'Deleted', description: payload.message || 'User deleted.' });
                fetchUsers();
            } else {
                window.dynaura?.error({ title: 'Error', description: payload.message || 'Could not delete user.' });
            }
        }
    });

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        window.ATS.submitAjaxForm(form, {
            drawerId,
            onSuccess: () => fetchUsers(),
        });
    });
});
</script>
@endsection
