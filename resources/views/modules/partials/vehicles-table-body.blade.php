@php
    $canUpdate = auth()->user()->hasPermission('vehicles', 'update');
    $canDelete = auth()->user()->hasPermission('vehicles', 'delete');
@endphp

@forelse ($vehicles as $vehicle)
    @php
        $score = (int) ($vehicle->health_score ?? 100);
        $ringColor = $score >= 80 ? '#10B981' : ($score >= 50 ? '#F59E0B' : '#EF4444');
        $textColor = $score >= 80 ? 'text-emerald-600' : ($score >= 50 ? 'text-amber-600' : 'text-rose-600');
        $radius = 12;
        $circumference = 2 * M_PI * $radius;
        $dashOffset = $circumference * (1 - max(0, min(100, $score)) / 100);

        $vehiclePayload = [
            'id' => $vehicle->id,
            'registration_no' => $vehicle->registration_no,
            'fleet_id' => $vehicle->fleet_id,
            'vehicle_type' => $vehicle->resolved_type,
            'axle_layout' => $vehicle->resolved_layout,
            'driver_name' => $vehicle->driver_name,
            'driver_phone' => $vehicle->driver_phone,
            'branch' => $vehicle->branch ?: $vehicle->fleet?->branch_city,
            'odometer_km' => $vehicle->odometer_km,
            'status' => $vehicle->status ?? 'running',
        ];
    @endphp
    <tr class="hover:bg-slate-50/70 transition-colors" data-vehicle-row="{{ $vehicle->id }}">
        <td class="px-4 py-3.5 w-10">
            <input
                type="checkbox"
                value="{{ $vehicle->id }}"
                class="vehicle-row-checkbox h-4 w-4 rounded border-slate-300 text-[#5B5CE6] focus:ring-[#5B5CE6]/30 cursor-pointer"
                aria-label="Select {{ $vehicle->registration_no }}"
            >
        </td>
        <td class="px-4 py-3.5 font-semibold text-slate-900 whitespace-nowrap">{{ $vehicle->registration_no }}</td>
        <td class="px-4 py-3.5 text-xs text-slate-700 whitespace-nowrap">{{ $vehicle->fleet?->name ?? '—' }}</td>
        <td class="px-4 py-3.5 text-xs text-slate-700 whitespace-nowrap">{{ $vehicle->resolved_type }}</td>
        <td class="px-4 py-3.5 text-xs text-slate-700 whitespace-nowrap">{{ $vehicle->resolved_layout }}</td>
        <td class="px-4 py-3.5 text-slate-700 whitespace-nowrap">{{ $vehicle->driver_name ?: '—' }}</td>
        <td class="px-4 py-3.5 text-slate-700 whitespace-nowrap">{{ $vehicle->branch ?: ($vehicle->fleet?->branch_city ?? '—') }}</td>
        <td class="px-4 py-3.5 tabular-nums text-slate-800 whitespace-nowrap">{{ $vehicle->formatted_odometer }}</td>
        <td class="px-4 py-3.5 text-slate-600 whitespace-nowrap tabular-nums">
            {{ $vehicle->last_inspection_at ? $vehicle->last_inspection_at->format('d M Y') : '—' }}
        </td>
        <td class="px-4 py-3.5 whitespace-nowrap">
            <div class="inline-flex items-center gap-2" title="Health Score: {{ $score }}/100">
                <svg class="w-8 h-8 -rotate-90 shrink-0" viewBox="0 0 32 32" aria-hidden="true">
                    <circle
                        cx="16"
                        cy="16"
                        r="{{ $radius }}"
                        fill="none"
                        stroke="#E2E8F0"
                        stroke-width="3.5"
                    />
                    <circle
                        cx="16"
                        cy="16"
                        r="{{ $radius }}"
                        fill="none"
                        stroke="{{ $ringColor }}"
                        stroke-width="3.5"
                        stroke-linecap="round"
                        stroke-dasharray="{{ number_format($circumference, 2, '.', '') }}"
                        stroke-dashoffset="{{ number_format($dashOffset, 2, '.', '') }}"
                    />
                </svg>
                <span class="text-xs font-bold tabular-nums {{ $textColor }}">{{ $score }}</span>
            </div>
        </td>
        <td class="px-4 py-3.5 whitespace-nowrap">
            <x-status-badge :status="$vehicle->status ?? 'running'" />
        </td>
        <td class="px-4 py-3.5 whitespace-nowrap">
            <x-status-badge :status="$vehicle->inspection_status ?? 'due'" />
        </td>
        <td class="px-4 py-3.5 whitespace-nowrap text-right">
            <div class="inline-flex items-center justify-end gap-1">
                <button
                    type="button"
                    data-view-vehicle="{{ $vehicle->id }}"
                    class="apple-press p-1.5 rounded-lg text-slate-500 hover:text-[#074799] hover:bg-slate-100 transition-colors cursor-pointer"
                    title="View Vehicle Details"
                    aria-label="View {{ $vehicle->registration_no }}"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                </button>
                @if ($canUpdate)
                    <button
                        type="button"
                        data-edit-vehicle='@json($vehiclePayload)'
                        class="apple-press p-1.5 rounded-lg text-[#074799] hover:bg-blue-50 transition-colors cursor-pointer"
                        title="Edit Vehicle"
                        aria-label="Edit {{ $vehicle->registration_no }}"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                    </button>
                @endif
                @if ($canDelete)
                    <button
                        type="button"
                        data-delete-vehicle="{{ $vehicle->id }}"
                        data-vehicle-reg="{{ $vehicle->registration_no }}"
                        class="apple-press p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                        title="Delete Vehicle"
                        aria-label="Delete {{ $vehicle->registration_no }}"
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
        <td colspan="13" class="px-5 py-10 text-center text-xs text-slate-400">
            No vehicles found matching the selected filters.
        </td>
    </tr>
@endforelse
