@php
    $canUpdate = auth()->user()->hasPermission('maintenance', 'update');
    $canDelete = auth()->user()->hasPermission('maintenance', 'delete');
@endphp

@forelse ($schedules as $schedule)
    @php
        $rowPayload = [
            'id' => $schedule->id,
            'vehicle_id' => $schedule->vehicle_id,
            'vehicle_reg' => $schedule->vehicle?->registration_no,
            'vehicle_odometer_km' => $schedule->vehicle?->odometer_km ?? 0,
            'task_type' => $schedule->task_type,
            'task_type_label' => $schedule->task_type_label,
            'last_done_km' => $schedule->last_done_km,
            'last_done_date' => $schedule->last_done_date?->format('Y-m-d'),
            'interval_km' => $schedule->interval_km,
            'due_at_km' => $schedule->due_at_km,
            'notes' => $schedule->notes,
            'scheduled_at' => $schedule->scheduled_at?->format('Y-m-d\TH:i'),
        ];
    @endphp
    <tr class="hover:bg-slate-50/70 transition-colors" data-schedule-row="{{ $schedule->id }}">
        <td class="px-4 py-3.5 w-10">
            <input
                type="checkbox"
                value="{{ $schedule->id }}"
                class="maintenance-row-checkbox h-4 w-4 rounded border-slate-300 text-[#5B5CE6] focus:ring-[#5B5CE6]/30 cursor-pointer"
                aria-label="Select task {{ $schedule->id }}"
            >
        </td>
        <td class="px-4 py-3.5 font-semibold text-slate-900 whitespace-nowrap">
            {{ $schedule->vehicle?->registration_no ?? '—' }}
        </td>
        <td class="px-4 py-3.5 text-slate-700 whitespace-nowrap">
            {{ $schedule->task_type_label }}
        </td>
        <td class="px-4 py-3.5 tabular-nums text-slate-700 whitespace-nowrap">
            {{ \App\Models\MaintenanceSchedule::formatKm($schedule->last_done_km) }}
        </td>
        <td class="px-4 py-3.5 tabular-nums text-slate-600 whitespace-nowrap">
            {{ $schedule->last_done_date?->format('d M Y') ?? '—' }}
        </td>
        <td class="px-4 py-3.5 tabular-nums text-slate-700 whitespace-nowrap">
            {{ number_format((int) $schedule->interval_km) }} KM
        </td>
        <td class="px-4 py-3.5 tabular-nums text-slate-600 whitespace-nowrap">
            @if ($schedule->scheduled_at)
                {{ $schedule->scheduled_at->format('d M Y, h:i A') }}
            @elseif ($schedule->due_date)
                {{ $schedule->due_date->format('d M Y') }}
            @else
                —
            @endif
        </td>
        <td class="px-4 py-3.5 tabular-nums font-semibold text-slate-900 whitespace-nowrap">
            {{ \App\Models\MaintenanceSchedule::formatKm($schedule->due_at_km) }}
        </td>
        <td class="px-4 py-3.5 whitespace-nowrap">
            <x-status-badge :status="$schedule->status" />
        </td>
        <td class="px-4 py-3.5 text-right whitespace-nowrap">
            <div class="inline-flex items-center justify-end gap-1.5">
                @if ($canUpdate)
                    <button
                        type="button"
                        data-complete-schedule='@json($rowPayload)'
                        title="Mark Completed"
                        aria-label="Mark Completed"
                        class="apple-press inline-flex items-center justify-center rounded-lg p-1.5 text-emerald-600 hover:bg-emerald-50 transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </button>
                    <button
                        type="button"
                        data-edit-schedule='@json($rowPayload)'
                        title="Edit Task"
                        aria-label="Edit Task"
                        class="apple-press inline-flex items-center justify-center rounded-lg p-1.5 text-[#5B5CE6] hover:bg-indigo-50 transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/>
                        </svg>
                    </button>
                @endif
                @if ($canDelete)
                    <button
                        type="button"
                        data-delete-schedule="{{ $schedule->id }}"
                        data-delete-label="{{ $schedule->vehicle?->registration_no }} ({{ $schedule->task_type_label }})"
                        title="Delete Task"
                        aria-label="Delete Task"
                        class="apple-press inline-flex items-center justify-center rounded-lg p-1.5 text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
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
        <td colspan="10" class="px-5 py-10 text-center text-xs text-slate-400">
            No maintenance tasks match the current filter.
        </td>
    </tr>
@endforelse
