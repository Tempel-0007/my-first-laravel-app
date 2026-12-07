<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sign in') · {{ config('app.name') }}</title>

    <script>
        (function () {
            try {
                var theme = localStorage.getItem('theme') || 'system';
                var dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (dark) { document.documentElement.classList.add('dark'); }
                document.documentElement.dataset.theme = theme;
                document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-canvas font-sans text-ink antialiased">
    <div class="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
        <aside class="relative hidden flex-col justify-between overflow-hidden bg-[#101216] p-10 text-white lg:flex xl:p-14">
            <div class="absolute inset-0 opacity-[0.35]" style="background-image: radial-gradient(circle at 20% 0%, #2c3350 0%, transparent 45%), radial-gradient(circle at 85% 85%, #232a3f 0%, transparent 50%);"></div>
            <div class="auth-orb auth-orb-a"></div>
            <div class="auth-orb auth-orb-b"></div>

            <div class="relative">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-sm font-semibold text-[#101216]">
                        {{ mb_substr(config('app.name'), 0, 1) }}
                    </span>
                    <span class="text-sm font-semibold tracking-tight">{{ config('app.name') }}</span>
                </div>

                <div class="mt-16 max-w-md xl:mt-24">
                    <p class="text-[11px] font-medium tracking-[0.18em] text-white/40 uppercase">People operations</p>
                    <h1 class="mt-4 text-3xl font-semibold tracking-tight text-white xl:text-4xl">
                        A calmer way to run your team.
                    </h1>
                    <p class="mt-4 text-sm leading-6 text-white/60">
                        Employees, departments, attendance and leave — together in one considered workspace built for clarity.
                    </p>
                </div>
            </div>

            <div class="relative space-y-4">
                <ul class="space-y-3 text-sm text-white/65">
                    <li class="flex items-center gap-3">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-white/10"><x-icon name="check" class="h-3.5 w-3.5" /></span>
                        Role-based access for admins, HR teams and employees
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-white/10"><x-icon name="check" class="h-3.5 w-3.5" /></span>
                        Live attendance and leave insights, no spreadsheets
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-white/10"><x-icon name="check" class="h-3.5 w-3.5" /></span>
                        Clean records that stay organised as you grow
                    </li>
                </ul>

                <p class="border-t border-white/10 pt-4 text-[11px] text-white/35">
                    © {{ now()->year }} {{ config('app.name') }}. All rights reserved.
                </p>
            </div>
        </aside>

        <main class="page-enter flex items-center justify-center px-5 py-12 sm:px-10">
            @yield('content')
        </main>
    </div>
</body>
</html>
