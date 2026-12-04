@props(['class' => 'h-10 w-auto'])

<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 120 56" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="EATS Logo">
    <!-- Tire Tread Outer Ring -->
    <circle cx="28" cy="28" r="23" stroke="#1E293B" stroke-width="7" stroke-dasharray="5 2.5"/>
    <circle cx="28" cy="28" r="17" stroke="#074799" stroke-width="2.5"/>
    <circle cx="28" cy="28" r="12" fill="#F8FAFC"/>
    <!-- EATS Badge -->
    <rect x="22" y="16" width="84" height="22" rx="4" fill="#074799"/>
    <rect x="24" y="18" width="12" height="6" rx="1" fill="#DC2626"/>
    <rect x="92" y="18" width="12" height="6" rx="1" fill="#DC2626"/>
    <rect x="24" y="30" width="12" height="6" rx="1" fill="#1D4ED8"/>
    <rect x="92" y="30" width="12" height="6" rx="1" fill="#1D4ED8"/>
    <text x="64" y="32" text-anchor="middle" fill="#FFFFFF" font-family="system-ui, -apple-system, sans-serif" font-weight="800" font-size="16" letter-spacing="1.5">EATS</text>
    <text x="64" y="47" text-anchor="middle" fill="#074799" font-family="system-ui, -apple-system, sans-serif" font-weight="700" font-size="5.5" letter-spacing="0.4">ENGINEERING &amp; TYRE SOLUTIONS</text>
</svg>
