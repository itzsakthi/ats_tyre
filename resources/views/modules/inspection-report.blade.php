@extends('layouts.admin')

@section('page-title', 'Vehicle Inspection Report')

@section('content')
@php
    $fleetName = $inspection->fleet_name ?: ($inspection->fleet?->name ?? '—');
    $vehicleNo = $vehicle?->registration_no ?? '—';
    $vehicleType = $vehicle ? ($vehicle->resolved_type . ' (' . $vehicle->resolved_layout . ')') : '—';
    $makeModel = $vehicle?->make_model ?: '—';
    $driverName = $inspection->driver_name ?: ($vehicle?->driver_name ?? '—');
    $inspDate = $inspection->inspection_date?->format('d/m/Y') ?? '—';
    $inspTime = $inspection->inspection_time ?: $inspection->created_at?->format('h:i A');
    $kmReading = number_format((int) $inspection->odometer_km) . ' KM';
    $speedVal = $inspection->speed_kmh ?: '—';
    $locationVal = $inspection->location ?: ($vehicle?->branch ?: ($inspection->fleet?->branch_city ?? '—'));
    $inspectorName = $inspection->inspector_name ?: ($inspection->inspector?->name ?? '—');
    $recPsi = (int) ($inspection->recommended_psi ?? 100);

    $workDoneList = collect($inspection->work_done ?? [])->map(fn ($v) => strtolower((string) $v))->all();
    $hasWork = function (array $needles) use ($workDoneList) {
        foreach ($needles as $n) {
            foreach ($workDoneList as $w) {
                if (str_contains($w, strtolower($n))) {
                    return true;
                }
            }
        }
        return false;
    };

    $scoreColor = $overallScore >= 80 ? '#16A34A' : ($overallScore >= 50 ? '#D97706' : '#DC2626');
    $circumference = 2 * pi() * 28;
    $dashOffset = $circumference * (1 - max(0, min(100, $overallScore)) / 100);

    $findItemForSlot = function (array $slot) use ($itemsBySlot) {
        $code = strtoupper($slot['code']);
        if (isset($itemsBySlot[$code])) {
            return $itemsBySlot[$code];
        }
        $pNum = 'P' . $slot['num'];
        if (isset($itemsBySlot[$pNum])) {
            return $itemsBySlot[$pNum];
        }
        foreach ($itemsBySlot as $k => $item) {
            if (str_starts_with($k, $pNum . ' ') || $k === (string) $slot['num']) {
                return $item;
            }
        }
        return null;
    };

    $companyProfile = \App\Models\SystemSetting::companyProfile();
    $evidenceItem = collect($criticalItems)->first(fn ($i) => !empty($i->image_path)) ?? collect($criticalItems)->first();
@endphp

<style>
@media print {
    @page {
        size: A4 landscape;
        margin: 6mm;
    }
    body {
        background: #ffffff !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    #ats-sidebar,
    #ats-sidebar-backdrop,
    header,
    .no-print {
        display: none !important;
    }
    .lg\:pl-60 {
        padding-left: 0 !important;
    }
    main {
        padding: 0 !important;
        background: #ffffff !important;
        border-radius: 0 !important;
    }
    #report-sheet {
        box-shadow: none !important;
        border-width: 1.5px !important;
        max-width: 100% !important;
    }
}
</style>

<div class="space-y-4">
    <!-- Top Action Toolbar (Hidden on Print) -->
    <div class="no-print flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <a
                href="{{ route('inspections.index') }}"
                class="apple-press inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
                <span>Back to Inspections</span>
            </a>
        </div>

        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick="window.print()"
                class="apple-press inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
            >
                <svg class="w-4 h-4 text-[#074799]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Print Report</span>
            </button>

            <button
                type="button"
                onclick="window.print()"
                class="apple-press inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#5B5CE6] hover:bg-[#4B4CD6] text-white text-xs font-semibold shadow-sm cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Download PDF</span>
            </button>
        </div>
    </div>

    <!-- Printable Vehicle Inspection Report Sheet -->
    <div id="report-sheet" class="bg-white border-2 border-[#074799] rounded-xl overflow-hidden shadow-sm max-w-[1180px] mx-auto text-slate-800">
        <!-- Navy Header Banner -->
        <div class="bg-[#074799] text-white text-center py-2 px-4 font-extrabold tracking-widest text-sm uppercase">
            VEHICLE INSPECTION REPORT — {{ $companyProfile['company_name'] }}
        </div>

        <!-- Logo + 3-Column Metadata Table -->
        <div class="p-3 border-b border-slate-300 grid grid-cols-1 md:grid-cols-12 gap-3 items-center bg-white">
            <div class="md:col-span-2 flex flex-col items-center justify-center text-center">
                <x-eats-logo class="h-12 w-auto" />
                <span class="text-[9px] font-bold italic text-[#074799] mt-0.5">{{ $companyProfile['company_tagline'] }}</span>
                <span class="text-[8px] text-slate-500 leading-tight mt-0.5">{{ $companyProfile['company_phone'] }}</span>
            </div>

            <div class="md:col-span-10 grid grid-cols-1 sm:grid-cols-3 gap-x-4 gap-y-1 text-[11px]">
                <div class="space-y-0.5">
                    <div class="flex"><span class="w-28 font-bold text-slate-700">FLEET NAME</span><span>: {{ $fleetName }}</span></div>
                    <div class="flex"><span class="w-28 font-bold text-slate-700">VEHICLE NO</span><span class="font-semibold">: {{ $vehicleNo }}</span></div>
                    <div class="flex"><span class="w-28 font-bold text-slate-700">VEHICLE TYPE</span><span>: {{ $vehicleType }}</span></div>
                    <div class="flex"><span class="w-28 font-bold text-slate-700">MAKE / MODEL</span><span>: {{ $makeModel }}</span></div>
                </div>
                <div class="space-y-0.5">
                    <div class="flex"><span class="w-28 font-bold text-slate-700">DRIVER NAME</span><span>: {{ $driverName }}</span></div>
                    <div class="flex"><span class="w-28 font-bold text-slate-700">INSPECTION DATE</span><span>: {{ $inspDate }}</span></div>
                    <div class="flex"><span class="w-28 font-bold text-slate-700">INSPECTION TIME</span><span>: {{ $inspTime }}</span></div>
                    <div class="flex"><span class="w-28 font-bold text-slate-700">KM READING</span><span class="font-semibold">: {{ $kmReading }}</span></div>
                </div>
                <div class="space-y-0.5">
                    <div class="flex"><span class="w-28 font-bold text-slate-700">SPEED</span><span>: {{ $speedVal }}</span></div>
                    <div class="flex"><span class="w-28 font-bold text-slate-700">LOCATION</span><span>: {{ $locationVal }}</span></div>
                    <div class="flex"><span class="w-28 font-bold text-slate-700">TYRE CONSULTANT</span><span class="font-semibold">: {{ $inspectorName }}</span></div>
                </div>
            </div>
        </div>

        <!-- 3-Column Body -->
        <div class="p-3 grid grid-cols-1 lg:grid-cols-12 gap-3">
            <!-- Left Column: Legend, Unit, Summary, Overall Score, Recommended Pressure -->
            <div class="lg:col-span-2 space-y-2.5 text-[10px]">
                <!-- LEGEND -->
                <div class="border border-slate-300 rounded-md overflow-hidden">
                    <div class="bg-slate-100 text-center font-bold py-1 border-b border-slate-300 text-slate-800">LEGEND</div>
                    <div class="p-2 space-y-1.5 font-bold">
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-3 rounded-xs bg-emerald-600 inline-block shrink-0"></span>
                            <span>GOOD (OK)</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-3 rounded-xs bg-amber-400 inline-block shrink-0"></span>
                            <span>WATCHLIST</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-3 rounded-xs bg-rose-600 inline-block shrink-0"></span>
                            <span>CRITICAL</span>
                        </div>
                    </div>
                </div>

                <!-- UNIT -->
                <div class="border border-slate-300 rounded-md overflow-hidden">
                    <div class="bg-slate-100 text-center font-bold py-1 border-b border-slate-300 text-slate-800">UNIT</div>
                    <div class="p-2 space-y-1 font-semibold">
                        <div class="flex justify-between"><span>PRESSURE</span><span>: PSI</span></div>
                        <div class="flex justify-between"><span>RTD</span><span>: mm</span></div>
                    </div>
                </div>

                <!-- SUMMARY -->
                <div class="border border-slate-300 rounded-md overflow-hidden">
                    <div class="bg-slate-100 text-center font-bold py-1 border-b border-slate-300 text-slate-800">SUMMARY</div>
                    <div class="p-2 space-y-1 font-bold">
                        <div class="flex justify-between"><span>TOTAL TYRES</span><span>{{ $totalSlots }}</span></div>
                        <div class="flex justify-between text-emerald-700"><span>GOOD (OK)</span><span>{{ count($goodSlots) }}</span></div>
                        <div class="flex justify-between text-amber-600"><span>WATCHLIST</span><span>{{ count($watchSlots) }}</span></div>
                        <div class="flex justify-between text-rose-600"><span>CRITICAL</span><span>{{ count($criticalSlots) }}</span></div>
                        <div class="flex justify-between text-slate-500"><span>NOT FITTED</span><span>{{ $notFittedCount }}</span></div>
                    </div>
                </div>

                <!-- OVERALL SCORE -->
                <div class="border border-slate-300 rounded-md overflow-hidden text-center">
                    <div class="bg-slate-100 font-bold py-1 border-b border-slate-300 text-slate-800">OVERALL SCORE</div>
                    <div class="p-2 flex flex-col items-center">
                        <div class="relative w-16 h-16">
                            <svg class="w-16 h-16 -rotate-90" viewBox="0 0 68 68">
                                <circle cx="34" cy="34" r="28" fill="none" stroke="#E2E8F0" stroke-width="6"/>
                                <circle
                                    cx="34" cy="34" r="28" fill="none"
                                    stroke="{{ $scoreColor }}" stroke-width="6" stroke-linecap="round"
                                    stroke-dasharray="{{ $circumference }}"
                                    stroke-dashoffset="{{ $dashOffset }}"
                                />
                            </svg>
                            <div class="absolute inset-0 flex items-center justify-center text-sm font-extrabold text-slate-900">
                                {{ $overallScore }}%
                            </div>
                        </div>
                        <span class="text-[10px] font-extrabold mt-1" style="color: {{ $scoreColor }}">{{ $scoreLabel }}</span>
                    </div>
                </div>

                <!-- RECOMMENDED INFLATION PRESSURE -->
                <div class="border border-slate-300 rounded-md overflow-hidden text-center">
                    <div class="bg-slate-100 font-bold py-1 border-b border-slate-300 text-slate-800">RECOMMENDED</div>
                    <div class="p-2">
                        <div class="text-[9px] font-semibold text-slate-500">INFLATION PRESSURE</div>
                        <div class="text-sm font-extrabold text-slate-900 mt-0.5">{{ $recPsi }} PSI</div>
                    </div>
                </div>
            </div>

            <!-- Center Column: Top-Down Truck Chassis Diagram -->
            <div class="lg:col-span-6 border border-slate-300 rounded-md p-2.5 relative flex flex-col justify-between bg-slate-50/40">
                <div class="flex flex-col items-center">
                    <span class="px-6 py-0.5 rounded-full bg-emerald-700 text-white text-[10px] font-bold tracking-wider uppercase">FRONT SIDE</span>
                    <svg class="w-4 h-4 text-[#074799] my-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 3l6 6h-4v8H8V9H4l6-6z" clip-rule="evenodd"/>
                    </svg>
                </div>

                <div class="relative flex items-center justify-between my-1">
                    <!-- Left Vertical Side Label -->
                    <div class="hidden sm:flex items-center justify-center w-5 shrink-0">
                        <span class="bg-emerald-700 text-white text-[9px] font-bold tracking-wider px-2 py-0.5 rounded-full -rotate-90 whitespace-nowrap uppercase">
                            CLEANER / LEFT SIDE
                        </span>
                    </div>

                    <!-- Axles & Chassis -->
                    <div class="flex-1 relative py-2 px-1 space-y-4">
                        <!-- Vertical Chassis Spine -->
                        <div class="pointer-events-none absolute inset-y-4 left-1/2 -translate-x-1/2 w-10 border-x-4 border-slate-700/70 bg-slate-200/40 rounded-md"></div>

                        @foreach ($axles as $axle)
                            <div class="relative z-10 flex items-center justify-between gap-1.5">
                                <!-- Left Tyres -->
                                <div class="flex items-center justify-end gap-1.5 flex-1">
                                    @foreach ($axle['left'] as $slot)
                                        @php
                                            $item = $findItemForSlot($slot);
                                            $cond = $item?->condition ?? 'unfilled';
                                            $bandBg = match ($cond) {
                                                'healthy' => 'bg-emerald-600 text-white',
                                                'watch' => 'bg-amber-400 text-slate-900',
                                                'critical' => 'bg-rose-600 text-white',
                                                default => 'bg-slate-200 text-slate-600',
                                            };
                                            $brandLabel = strtoupper($item?->brand ?: ($item?->tyre?->brand ?: '—'));
                                        @endphp
                                        <div class="flex flex-col items-center">
                                            <span class="text-[11px] font-extrabold text-slate-800 leading-none mb-0.5">{{ $slot['num'] }}</span>
                                            <div class="w-[62px] sm:w-[68px] border border-slate-500 rounded-xs overflow-hidden bg-white text-center shadow-2xs">
                                                <div class="text-[9px] font-bold py-0.5 border-b border-slate-400 truncate px-0.5 text-slate-900">{{ $brandLabel }}</div>
                                                <div class="text-[9px] font-bold py-0.5 border-b border-white/40 {{ $bandBg }}">
                                                    {{ $item ? ($item->psi . ' PSI') : '—' }}
                                                </div>
                                                <div class="text-[9px] font-bold py-0.5 {{ $bandBg }}">
                                                    {{ $item ? (number_format((float) $item->rtd_mm, 1) . ' mm') : '—' }}
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <!-- Center Axle & Track Width -->
                                <div class="w-16 sm:w-20 flex items-center justify-center relative shrink-0">
                                    <div class="w-full h-1.5 bg-slate-700 rounded-full"></div>
                                    <span class="absolute bg-white border border-slate-400 text-[#074799] text-[10px] font-extrabold w-7 h-7 rounded-full flex items-center justify-center shadow-2xs">
                                        {{ $axle['track'] }}
                                    </span>
                                </div>

                                <!-- Right Tyres -->
                                <div class="flex items-center justify-start gap-1.5 flex-1">
                                    @foreach ($axle['right'] as $slot)
                                        @php
                                            $item = $findItemForSlot($slot);
                                            $cond = $item?->condition ?? 'unfilled';
                                            $bandBg = match ($cond) {
                                                'healthy' => 'bg-emerald-600 text-white',
                                                'watch' => 'bg-amber-400 text-slate-900',
                                                'critical' => 'bg-rose-600 text-white',
                                                default => 'bg-slate-200 text-slate-600',
                                            };
                                            $brandLabel = strtoupper($item?->brand ?: ($item?->tyre?->brand ?: '—'));
                                        @endphp
                                        <div class="flex flex-col items-center">
                                            <span class="text-[11px] font-extrabold text-slate-800 leading-none mb-0.5">{{ $slot['num'] }}</span>
                                            <div class="w-[62px] sm:w-[68px] border border-slate-500 rounded-xs overflow-hidden bg-white text-center shadow-2xs">
                                                <div class="text-[9px] font-bold py-0.5 border-b border-slate-400 truncate px-0.5 text-slate-900">{{ $brandLabel }}</div>
                                                <div class="text-[9px] font-bold py-0.5 border-b border-white/40 {{ $bandBg }}">
                                                    {{ $item ? ($item->psi . ' PSI') : '—' }}
                                                </div>
                                                <div class="text-[9px] font-bold py-0.5 {{ $bandBg }}">
                                                    {{ $item ? (number_format((float) $item->rtd_mm, 1) . ' mm') : '—' }}
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Right Vertical Side Label -->
                    <div class="hidden sm:flex items-center justify-center w-5 shrink-0">
                        <span class="bg-emerald-700 text-white text-[9px] font-bold tracking-wider px-2 py-0.5 rounded-full rotate-90 whitespace-nowrap uppercase">
                            DRIVER / RIGHT SIDE
                        </span>
                    </div>
                </div>

                <div class="flex justify-center mt-1">
                    <span class="px-6 py-0.5 rounded-full bg-emerald-700 text-white text-[10px] font-bold tracking-wider uppercase">REAR SIDE</span>
                </div>
            </div>

            <!-- Right Column: Observations, Recommendations, Tyre Image Evidence -->
            <div class="lg:col-span-4 space-y-2.5 text-[10px]">
                <!-- OBSERVATION (All Tyres) -->
                <div class="border border-slate-300 rounded-md overflow-hidden">
                    <div class="bg-slate-100 font-bold py-1 px-2.5 border-b border-slate-300 text-slate-800">OBSERVATION (All Tyres)</div>
                    <div class="p-2.5 space-y-1.5 text-slate-700 font-medium">
                        <div class="flex items-start gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-600 mt-1 shrink-0"></span>
                            <span>{{ count($goodSlots) ? implode(', ', $goodSlots) : 'None' }} – Good Condition</span>
                        </div>
                        <div class="flex items-start gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-amber-400 mt-1 shrink-0"></span>
                            <span>{{ count($watchSlots) ? implode(', ', $watchSlots) : 'None' }} – Watchlist (RTD Between {{ $thresholds['critical_rtd_mm'] }} – {{ $thresholds['watchlist_rtd_max_mm'] }} mm)</span>
                        </div>
                        <div class="flex items-start gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-rose-600 mt-1 shrink-0"></span>
                            <span>{{ count($criticalSlots) ? implode(', ', $criticalSlots) : 'None' }} – Critical (RTD &lt; {{ $thresholds['critical_rtd_mm'] }} mm)</span>
                        </div>
                    </div>
                </div>

                <!-- RECOMMENDATION -->
                <div class="border border-slate-300 rounded-md overflow-hidden">
                    <div class="bg-slate-100 font-bold py-1 px-2.5 border-b border-slate-300 text-slate-800">RECOMMENDATION</div>
                    <div class="p-2.5 space-y-1 text-slate-700">
                        @foreach ($recommendations as $idx => $rec)
                            <div>{{ $idx + 1 }}) {{ $rec }}</div>
                        @endforeach
                    </div>
                </div>

                <!-- TYRE IMAGE EVIDENCE -->
                <div class="border border-slate-300 rounded-md overflow-hidden">
                    <div class="bg-slate-100 font-bold py-1 px-2.5 border-b border-slate-300 text-slate-800">
                        TYRE IMAGE {{ $evidenceItem ? '(' . $evidenceItem->slot_position . ')' : '' }}
                    </div>
                    <div class="p-2.5 flex flex-col items-center justify-center">
                        @if ($evidenceItem && $evidenceItem->image_path)
                            <img
                                src="{{ asset('storage/' . $evidenceItem->image_path) }}"
                                alt="Critical Tyre Evidence"
                                class="h-28 w-auto object-cover rounded border border-slate-200"
                            >
                        @else
                            <div class="w-full h-24 rounded border border-dashed border-slate-300 bg-slate-50 flex flex-col items-center justify-center text-slate-400">
                                <svg class="w-8 h-8 mb-1 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/>
                                </svg>
                                <span class="text-[9px]">{{ $evidenceItem ? 'No photo uploaded for critical tyre' : 'No critical tyres reported' }}</span>
                            </div>
                        @endif

                        @if ($evidenceItem)
                            <p class="mt-1.5 text-[10px] font-bold text-rose-600">
                                RTD : {{ number_format((float) $evidenceItem->rtd_mm, 1) }} mm ({{ ucfirst($evidenceItem->condition) }})
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Bar: Work Done, Comments, Inspected By -->
        <div class="px-3 pb-3 grid grid-cols-1 md:grid-cols-12 gap-3 text-[10px]">
            <!-- WORK DONE -->
            <div class="md:col-span-5 border border-slate-300 rounded-md p-2.5">
                <div class="font-bold text-slate-800 mb-1.5">WORK DONE</div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 text-[9px] font-semibold text-slate-700">
                    @php
                        $workChecks = [
                            ['label' => 'PRESSURE CHECK', 'keys' => ['pressure']],
                            ['label' => 'ROTATION', 'keys' => ['rotat']],
                            ['label' => 'SIDE WALL CHECK', 'keys' => ['sidewall', 'side wall']],
                            ['label' => 'ALIGNMENT CHECK', 'keys' => ['alignment']],
                            ['label' => 'PUNCTURE REPAIR', 'keys' => ['puncture', 'repair']],
                            ['label' => 'NUT BOLT CHECK', 'keys' => ['valve', 'nut', 'bolt']],
                        ];
                    @endphp
                    @foreach ($workChecks as $wc)
                        <div class="flex items-center gap-1">
                            <span class="w-3 h-3 rounded-xs border border-[#074799] inline-flex items-center justify-center {{ $hasWork($wc['keys']) ? 'bg-[#074799] text-white' : 'bg-white' }}">
                                @if ($hasWork($wc['keys'])) ✓ @endif
                            </span>
                            <span>{{ $wc['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-2 pt-1 border-t border-slate-200 text-[9px] text-slate-600">
                    OTHERS : ___________________________
                </div>
            </div>

            <!-- COMMENTS -->
            <div class="md:col-span-4 border border-slate-300 rounded-md p-2.5">
                <div class="font-bold text-slate-800 mb-1">COMMENTS</div>
                <p class="text-[10px] text-slate-700 leading-relaxed">
                    {{ $inspection->notes ?: 'Pressure correction done on all tyres. Monitor watchlist & critical positions.' }}
                </p>
            </div>

            <!-- INSPECTED BY -->
            <div class="md:col-span-3 border border-slate-300 rounded-md p-2.5 flex flex-col items-center justify-between text-center">
                <div class="font-bold text-slate-800">INSPECTED BY</div>
                <div class="my-1 font-serif italic text-base text-[#074799] select-none">{{ $inspectorName }}</div>
                <div>
                    <div class="font-bold text-slate-900 uppercase">{{ $inspectorName }}</div>
                    <div class="text-[9px] text-slate-500">Tyre Consultant</div>
                </div>
            </div>
        </div>

        <!-- Bottom Brand Footer -->
        <div class="py-2 px-4 border-t border-slate-200 flex items-center justify-center gap-3 bg-slate-50/60">
            <span class="h-0.5 w-8 bg-rose-600 inline-block"></span>
            <span class="text-[11px] font-extrabold italic text-[#074799]">Solutions For Extra Miles</span>
            <span class="h-0.5 w-8 bg-[#074799] inline-block"></span>
        </div>
    </div>
</div>
@endsection
