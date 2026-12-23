@php
    $typeLabels = [
        'rtd_critical' => 'Wears Issue (RTD)',
        'wear' => 'Wears Issue',
        'pressure' => 'Inflation Pressure',
        'sidewall' => 'Sidewall Damage',
        'damage' => 'Tyre Damage',
        'vehicle_parts' => 'Vehicle Parts Issue',
        'alignment' => 'Alignment',
        'rotation' => 'Rotation',
        'powdering' => 'Powdering',
        'retread' => 'Powdering',
        'tyre_replacement' => 'Tyre Replacement',
        'replacement' => 'Tyre Replacement',
    ];
@endphp

@forelse ($alerts as $alert)
    @php
        $priorityMap = match ($alert->severity) {
            'critical' => ['label' => 'High', 'classes' => 'bg-rose-50 text-rose-700 ring-rose-200'],
            'warning' => ['label' => 'Medium', 'classes' => 'bg-amber-50 text-amber-700 ring-amber-200'],
            'info' => ['label' => 'Low', 'classes' => 'bg-blue-50 text-[#074799] ring-blue-200'],
            default => ['label' => 'Rectified', 'classes' => 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        };
        $typeLabel = $typeLabels[$alert->category] ?? ucwords(str_replace('_', ' ', (string) $alert->category));
    @endphp
    <tr id="alert-row-{{ $alert->id }}" class="hover:bg-slate-50/70 transition-colors">
        <td class="px-4 py-3.5 w-10">
            <input
                type="checkbox"
                value="{{ $alert->id }}"
                class="alert-row-checkbox h-4 w-4 rounded border-slate-300 text-[#074799] focus:ring-[#074799]/30 cursor-pointer"
                aria-label="Select alert {{ $alert->id }}"
            >
        </td>
        <td class="px-4 py-3.5 text-xs font-medium text-slate-700 whitespace-nowrap">
            <div>{{ $alert->fleet?->name ?? '—' }}</div>
            @if ($alert->fleet?->tmc?->name)
                <div class="text-[11px] text-slate-400">{{ $alert->fleet->tmc->name }}</div>
            @endif
        </td>
        <td class="px-4 py-3.5 text-xs font-semibold text-slate-900 whitespace-nowrap">
            {{ $typeLabel }}
        </td>
        <td class="px-4 py-3.5 text-xs font-medium text-slate-800 whitespace-nowrap">
            <div>{{ $alert->vehicle?->registration_no ?? '—' }}</div>
            @if ($alert->vehicle)
                <div class="text-[11px] text-slate-400">
                    {{ $alert->vehicle->resolved_type }} · {{ $alert->vehicle->resolved_layout }}
                </div>
            @endif
        </td>
        <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap tabular-nums">
            {{ $alert->slot_position ?? 'All' }}
        </td>
        <td class="px-4 py-3.5 text-xs text-slate-600 max-w-xs truncate" title="{{ $alert->message }}">
            {{ $alert->message }}
        </td>
        <td class="px-4 py-3.5 text-xs text-slate-500 whitespace-nowrap">
            {{ $alert->created_at?->diffForHumans() }}
        </td>
        <td class="px-4 py-3.5 whitespace-nowrap">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $priorityMap['classes'] }}">
                {{ $priorityMap['label'] }}
            </span>
        </td>
        <td class="px-4 py-3.5 text-right whitespace-nowrap">
            @if (!$alert->is_resolved && auth()->user()->hasPermission('alerts', 'update'))
                <button
                    type="button"
                    data-resolve-alert
                    data-alert-id="{{ $alert->id }}"
                    data-resolve-url="{{ route('alerts.resolve', $alert) }}"
                    data-alert-title="{{ $alert->title }}"
                    data-alert-detail="{{ $alert->message }}"
                    class="apple-press px-3 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200/80 text-xs font-semibold cursor-pointer"
                >
                    Resolve
                </button>
            @else
                <span class="inline-flex items-center gap-1 text-xs font-medium text-emerald-600">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    {{ $alert->is_resolved ? 'Rectified' : 'View Only' }}
                </span>
            @endif
        </td>
    </tr>
@empty
    <tr>
        <td colspan="9" class="px-5 py-12 text-center">
            <div class="flex flex-col items-center justify-center">
                <div class="w-10 h-10 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mb-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </div>
                <p class="text-sm font-semibold text-slate-700">No open alerts in this category</p>
                <p class="text-xs text-slate-400 mt-0.5">Try adjusting your filters or switch tabs.</p>
            </div>
        </td>
    </tr>
@endforelse
