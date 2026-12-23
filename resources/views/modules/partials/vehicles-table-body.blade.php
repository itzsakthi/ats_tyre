@php
    $canUpdate = auth()->user()->hasPermission('vehicles', 'update');
    $canDelete = auth()->user()->hasPermission('vehicles', 'delete');
    $minPsi = (int) ($thresholds['min_psi'] ?? 80);
    $maxPsi = (int) ($thresholds['max_psi'] ?? 100);
    $startSerial = $vehicles->firstItem() ?? 1;
@endphp

@forelse ($vehicles as $vehicle)
    @php
        $score = (int) ($vehicle->health_score ?? 100);
        $ringColor = $score >= 80 ? '#10B981' : ($score >= 50 ? '#F59E0B' : '#EF4444');
        $textColor = $score >= 80 ? 'text-emerald-600' : ($score >= 50 ? 'text-amber-600' : 'text-rose-600');
        $radius = 12;
        $circumference = 2 * M_PI * $radius;
        $dashOffset = $circumference * (1 - max(0, min(100, $score)) / 100);

        $rtdBelow3 = $vehicle->tyres->filter(fn ($t) => (float) $t->current_rtd_mm < 3.0)->count();
        $rtd3To5 = $vehicle->tyres->filter(fn ($t) => (float) $t->current_rtd_mm >= 3.0 && (float) $t->current_rtd_mm <= 5.0)->count();

        $ipCorrect = $vehicle->tyres->filter(fn ($t) => (int) $t->current_psi >= $minPsi && (int) $t->current_psi <= $maxPsi)->count();
        $ipLow = $vehicle->tyres->filter(fn ($t) => (int) $t->current_psi > 0 && (int) $t->current_psi < $minPsi)->count();
        $ipHigh = $vehicle->tyres->filter(fn ($t) => (int) $t->current_psi > $maxPsi)->count();

        $openProblems = (int) ($vehicle->open_problems_count ?? 0);

        $latestInspection = $vehicle->inspections->first();
        $lastInspOdometer = $latestInspection?->odometer_km ?? $vehicle->odometer_km;
        $lastInspDate = $latestInspection?->inspection_date ?? $vehicle->last_inspection_at;

        $alignmentSchedule = $vehicle->maintenanceSchedules->first(fn ($s) => strtolower((string) $s->task_type) === 'alignment');
        $rotationSchedule = $vehicle->maintenanceSchedules->first(fn ($s) => strtolower((string) $s->task_type) === 'rotation');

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
        {{-- 1. S.No --}}
        <td class="px-4 py-3.5 text-xs font-semibold text-slate-500 tabular-nums whitespace-nowrap">
            {{ $startSerial + $loop->index }}
        </td>

        {{-- 2. Registration --}}
        <td class="px-4 py-3.5 whitespace-nowrap">
            <div class="font-semibold text-slate-900">{{ $vehicle->registration_no }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1.5">
                <span>{{ $vehicle->resolved_type }} · {{ $vehicle->resolved_layout }}</span>
                <span class="text-slate-300">·</span>
                <button
                    type="button"
                    data-view-vehicle="{{ $vehicle->id }}"
                    class="text-[#074799] hover:underline font-medium cursor-pointer"
                >View</button>
                @if ($canUpdate)
                    <button
                        type="button"
                        data-edit-vehicle='@json($vehiclePayload)'
                        class="text-slate-500 hover:text-[#074799] font-medium cursor-pointer"
                    >Edit</button>
                @endif
                @if ($canDelete)
                    <button
                        type="button"
                        data-delete-vehicle="{{ $vehicle->id }}"
                        data-vehicle-reg="{{ $vehicle->registration_no }}"
                        class="text-rose-500 hover:text-rose-700 font-medium cursor-pointer"
                    >Delete</button>
                @endif
            </div>
        </td>

        {{-- 3. Remaining Tread (mm) : ONLY <3 (Red) & 3-5 (Orange) --}}
        <td class="px-4 py-3.5 whitespace-nowrap">
            <div class="inline-flex items-center gap-1.5">
                <span
                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200 tabular-nums"
                    title="Tyres with tread depth < 3 mm"
                >
                    &lt;3: {{ $rtdBelow3 }}
                </span>
                <span
                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200 tabular-nums"
                    title="Tyres with tread depth 3–5 mm"
                >
                    3–5: {{ $rtd3To5 }}
                </span>
            </div>
        </td>

        {{-- 4. Health Score --}}
        <td class="px-4 py-3.5 whitespace-nowrap">
            <div class="inline-flex items-center gap-2" title="Health Score: {{ $score }}/100">
                <svg class="w-8 h-8 -rotate-90 shrink-0" viewBox="0 0 32 32" aria-hidden="true">
                    <circle cx="16" cy="16" r="{{ $radius }}" fill="none" stroke="#E2E8F0" stroke-width="3.5" />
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

        {{-- 5. Inflation Pressure : Correct (Green), Low (Red), High (Orange) --}}
        <td class="px-4 py-3.5 whitespace-nowrap">
            <div class="inline-flex items-center gap-1.5">
                <span
                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200 tabular-nums"
                    title="Correct PSI ({{ $minPsi }}–{{ $maxPsi }})"
                >
                    OK: {{ $ipCorrect }}
                </span>
                <span
                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200 tabular-nums"
                    title="Low PSI (< {{ $minPsi }})"
                >
                    Low: {{ $ipLow }}
                </span>
                <span
                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200 tabular-nums"
                    title="High PSI (> {{ $maxPsi }})"
                >
                    High: {{ $ipHigh }}
                </span>
            </div>
        </td>

        {{-- 6. Problem Vs Rectification --}}
        <td class="px-4 py-3.5 whitespace-nowrap">
            @if ($openProblems > 0)
                <a
                    href="{{ route('alerts.index', ['tab' => 'problem_rectification']) }}"
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200 tabular-nums hover:bg-rose-100 transition-colors"
                >
                    {{ $openProblems }} Open
                </a>
            @else
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200 tabular-nums">
                    0 Open
                </span>
            @endif
        </td>

        {{-- 7. Last Inspection (Odometer KM + Date) --}}
        <td class="px-4 py-3.5 whitespace-nowrap text-xs">
            <div class="font-semibold text-slate-800 tabular-nums">
                {{ \App\Models\MaintenanceSchedule::formatKm((int) $lastInspOdometer) }} KM
            </div>
            <div class="text-[11px] text-slate-500 tabular-nums mt-0.5">
                {{ $lastInspDate ? $lastInspDate->format('d M Y') : '—' }}
            </div>
        </td>

        {{-- 8. Alignment (Last: KM / Due: KM) --}}
        <td class="px-4 py-3.5 whitespace-nowrap text-xs tabular-nums">
            @if ($alignmentSchedule)
                <div class="text-slate-600">Last: <span class="font-semibold text-slate-800">{{ \App\Models\MaintenanceSchedule::formatKm($alignmentSchedule->last_done_km) }} KM</span></div>
                <div class="text-[11px] {{ $alignmentSchedule->status === 'overdue' ? 'text-rose-600 font-semibold' : 'text-slate-500' }} mt-0.5">
                    Due: {{ \App\Models\MaintenanceSchedule::formatKm($alignmentSchedule->due_at_km) }} KM
                </div>
            @else
                <div class="text-slate-400">Last: —</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Due: —</div>
            @endif
        </td>

        {{-- 9. Rotation (Last: KM / Due: KM) --}}
        <td class="px-4 py-3.5 whitespace-nowrap text-xs tabular-nums">
            @if ($rotationSchedule)
                <div class="text-slate-600">Last: <span class="font-semibold text-slate-800">{{ \App\Models\MaintenanceSchedule::formatKm($rotationSchedule->last_done_km) }} KM</span></div>
                <div class="text-[11px] {{ $rotationSchedule->status === 'overdue' ? 'text-rose-600 font-semibold' : 'text-slate-500' }} mt-0.5">
                    Due: {{ \App\Models\MaintenanceSchedule::formatKm($rotationSchedule->due_at_km) }} KM
                </div>
            @else
                <div class="text-slate-400">Last: —</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Due: —</div>
            @endif
        </td>

        {{-- 10. Last Inspection Sheet --}}
        <td class="px-4 py-3.5 whitespace-nowrap text-right">
            @if ($latestInspection)
                <a
                    href="{{ route('inspections.report', $latestInspection) }}"
                    target="_blank"
                    rel="noopener"
                    class="apple-press inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-[#074799] border border-indigo-200/70 text-xs font-semibold transition-colors"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <span>View Sheet</span>
                </a>
            @else
                <span class="text-xs text-slate-400">No Sheet</span>
            @endif
        </td>
    </tr>
@empty
    <tr>
        <td colspan="10" class="px-5 py-10 text-center text-xs text-slate-400">
            No vehicles found matching the selected filters.
        </td>
    </tr>
@endforelse
