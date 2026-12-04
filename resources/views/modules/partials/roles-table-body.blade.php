@php
    $canUpdate = auth()->user()->hasPermission('roles', 'update');
    $canDelete = auth()->user()->hasPermission('roles', 'delete');
@endphp

@forelse ($roles as $role)
    @php
        $rolePayload = [
            'id' => $role->id,
            'name' => $role->name,
            'slug' => $role->slug,
            'created_by' => $role->created_by ?? 'Admin',
            'status' => $role->status ?? 'active',
            'permissions' => $role->permissions ?? [],
            'update_url' => route('roles.update', $role),
        ];
    @endphp
    <tr class="hover:bg-slate-50/70 transition-colors">
        <td class="px-4 py-3.5">
            <input type="checkbox" class="role-row-checkbox h-4 w-4 rounded border-slate-300 text-[#5B5CE6] focus:ring-[#5B5CE6]/30 cursor-pointer" value="{{ $role->id }}">
        </td>
        <td class="px-4 py-3.5 font-semibold text-slate-900 whitespace-nowrap">
            {{ $role->name }}
            <span class="ml-1.5 text-[11px] font-normal text-slate-400">({{ $role->users_count }} users)</span>
        </td>
        <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap tabular-nums">{{ $role->created_at?->format('d M Y') ?? '—' }}</td>
        <td class="px-4 py-3.5 text-xs text-slate-700 whitespace-nowrap">{{ $role->created_by ?? 'Admin' }}</td>
        <td class="px-4 py-3.5 whitespace-nowrap">
            <x-status-badge :status="$role->status ?? 'active'" :label="($role->status ?? 'active') === 'active' ? 'Active' : 'Inactive'" />
        </td>
        <td class="px-4 py-3.5 text-right whitespace-nowrap">
            <div class="inline-flex items-center justify-end gap-2">
                @if ($canUpdate)
                    <button
                        type="button"
                        data-edit-role='@json($rolePayload)'
                        class="apple-press p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 cursor-pointer"
                        title="Edit role"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                    </button>
                @endif
                @if ($canDelete && $role->slug !== 'admin')
                    <button
                        type="button"
                        data-delete-role
                        data-url="{{ route('roles.destroy', $role) }}"
                        data-name="{{ $role->name }}"
                        class="apple-press p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer"
                        title="Delete role"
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
        <td colspan="6" class="px-5 py-8 text-center text-xs text-slate-400">No roles found.</td>
    </tr>
@endforelse
