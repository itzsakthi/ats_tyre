@extends('layouts.admin')

@section('page-title', 'Admin')

@section('content')
@php
    $canUpdate = auth()->user()->hasPermission('settings', 'update');
@endphp

<div class="space-y-5 max-w-4xl">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">System Settings</h1>
            <p class="text-xs text-slate-500 mt-0.5">Configure RTD/PSI thresholds, maintenance buffers, and company profile for reports</p>
        </div>
    </div>

    <form id="settings-form" method="POST" action="{{ route('settings.update') }}" class="space-y-5">
        @csrf

        <!-- Thresholds Card -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-6">
            <div class="mb-4 pb-3 border-b border-slate-100">
                <h2 class="text-base font-bold text-slate-900">Tyre &amp; Maintenance Thresholds</h2>
                <p class="text-xs text-slate-500 mt-0.5">Applied across Dashboard KPIs, Inspections, Alerts, Reports, and Maintenance schedules</p>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($thresholdSettings as $setting)
                    @php
                        $isDecimal = str_contains($setting->key, 'rtd');
                    @endphp
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 sm:gap-4 items-center py-3">
                        <div class="sm:col-span-7">
                            <label for="setting-{{ $setting->key }}" class="block text-sm font-semibold text-slate-800">{{ $setting->label }}</label>
                            @if ($setting->description)
                                <p class="text-xs text-slate-500 mt-0.5">{{ $setting->description }}</p>
                            @endif
                        </div>
                        <div class="sm:col-span-5">
                            <input
                                id="setting-{{ $setting->key }}"
                                type="number"
                                step="{{ $isDecimal ? '0.1' : '1' }}"
                                name="settings[{{ $setting->key }}]"
                                value="{{ $setting->value }}"
                                required
                                @disabled(! $canUpdate)
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm text-slate-900 tabular-nums focus:border-[#5B5CE6] focus:outline-none disabled:bg-slate-50"
                            >
                            <p data-error-for="settings.{{ $setting->key }}" class="hidden text-xs text-rose-600 mt-1"></p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Company Profile Card -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-6">
            <div class="mb-4 pb-3 border-b border-slate-100">
                <h2 class="text-base font-bold text-slate-900">Company Profile</h2>
                <p class="text-xs text-slate-500 mt-0.5">Displayed on Vehicle Inspection Reports and printable PDF exports</p>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($generalSettings as $setting)
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 sm:gap-4 items-center py-3">
                        <div class="sm:col-span-5">
                            <label for="setting-{{ $setting->key }}" class="block text-sm font-semibold text-slate-800">{{ $setting->label }}</label>
                            @if ($setting->description)
                                <p class="text-xs text-slate-500 mt-0.5">{{ $setting->description }}</p>
                            @endif
                        </div>
                        <div class="sm:col-span-7">
                            <input
                                id="setting-{{ $setting->key }}"
                                type="text"
                                name="settings[{{ $setting->key }}]"
                                value="{{ $setting->value }}"
                                required
                                @disabled(! $canUpdate)
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm text-slate-900 focus:border-[#5B5CE6] focus:outline-none disabled:bg-slate-50"
                            >
                            <p data-error-for="settings.{{ $setting->key }}" class="hidden text-xs text-rose-600 mt-1"></p>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($canUpdate)
                <div class="pt-5 mt-3 border-t border-slate-100 flex justify-end">
                    <button type="submit" class="apple-press rounded-xl bg-[#5B5CE6] hover:bg-[#4B4CD6] px-5 py-2.5 text-sm font-semibold text-white shadow-sm cursor-pointer">
                        Save Settings
                    </button>
                </div>
            @endif
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('settings-form');
    form?.addEventListener('submit', (e) => {
        e.preventDefault();
        window.ATS.submitAjaxForm(form);
    });
});
</script>
@endsection
