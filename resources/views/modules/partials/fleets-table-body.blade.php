@php
    $canUpdate = auth()->user()->hasPermission('fleets', 'update');
    $canDelete = auth()->user()->hasPermission('fleets', 'delete');
@endphp

@forelse ($fleets as $fleet)
    @php
        $latestInspection = $fleet->inspections_max_inspection_date
            ? \Carbon\Carbon::parse($fleet->inspections_max_inspection_date)
            : ($fleet->vehicles_max_last_inspection_at ? \Carbon\Carbon::parse($fleet->vehicles_max_last_inspection_at) : null);

        $fleetPayload = [
            'id' => $fleet->id,
            'tmc_id' => $fleet->tmc_id,
            'name' => $fleet->name,
            'branch_city' => $fleet->branch_city,
            'contact_person' => $fleet->contact_person,
            'contact_phone' => $fleet->contact_phone,
            'vehicle_types' => $fleet->vehicle_types,
            'status' => $fleet->status,
        ];
    @endphp
    <tr class="hover:bg-slate-50/70 transition-colors" data-fleet-row="{{ $fleet->id }}">
        <td class="px-4 py-3.5 w-10">
            <input
                type="checkbox"
                value="{{ $fleet->id }}"
                class="fleet-row-checkbox h-4 w-4 rounded border-slate-300 text-[#5B5CE6] focus:ring-[#5B5CE6]/30 cursor-pointer"
                aria-label="Select {{ $fleet->name }}"
            >
        </td>
        <td class="px-4 py-3.5 font-semibold text-slate-900 whitespace-nowrap">{{ $fleet->name }}</td>
        <td class="px-4 py-3.5 text-xs font-medium text-[#074799] whitespace-nowrap">{{ $fleet->tmc?->name ?? '—' }}</td>
        <td class="px-4 py-3.5 text-slate-700 whitespace-nowrap">{{ $fleet->branch_city }}</td>
        <td class="px-4 py-3.5 tabular-nums font-semibold text-slate-800 whitespace-nowrap">{{ $fleet->vehicles_count }}</td>
        <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">{{ $fleet->vehicle_types }}</td>
        <td class="px-4 py-3.5 text-slate-700 whitespace-nowrap tabular-nums">{{ $fleet->contact_phone ?: '—' }}</td>
        <td class="px-4 py-3.5 text-slate-600 whitespace-nowrap tabular-nums">
            {{ $latestInspection ? $latestInspection->format('d M Y') : '—' }}
        </td>
        <td class="px-4 py-3.5 whitespace-nowrap">
            <x-status-badge :status="$fleet->status" />
        </td>
        <td class="px-4 py-3.5 whitespace-nowrap text-right">
            <div class="inline-flex items-center justify-end gap-1.5">
                @if ($canUpdate)
                    <button
                        type="button"
                        data-edit-fleet='@json($fleetPayload)'
                        class="apple-press p-1.5 rounded-lg text-[#074799] hover:bg-blue-50 transition-colors cursor-pointer"
                        title="Edit Fleet"
                        aria-label="Edit {{ $fleet->name }}"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                    </button>
                @endif
                @if ($canDelete)
                    <button
                        type="button"
                        data-delete-fleet="{{ $fleet->id }}"
                        data-fleet-name="{{ $fleet->name }}"
                        class="apple-press p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                        title="Delete Fleet"
                        aria-label="Delete {{ $fleet->name }}"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                @endif
                @if (! $canUpdate && ! $canDelete)
                    <span class="text-xs text-slate-400">—</span>
                @endif
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="10" class="px-5 py-10 text-center text-xs text-slate-400">
            No fleets found matching your search.
        </td>
    </tr>
@endforelse
