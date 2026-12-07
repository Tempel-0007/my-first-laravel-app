<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Overview') · {{ config('app.name') }}</title>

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
<body class="min-h-full bg-canvas font-sans text-ink antialiased" x-data="shell" @keydown.escape.window="sidebarOpen = false">
    <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-40 bg-black/40 backdrop-blur-[1px] lg:hidden" @click="sidebarOpen = false"></div>

    <div class="flex min-h-screen">
        @include('layouts.partials.sidebar')

        <div class="flex min-w-0 flex-1 flex-col transition-[padding] duration-200 ease-out" :class="collapsed ? 'lg:pl-[76px]' : 'lg:pl-[264px]'">
            @include('layouts.partials.topbar')

            <main class="page-enter mx-auto w-full max-w-[1440px] flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                @yield('content')
            </main>
        </div>
    </div>

    @include('layouts.partials.confirm-dialog')
    @include('layouts.partials.toasts')

    @stack('scripts')
</body>
</html>
