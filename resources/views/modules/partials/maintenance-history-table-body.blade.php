@forelse ($histories as $history)
    @php
        $notesText = $history->notes ?: $history->summary ?: '—';
    @endphp
    <tr class="hover:bg-slate-50/70 transition-colors">
        <td class="px-4 py-3.5 w-10">
            <input
                type="checkbox"
                value="{{ $history->id }}"
                class="history-row-checkbox h-4 w-4 rounded border-slate-300 text-[#5B5CE6] focus:ring-[#5B5CE6]/30 cursor-pointer"
                aria-label="Select history {{ $history->id }}"
            >
        </td>
        <td class="px-4 py-3.5 font-semibold text-slate-900 whitespace-nowrap">
            {{ $history->vehicle?->registration_no ?? '—' }}
        </td>
        <td class="px-4 py-3.5 text-slate-700 whitespace-nowrap">
            {{ $history->fleet?->name ?? '—' }}
        </td>
        <td class="px-4 py-3.5 text-slate-700 whitespace-nowrap">
            {{ $history->task_type_label }}
        </td>
        <td class="px-4 py-3.5 tabular-nums text-slate-600 whitespace-nowrap">
            {{ $history->performed_at?->format('d M Y') ?? '—' }}
        </td>
        <td class="px-4 py-3.5 tabular-nums text-slate-700 whitespace-nowrap">
            {{ \App\Models\MaintenanceSchedule::formatKm((int) $history->odometer_km) }} KM
        </td>
        <td class="px-4 py-3.5 text-slate-700 whitespace-nowrap">
            {{ $history->resolved_technician }}
        </td>
        <td class="px-4 py-3.5 text-slate-600 max-w-xs truncate" title="{{ $notesText }}">
            {{ $notesText }}
        </td>
        <td class="px-4 py-3.5 tabular-nums font-semibold text-slate-900 whitespace-nowrap">
            @if ($history->next_due_km)
                {{ \App\Models\MaintenanceSchedule::formatKm((int) $history->next_due_km) }}
            @elseif ($history->schedule?->interval_km)
                {{ \App\Models\MaintenanceSchedule::formatKm((int) $history->odometer_km + (int) $history->schedule->interval_km) }}
            @else
                —
            @endif
        </td>
    </tr>
@empty
    <tr>
        <td colspan="9" class="px-5 py-10 text-center text-xs text-slate-400">
            No maintenance history records found.
        </td>
    </tr>
@endforelse
