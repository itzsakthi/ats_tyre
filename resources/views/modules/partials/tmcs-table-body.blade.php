@forelse ($tmcs as $tmc)
    @php
        $tmcPayload = [
            'id' => $tmc->id,
            'name' => $tmc->name,
            'code' => $tmc->code,
            'contact_person' => $tmc->contact_person,
            'phone' => $tmc->phone,
            'location' => $tmc->location,
            'status' => $tmc->status,
        ];
    @endphp
    <tr class="hover:bg-slate-50/70 transition-colors" data-tmc-row="{{ $tmc->id }}">
        <td class="px-4 py-3.5 font-semibold text-slate-900 whitespace-nowrap">{{ $tmc->name }}</td>
        <td class="px-4 py-3.5 font-mono text-xs font-semibold text-[#074799] whitespace-nowrap">{{ $tmc->code }}</td>
        <td class="px-4 py-3.5 text-slate-700 whitespace-nowrap">{{ $tmc->location ?: '—' }}</td>
        <td class="px-4 py-3.5 text-slate-700 whitespace-nowrap">{{ $tmc->contact_person ?: '—' }}</td>
        <td class="px-4 py-3.5 text-slate-700 whitespace-nowrap tabular-nums">{{ $tmc->phone ?: '—' }}</td>
        <td class="px-4 py-3.5 tabular-nums font-semibold text-slate-800 whitespace-nowrap">{{ $tmc->fleets_count }}</td>
        <td class="px-4 py-3.5 whitespace-nowrap">
            <x-status-badge :status="$tmc->status" />
        </td>
        <td class="px-4 py-3.5 whitespace-nowrap text-right">
            <div class="inline-flex items-center justify-end gap-1.5">
                <button
                    type="button"
                    data-edit-tmc='@json($tmcPayload)'
                    class="apple-press p-1.5 rounded-lg text-[#074799] hover:bg-blue-50 transition-colors cursor-pointer"
                    title="Edit TMC"
                    aria-label="Edit {{ $tmc->name }}"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                </button>
                <button
                    type="button"
                    data-delete-tmc="{{ $tmc->id }}"
                    data-tmc-name="{{ $tmc->name }}"
                    class="apple-press p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                    title="Delete TMC"
                    aria-label="Delete {{ $tmc->name }}"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="8" class="px-5 py-10 text-center text-xs text-slate-400">
            No TMCs found matching your search.
        </td>
    </tr>
@endforelse
