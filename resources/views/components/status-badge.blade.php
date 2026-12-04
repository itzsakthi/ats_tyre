@props(['status' => 'default', 'label' => null])

@php
    $normalized = strtolower((string) $status);
    $styles = match ($normalized) {
        'done', 'healthy', 'active', 'completed', 'resolved', 'running', 'on_track' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'approved' => 'bg-sky-50 text-[#074799] ring-sky-200',
        'warning', 'watch', 'watchlist', 'pending', 'in_progress', 'scheduled', 'medium', 'retread', 'awaiting_retread', 'on_hold', 'maintenance', 'due', 'due_soon' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'critical', 'overdue', 'high', 'scrap', 'inactive', 'breakdown' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'idle' => 'bg-indigo-50 text-indigo-600 ring-indigo-200',
        'info', 'new', 'low' => 'bg-blue-50 text-[#074799] ring-blue-200',
        default => 'bg-slate-100 text-slate-700 ring-slate-200',
    };
    $defaultLabels = [
        'on_hold' => 'On-hold',
        'inactive' => 'In-Active',
    ];
    $display = $label ?? ($defaultLabels[$normalized] ?? ucwords(str_replace('_', ' ', $normalized)));
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {$styles}"]) }}>
    {{ $display }}
</span>
