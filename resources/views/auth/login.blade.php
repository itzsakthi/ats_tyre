<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login — ATS Engineering &amp; Tyre Solutions</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white text-slate-900 antialiased overflow-x-hidden">
    <!-- Angled Royal Blue Split Background matching page_01.png -->
    <div class="relative min-h-screen flex items-center justify-center px-4 py-10">
        <div class="absolute inset-0 pointer-events-none overflow-hidden">
            <svg class="w-full h-full" preserveAspectRatio="none" viewBox="0 0 1440 900" fill="none">
                <polygon points="0,0 1440,0 1440,395 720,615 0,395" fill="#074799"/>
                <polyline points="0,395 720,615 1440,395" stroke="#0F172A" stroke-width="2" fill="none"/>
            </svg>
        </div>

        <!-- Centered White Login Card -->
        <div class="relative z-10 w-full max-w-[440px] bg-white rounded-2xl shadow-[0_20px_60px_-15px_rgba(7,71,153,0.22)] border border-slate-100 px-6 py-8 sm:px-10 sm:py-10">
            <div class="flex flex-col items-center text-center mb-7">
                <x-ats-logo class="h-12 w-auto mb-4" />
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Login to Account</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1.5">Please enter your email and password to continue</p>
            </div>

            <form
                method="POST"
                action="{{ route('login.submit') }}"
                data-ajax-form
                class="space-y-5"
            >
                @csrf

                <div>
                    <label for="email" class="block text-xs font-medium text-slate-700 mb-1.5">Email address:</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        required
                        autofocus
                        autocomplete="email"
                        value="{{ old('email', 'esteban_schiller@gmail.com') }}"
                        placeholder="esteban_schiller@gmail.com"
                        class="w-full rounded-lg border border-slate-200 bg-slate-100/80 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-[#0A4DA2] focus:ring-2 focus:ring-[#0A4DA2]/20 focus:outline-none transition"
                    >
                    <p data-error-for="email" class="hidden text-xs text-rose-600 mt-1"></p>
                </div>

                <div>
                    <label for="password" class="block text-xs font-medium text-slate-700 mb-1.5">Password</label>
                    <div class="relative">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="current-password"
                            value="password"
                            placeholder="••••••••"
                            class="w-full rounded-lg border border-slate-200 bg-slate-100/80 px-3.5 py-2.5 pr-10 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-[#0A4DA2] focus:ring-2 focus:ring-[#0A4DA2]/20 focus:outline-none transition"
                        >
                        <button
                            type="button"
                            id="toggle-password"
                            class="apple-press absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 focus:outline-none"
                            aria-label="Toggle password visibility"
                        >
                            <svg id="eye-open" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg id="eye-closed" class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                            </svg>
                        </button>
                    </div>
                    <p data-error-for="password" class="hidden text-xs text-rose-600 mt-1"></p>
                </div>

                <div class="flex items-center justify-between pt-0.5">
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            name="remember"
                            value="1"
                            checked
                            class="h-4 w-4 rounded border-slate-300 text-[#0A4DA2] focus:ring-[#0A4DA2]/30"
                        >
                        <span class="text-xs text-slate-600">Remember Password</span>
                    </label>
                </div>

                <button
                    type="submit"
                    class="apple-press w-full rounded-lg bg-[#0A4DA2] hover:bg-[#074799] text-white font-semibold text-sm py-2.5 shadow-sm focus:outline-none focus:ring-2 focus:ring-[#0A4DA2]/40 cursor-pointer"
                >
                    Login
                </button>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('toggle-password')?.addEventListener('click', function () {
            const input = document.getElementById('password');
            const eyeOpen = document.getElementById('eye-open');
            const eyeClosed = document.getElementById('eye-closed');
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            eyeOpen.classList.toggle('hidden', isHidden);
            eyeClosed.classList.toggle('hidden', !isHidden);
        });
    </script>
</body>
</html>
