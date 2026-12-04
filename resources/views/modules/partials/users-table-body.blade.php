@php
    $canUpdate = auth()->user()->hasPermission('users', 'update');
    $canDelete = auth()->user()->hasPermission('users', 'delete');
@endphp

@forelse ($users as $u)
    @php
        $roleSlug = strtolower((string) ($u->role?->slug ?? ''));
        $roleBadgeClass = match ($roleSlug) {
            'admin' => 'bg-sky-50 text-sky-700 ring-sky-200',
            'fleet-manager', 'fleet_manager' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'inspector' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
            'maintenance' => 'bg-fuchsia-50 text-fuchsia-700 ring-fuchsia-200',
            default => 'bg-slate-100 text-slate-700 ring-slate-200',
        };
        $userPayload = [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'phone' => $u->phone ?? '',
            'role_id' => $u->role_id,
            'fleet_id' => $u->fleet_id ?? '',
            'branch' => $u->branch ?? '',
            'status' => $u->status,
            'update_url' => route('users.update', $u),
        ];
    @endphp
    <tr class="hover:bg-slate-50/70 transition-colors">
        <td class="px-4 py-3.5">
            <input type="checkbox" class="user-row-checkbox h-4 w-4 rounded border-slate-300 text-[#5B5CE6] focus:ring-[#5B5CE6]/30 cursor-pointer" value="{{ $u->id }}">
        </td>
        <td class="px-4 py-3.5 font-semibold text-slate-900 whitespace-nowrap">{{ $u->name }}</td>
        <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">{{ $u->email }}</td>
        <td class="px-4 py-3.5 whitespace-nowrap">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium ring-1 ring-inset {{ $roleBadgeClass }}">
                {{ $u->role?->name ?? 'N/A' }}
            </span>
        </td>
        <td class="px-4 py-3.5 text-xs text-slate-700 whitespace-nowrap">{{ $u->fleet?->name ?? 'All' }}</td>
        <td class="px-4 py-3.5 text-xs text-slate-700 whitespace-nowrap">{{ $u->branch ?: ($u->fleet?->branch_city ?? 'All') }}</td>
        <td class="px-4 py-3.5 whitespace-nowrap">
            <x-status-badge :status="$u->status" :label="$u->status === 'active' ? 'Active' : 'Inactive'" />
        </td>
        <td class="px-4 py-3.5 text-right whitespace-nowrap">
            <div class="inline-flex items-center justify-end gap-2">
                @if ($canUpdate)
                    <button
                        type="button"
                        data-edit-user='@json($userPayload)'
                        class="apple-press p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 cursor-pointer"
                        title="Edit user"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                    </button>
                @endif
                @if ($canDelete && (int) auth()->id() !== (int) $u->id)
                    <button
                        type="button"
                        data-delete-user
                        data-url="{{ route('users.destroy', $u) }}"
                        data-name="{{ $u->name }}"
                        class="apple-press p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer"
                        title="Delete user"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                @endif
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="8" class="px-5 py-8 text-center text-xs text-slate-400">No users found matching your filters.</td>
    </tr>
@endforelse
