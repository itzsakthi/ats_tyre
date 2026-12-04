@php
    $canUpdate = auth()->user()->hasPermission('tyres', 'update');
    $canDelete = auth()->user()->hasPermission('tyres', 'delete');
@endphp

@forelse ($tyres as $tyre)
    @php
        $healthStatus = $tyre->computeHealthStatus($thresholds ?? null);
        $rtdColor = match ($healthStatus) {
            'critical' => 'text-rose-600',
            'watchlist' => 'text-amber-600',
            default => 'text-emerald-600',
        };
        $tyrePayload = [
            'id' => $tyre->id,
            'serial_no' => $tyre->serial_no,
            'brand' => $tyre->brand,
            'tyre_type' => $tyre->tyre_type ?? 'Original',
            'size' => $tyre->size,
            'vehicle_id' => $tyre->vehicle_id,
            'slot_position' => $tyre->slot_position,
            'current_rtd_mm' => (float) $tyre->current_rtd_mm,
            'current_psi' => (int) $tyre->current_psi,
            'lifecycle_stage' => $tyre->lifecycle_stage,
        ];
    @endphp
    <tr class="hover:bg-slate-50/70 transition-colors">
        <td class="px-4 py-3.5 w-10">
            <input
                type="checkbox"
                value="{{ $tyre->id }}"
                data-tyre-checkbox
                class="h-4 w-4 rounded border-slate-300 text-[#5B5CE6] focus:ring-[#5B5CE6]/30 cursor-pointer"
                aria-label="Select {{ $tyre->serial_no }}"
            >
        </td>
        <td class="px-4 py-3.5 font-mono text-xs font-semibold text-slate-900 whitespace-nowrap">
            {{ $tyre->serial_no }}
        </td>
        <td class="px-4 py-3.5 text-xs font-medium text-slate-800 whitespace-nowrap">
            {{ $tyre->brand }}
        </td>
        <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">
            {{ $tyre->tyre_type ?? 'Original' }}
        </td>
        <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap tabular-nums">
            {{ $tyre->size }}
        </td>
        <td class="px-4 py-3.5 text-xs whitespace-nowrap">
            @if ($tyre->vehicle)
                <span class="font-medium text-slate-800">{{ $tyre->vehicle->registration_no }}</span>
            @else
                <span class="text-slate-400">In Stock</span>
            @endif
        </td>
        <td class="px-4 py-3.5 text-xs font-semibold text-slate-700 whitespace-nowrap">
            {{ $tyre->slot_position ?? '—' }}
        </td>
        <td class="px-4 py-3.5 text-xs font-bold tabular-nums whitespace-nowrap {{ $rtdColor }}">
            {{ number_format((float) $tyre->current_rtd_mm, 1) }}mm
        </td>
        <td class="px-4 py-3.5 text-xs font-medium text-slate-700 tabular-nums whitespace-nowrap">
            {{ (int) $tyre->current_psi }}
        </td>
        <td class="px-4 py-3.5 whitespace-nowrap">
            <x-status-badge :status="$healthStatus" :label="ucfirst($healthStatus)" />
        </td>
        <td class="px-4 py-3.5 whitespace-nowrap text-right">
            <div class="inline-flex items-center justify-end gap-1.5">
                @if ($canUpdate)
                    <button
                        type="button"
                        data-edit-tyre='@json($tyrePayload)'
                        title="Edit Tyre"
                        class="apple-press p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 3.487a2.1 2.1 0 112.97 2.97L7.5 18.79l-4 1 1-4 12.362-12.303z"/>
                        </svg>
                    </button>
                @endif
                @if ($canDelete)
                    <button
                        type="button"
                        data-delete-tyre="{{ $tyre->id }}"
                        data-tyre-serial="{{ $tyre->serial_no }}"
                        title="Delete Tyre"
                        class="apple-press p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3M4 7h16"/>
                        </svg>
                    </button>
                @endif
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="11" class="px-5 py-10 text-center text-xs text-slate-400">
            No tyres matched your current search or filter.
        </td>
    </tr>
@endforelse
