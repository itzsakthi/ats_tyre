@php
    $user = auth()->user();
    $canUpdate = $user->hasPermission('inspections', 'update');
    $canDelete = $user->hasPermission('inspections', 'delete');
    $canApprove = in_array($user->role?->slug, ['admin', 'fleet-manager'], true);
@endphp

@forelse ($inspections as $inspection)
    <tr class="hover:bg-slate-50/70 transition-colors">
        <td class="px-4 py-3.5 w-10">
            <input
                type="checkbox"
                value="{{ $inspection->id }}"
                data-inspection-checkbox
                class="h-4 w-4 rounded border-slate-300 text-[#5B5CE6] focus:ring-[#5B5CE6]/30 cursor-pointer"
                aria-label="Select inspection {{ $inspection->id }}"
            >
        </td>
        <td class="px-4 py-3.5 text-xs text-slate-700 tabular-nums whitespace-nowrap">
            {{ $inspection->inspection_date?->format('d M Y') }}
        </td>
        <td class="px-4 py-3.5 text-xs font-semibold text-slate-900 whitespace-nowrap">
            {{ $inspection->vehicle?->registration_no ?? '—' }}
        </td>
        <td class="px-4 py-3.5 text-xs text-slate-700 whitespace-nowrap">
            {{ $inspection->driver_name ?: '—' }}
        </td>
        <td class="px-4 py-3.5 text-xs text-slate-700 tabular-nums whitespace-nowrap">
            {{ number_format((int) $inspection->odometer_km) }}
        </td>
        <td class="px-4 py-3.5 text-xs font-medium text-slate-700 tabular-nums whitespace-nowrap">
            {{ (int) $inspection->total_tyres }}
        </td>
        <td class="px-4 py-3.5 text-xs font-semibold text-slate-800 tabular-nums whitespace-nowrap">
            {{ number_format((float) $inspection->avg_rtd_mm, 1) }}mm
        </td>
        <td class="px-4 py-3.5 text-xs font-semibold tabular-nums whitespace-nowrap {{ $inspection->critical_count > 0 ? 'text-rose-600' : 'text-slate-600' }}">
            {{ $inspection->critical_count > 0 ? str_pad((string) $inspection->critical_count, 2, '0', STR_PAD_LEFT) : '0' }}
        </td>
        <td class="px-4 py-3.5 text-xs text-slate-700 whitespace-nowrap">
            {{ $inspection->inspector_name ?: ($inspection->inspector?->name ?? '—') }}
        </td>
        <td class="px-4 py-3.5 whitespace-nowrap">
            <x-status-badge :status="$inspection->status" />
        </td>
        <td class="px-4 py-3.5 whitespace-nowrap text-right">
            <div class="inline-flex items-center justify-end gap-1">
                <a
                    href="{{ route('inspections.report', $inspection) }}"
                    title="View Printable Report"
                    class="apple-press p-1.5 rounded-lg text-[#5B5CE6] hover:bg-indigo-50"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </a>

                @if ($canApprove && $inspection->status !== 'approved')
                    <button
                        type="button"
                        data-approve-inspection="{{ $inspection->id }}"
                        title="Approve Inspection"
                        class="apple-press p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-50 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </button>
                @endif

                @if ($canUpdate)
                    <button
                        type="button"
                        data-edit-inspection="{{ $inspection->id }}"
                        title="Edit Inspection"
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
                        data-delete-inspection="{{ $inspection->id }}"
                        title="Delete Inspection"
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
            No inspections found.
        </td>
    </tr>
@endforelse
