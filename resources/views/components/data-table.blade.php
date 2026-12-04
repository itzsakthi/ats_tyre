@props(['paginator' => null])

<div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
    @isset($header)
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            {{ $header }}
        </div>
    @endisset

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
            @isset($head)
                <thead class="bg-slate-50/70 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                    {{ $head }}
                </thead>
            @endisset
            <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @if ($paginator && $paginator->hasPages())
        <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/40 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
            <div>
                Showing <span class="font-semibold text-slate-700 tabular-nums">{{ $paginator->firstItem() }}</span>
                to <span class="font-semibold text-slate-700 tabular-nums">{{ $paginator->lastItem() }}</span>
                of <span class="font-semibold text-slate-700 tabular-nums">{{ $paginator->total() }}</span> results
            </div>
            <div>
                {{ $paginator->onEachSide(1)->links() }}
            </div>
        </div>
    @endif
</div>
