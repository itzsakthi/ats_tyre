<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $tabs[$activeTab] }} — {{ $company['company_name'] }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            @page { size: A4 landscape; margin: 10mm; }
            .no-print { display: none !important; }
            body { background: #ffffff !important; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 p-6 antialiased">
    @php
        $fleetLabel = $selectedFleetId
            ? ($fleets->firstWhere('id', $selectedFleetId)?->name ?? 'Selected Fleet')
            : 'All Fleets';
    @endphp

    <div class="max-w-6xl mx-auto space-y-4">
        <div class="no-print flex items-center justify-between bg-white rounded-xl border border-slate-200 px-4 py-3">
            <a href="{{ route('reports.index', ['tab' => $activeTab, 'date' => $selectedDate->format('Y-m-d'), 'fleet_id' => $selectedFleetId]) }}" class="text-xs font-semibold text-[#074799] hover:underline">&larr; Back to Reports</a>
            <button type="button" onclick="window.print()" class="rounded-lg bg-[#5B5CE6] px-4 py-2 text-xs font-semibold text-white cursor-pointer">Print / Save as PDF</button>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
            <div class="flex items-start justify-between border-b border-slate-200 pb-4">
                <div>
                    <h1 class="text-lg font-bold text-[#074799]">{{ $company['company_name'] }}</h1>
                    <p class="text-xs text-slate-500">{{ $company['company_tagline'] }} &bull; {{ $company['company_address'] }}</p>
                    <p class="text-xs text-slate-500">{{ $company['company_phone'] }} &bull; {{ $company['company_email'] }}</p>
                </div>
                <div class="text-right">
                    <h2 class="text-base font-bold text-slate-900">{{ $tabs[$activeTab] }}</h2>
                    <p class="text-xs text-slate-500">Date: {{ $selectedDate->format('d M Y') }} &bull; Fleet: {{ $fleetLabel }}</p>
                    <p class="text-[11px] text-slate-400">Generated {{ now()->format('d M Y h:i A') }}</p>
                </div>
            </div>

            @if ($activeTab === 'daily')
                <div class="grid grid-cols-5 gap-3 text-center">
                    @foreach ([
                        'Vehicles Inspected' => $reportData['kpis']['vehicles_inspected'],
                        'Tyres Checked' => $reportData['kpis']['tyres_checked'],
                        'Critical Found' => $reportData['kpis']['critical_found'],
                        'Pressure Issues' => $reportData['kpis']['pressure_issues'],
                        'Avg RTD (mm)' => number_format($reportData['kpis']['avg_rtd'], 1),
                    ] as $label => $val)
                        <div class="rounded-lg border border-slate-200 p-3">
                            <p class="text-[11px] text-slate-500">{{ $label }}</p>
                            <p class="text-lg font-bold text-slate-900">{{ $val }}</p>
                        </div>
                    @endforeach
                </div>
                <h3 class="text-sm font-bold">Vehicles Inspected Today</h3>
                <table class="w-full text-xs border-collapse border border-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="border border-slate-200 px-2 py-1.5 text-left">Vehicle No.</th>
                            <th class="border border-slate-200 px-2 py-1.5 text-left">Fleet</th>
                            <th class="border border-slate-200 px-2 py-1.5 text-left">Driver</th>
                            <th class="border border-slate-200 px-2 py-1.5 text-left">Inspector</th>
                            <th class="border border-slate-200 px-2 py-1.5">Tyres</th>
                            <th class="border border-slate-200 px-2 py-1.5">Avg RTD</th>
                            <th class="border border-slate-200 px-2 py-1.5">Critical</th>
                            <th class="border border-slate-200 px-2 py-1.5">High PSI</th>
                            <th class="border border-slate-200 px-2 py-1.5">Low PSI</th>
                            <th class="border border-slate-200 px-2 py-1.5">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reportData['vehicleRows'] as $r)
                            <tr>
                                <td class="border border-slate-200 px-2 py-1.5 font-semibold">{{ $r['vehicle_no'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5">{{ $r['fleet'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5">{{ $r['driver'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5">{{ $r['inspector'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['tyres'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['avg_rtd'] }}mm</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['critical'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['high_psi'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['low_psi'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center uppercase">{{ $r['status'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif ($activeTab === 'weekly')
                <h3 class="text-sm font-bold">Tyres Needing Replacement This Week</h3>
                <table class="w-full text-xs border-collapse border border-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="border border-slate-200 px-2 py-1.5 text-left">Vehicle No.</th>
                            <th class="border border-slate-200 px-2 py-1.5 text-left">Fleet</th>
                            <th class="border border-slate-200 px-2 py-1.5">Position</th>
                            <th class="border border-slate-200 px-2 py-1.5">Brand</th>
                            <th class="border border-slate-200 px-2 py-1.5">RTD (mm)</th>
                            <th class="border border-slate-200 px-2 py-1.5">PSI</th>
                            <th class="border border-slate-200 px-2 py-1.5">Defect</th>
                            <th class="border border-slate-200 px-2 py-1.5">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reportData['replacementRows'] as $r)
                            <tr>
                                <td class="border border-slate-200 px-2 py-1.5 font-semibold">{{ $r['vehicle_no'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5">{{ $r['fleet'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['position'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['brand'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['rtd_mm'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['psi'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['defect'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center uppercase">{{ $r['status'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif ($activeTab === 'monthly')
                <h3 class="text-sm font-bold">Month-on-Month KPI Trend</h3>
                <table class="w-full text-xs border-collapse border border-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="border border-slate-200 px-2 py-1.5 text-left">Month</th>
                            <th class="border border-slate-200 px-2 py-1.5">Days Visited</th>
                            <th class="border border-slate-200 px-2 py-1.5">Vehicles</th>
                            <th class="border border-slate-200 px-2 py-1.5">Tyres</th>
                            <th class="border border-slate-200 px-2 py-1.5">Critical</th>
                            <th class="border border-slate-200 px-2 py-1.5">Replacements</th>
                            <th class="border border-slate-200 px-2 py-1.5">Avg RTD</th>
                            <th class="border border-slate-200 px-2 py-1.5">Pressure Issues</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reportData['trendRows'] as $r)
                            <tr>
                                <td class="border border-slate-200 px-2 py-1.5 font-semibold">{{ $r['month'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['days_visited'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['vehicles'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['tyres'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['critical'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['replacements'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['avg_rtd'] }}mm</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['pressure_issues'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif ($activeTab === 'brand')
                <h3 class="text-sm font-bold">Brand-wise Summary</h3>
                <table class="w-full text-xs border-collapse border border-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="border border-slate-200 px-2 py-1.5 text-left">Brand</th>
                            <th class="border border-slate-200 px-2 py-1.5">Total</th>
                            <th class="border border-slate-200 px-2 py-1.5">Original</th>
                            <th class="border border-slate-200 px-2 py-1.5">Retread</th>
                            <th class="border border-slate-200 px-2 py-1.5">Avg RTD</th>
                            <th class="border border-slate-200 px-2 py-1.5">Critical</th>
                            <th class="border border-slate-200 px-2 py-1.5">Watchlist</th>
                            <th class="border border-slate-200 px-2 py-1.5">Avg Life (km)</th>
                            <th class="border border-slate-200 px-2 py-1.5">Performance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reportData['brandSummaries'] as $r)
                            <tr>
                                <td class="border border-slate-200 px-2 py-1.5 font-semibold">{{ $r['brand'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['total'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['original'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['retread'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['avg_rtd'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['critical'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['watchlist'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ number_format($r['avg_life_km']) }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['performance'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif ($activeTab === 'retread')
                <h3 class="text-sm font-bold">Fleet-wise Original vs Retread Breakdown</h3>
                <table class="w-full text-xs border-collapse border border-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="border border-slate-200 px-2 py-1.5 text-left">Fleet</th>
                            <th class="border border-slate-200 px-2 py-1.5 text-left">Branch</th>
                            <th class="border border-slate-200 px-2 py-1.5">Total</th>
                            <th class="border border-slate-200 px-2 py-1.5">Original</th>
                            <th class="border border-slate-200 px-2 py-1.5">Retread</th>
                            <th class="border border-slate-200 px-2 py-1.5">Retread Ratio %</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reportData['fleetBreakdown'] as $r)
                            <tr>
                                <td class="border border-slate-200 px-2 py-1.5 font-semibold">{{ $r['fleet'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5">{{ $r['branch'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['total'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['original'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['retread'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $r['ratio_pct'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif ($activeTab === 'cost')
                <h3 class="text-sm font-bold">Monthly Spend vs Savings</h3>
                <table class="w-full text-xs border-collapse border border-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="border border-slate-200 px-2 py-1.5 text-left">Month</th>
                            <th class="border border-slate-200 px-2 py-1.5">Purchase</th>
                            <th class="border border-slate-200 px-2 py-1.5">Retread</th>
                            <th class="border border-slate-200 px-2 py-1.5">Repair &amp; Align</th>
                            <th class="border border-slate-200 px-2 py-1.5">Total Spend</th>
                            <th class="border border-slate-200 px-2 py-1.5">Retread Savings</th>
                            <th class="border border-slate-200 px-2 py-1.5">Scrap Recovery</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reportData['monthlyRows'] as $r)
                            <tr>
                                <td class="border border-slate-200 px-2 py-1.5 font-semibold">{{ $r['month'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">&#8377;{{ number_format($r['purchase'], 0) }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">&#8377;{{ number_format($r['retread'], 0) }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">&#8377;{{ number_format($r['repair_align'], 0) }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center font-semibold">&#8377;{{ number_format($r['total_spend'], 0) }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">&#8377;{{ number_format($r['retread_savings'], 0) }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">&#8377;{{ number_format($r['scrap_recovery'], 0) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    <script>
        window.addEventListener('load', () => {
            setTimeout(() => window.print(), 250);
        });
    </script>
</body>
</html>
