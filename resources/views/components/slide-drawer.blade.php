@props(['id', 'title' => 'Details', 'subtitle' => null])

<div
    id="{{ $id }}"
    data-drawer-root
    aria-hidden="true"
    class="fixed inset-0 z-50 hidden pointer-events-none"
>
    <div
        data-drawer-backdrop
        onclick="window.ATS.closeDrawer('{{ $id }}')"
        class="apple-backdrop fixed inset-0 bg-slate-900/40 backdrop-blur-xs opacity-0"
    ></div>

    <div class="fixed inset-y-0 right-0 flex max-w-full pl-8">
        <div
            data-drawer-panel
            class="apple-drawer-panel pointer-events-auto w-screen max-w-full sm:max-w-lg translate-x-full bg-white shadow-2xl flex flex-col border-l border-slate-200/70"
        >
            <div class="px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-4 bg-white/90 backdrop-blur-md sticky top-0 z-10">
                <div>
                    <h2 class="text-base font-semibold text-slate-900 tracking-tight">{{ $title }}</h2>
                    @if ($subtitle)
                        <p class="text-xs text-slate-500 mt-0.5">{{ $subtitle }}</p>
                    @endif
                </div>
                <button
                    type="button"
                    onclick="window.ATS.closeDrawer('{{ $id }}')"
                    class="apple-press rounded-lg p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 focus:outline-none"
                    aria-label="Close drawer"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto px-6 py-5">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
