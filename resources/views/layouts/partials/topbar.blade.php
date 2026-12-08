@php
    $user = auth()->user();
    $routeName = request()->route()?->getName() ?? '';
    $root = explode('.', $routeName)[0];

    $section = match ($root) {
        'employees' => ['label' => 'Employees', 'url' => route('employees.index')],
        'departments' => ['label' => 'Departments', 'url' => route('departments.index')],
        'attendance' => ['label' => 'Attendance', 'url' => route('attendance.index')],
        'leaves' => ['label' => 'Leave management', 'url' => route('leaves.index')],
        'reports' => ['label' => 'Reports', 'url' => route('reports.index')],
        'users' => ['label' => 'User accounts', 'url' => route('users.index')],
        'settings' => ['label' => 'Settings', 'url' => route('settings.index')],
        default => null,
    };

    $action = match (last(explode('.', $routeName))) {
        'index' => 'Overview',
        'create' => 'Create',
        'show' => 'Details',
        'edit' => 'Edit',
        default => null,
    };
@endphp

<header class="sticky top-0 z-30 flex h-16 shrink-0 items-center gap-2 border-b border-line bg-surface/85 px-4 backdrop-blur-md sm:px-6 lg:px-8">
    <button type="button" class="icon-btn lg:hidden" @click="sidebarOpen = true" aria-label="Open sidebar">
        <x-icon name="menu" class="h-[18px] w-[18px]" />
    </button>

    <button type="button" class="icon-btn hidden lg:inline-flex" @click="toggleSidebar()" :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'">
        <span x-show="!collapsed"><x-icon name="panel-left-close" class="h-[18px] w-[18px]" /></span>
        <span x-show="collapsed" x-cloak><x-icon name="panel-left" class="h-[18px] w-[18px]" /></span>
    </button>

    <div class="min-w-0 lg:pl-1">
        <h1 class="truncate text-[15px] font-semibold leading-6 text-ink">@yield('title', 'Overview')</h1>

        <nav class="hidden items-center gap-1.5 text-[11px] text-faint sm:flex" aria-label="Breadcrumb">
            <a href="{{ route('dashboard') }}" class="transition-colors hover:text-ink">Home</a>
            @if ($section)
                <x-icon name="chevron-right" class="h-3 w-3" />
                <a href="{{ $section['url'] }}" class="transition-colors hover:text-ink">{{ $section['label'] }}</a>
            @endif
            @if ($section && $action)
                <x-icon name="chevron-right" class="h-3 w-3" />
                <span class="text-muted">{{ $action }}</span>
            @endif
        </nav>
    </div>

    <div class="ml-auto flex items-center gap-1 sm:gap-1.5">
        @if ($user->isHr())
            <form method="GET" action="{{ route('employees.index') }}" class="mr-1 hidden md:block" role="search">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-faint">
                        <x-icon name="search" class="h-4 w-4" />
                    </span>
                    <input
                        type="search"
                        name="q"
                        value="{{ request()->routeIs('employees.index') ? request('q') : '' }}"
                        placeholder="Search employees…"
                        class="h-9 w-52 rounded-lg border border-line bg-surface-2/70 pr-3 pl-8 text-xs text-ink transition placeholder:text-faint focus:border-accent/60 focus:bg-surface focus:ring-2 focus:ring-accent/15 focus:outline-none lg:w-64"
                        aria-label="Search employees"
                    >
                </div>
            </form>
        @endif

        <button type="button" class="icon-btn theme-toggle" @click="$store.theme.toggle()" aria-label="Toggle theme" title="Toggle theme">
            <span class="dark:hidden"><x-icon name="moon" class="h-[18px] w-[18px]" /></span>
            <span class="hidden dark:block"><x-icon name="sun" class="h-[18px] w-[18px]" /></span>
        </button>

        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" class="icon-btn relative" @click="open = !open" aria-label="Notifications" :aria-expanded="open">
                <x-icon name="bell" class="h-[18px] w-[18px]" />
                @if (($notificationCount ?? 0) > 0)
                    <span class="absolute top-1 right-1 flex h-4 w-4">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-accent opacity-40"></span>
                        <span class="relative inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-accent px-1 text-[9px] font-semibold text-white">
                            {{ $notificationCount > 9 ? '9+' : $notificationCount }}
                        </span>
                    </span>
                @endif
            </button>

            <div
                x-show="open"
                x-cloak
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="dropdown-panel w-[19rem]"
                role="menu"
            >
                <div class="flex items-center justify-between border-b border-line px-4 py-3">
                    <p class="text-xs font-semibold text-ink">Notifications</p>
                    @if (($notificationCount ?? 0) > 0)
                        <span class="badge badge-warning">{{ $notificationCount }} pending</span>
                    @endif
                </div>

                @forelse ($notifications ?? [] as $leave)
                    <a href="{{ route('leaves.show', $leave) }}" class="list-item flex items-start gap-3 border-b border-line/70 px-4 py-3 transition-colors last:border-0 hover:bg-surface-2">
                        <x-avatar :name="$leave->employee->full_name" size="xs" class="mt-0.5" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-medium text-ink">{{ $leave->employee->full_name }}</p>
                            <p class="mt-0.5 text-[11px] leading-4 text-muted">
                                {{ $leave->leave_type->label() }} · {{ $leave->start_date->format('M j') }} – {{ $leave->end_date->format('M j') }}
                            </p>
                        </div>
                        <span class="shrink-0 text-[10px] text-faint">{{ $leave->created_at->diffForHumans() }}</span>
                    </a>
                @empty
                    <div class="px-4 py-8 text-center">
                        <x-icon name="bell" class="mx-auto mb-2 h-5 w-5 text-faint" />
                        <p class="text-xs text-muted">You're all caught up.</p>
                    </div>
                @endforelse

                <div class="border-t border-line px-4 py-2.5">
                    <a href="{{ route('leaves.index', ['status' => 'pending']) }}" class="text-[11px] font-medium text-accent hover:text-accent-hover">
                        View leave requests
                    </a>
                </div>
            </div>
        </div>

        <div class="mx-1 hidden h-6 w-px bg-line sm:block"></div>

        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" class="flex items-center gap-2 rounded-lg p-1 transition-colors hover:bg-surface-2" @click="open = !open" :aria-expanded="open">
                <x-avatar :name="$user->name" size="sm" />
                <span class="hidden text-left leading-tight lg:block">
                    <span class="block max-w-[8.5rem] truncate text-xs font-medium text-ink">{{ $user->name }}</span>
                    <span class="block text-[10px] text-faint">{{ $user->displayRole() }}</span>
                </span>
                <x-icon name="chevron-down" class="hidden h-3.5 w-3.5 text-faint transition-transform duration-200 lg:block" ::class="open ? 'rotate-180' : ''" />
            </button>

            <div
                x-show="open"
                x-cloak
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="dropdown-panel w-60"
                role="menu"
            >
                <div class="border-b border-line px-4 py-3">
                    <p class="truncate text-xs font-semibold text-ink">{{ $user->name }}</p>
                    <p class="mt-0.5 truncate text-[11px] text-muted">{{ $user->email }}</p>
                </div>

                <div class="p-1.5">
                    <a href="{{ route('settings.index') }}" class="flex items-center gap-2 rounded-md px-2.5 py-2 text-xs text-muted hover:bg-surface-2 hover:text-ink">
                        <x-icon name="settings" class="h-4 w-4" /> Account settings
                    </a>

                    @if ($user->employee)
                        <a href="{{ route('employees.show', $user->employee) }}" class="flex items-center gap-2 rounded-md px-2.5 py-2 text-xs text-muted hover:bg-surface-2 hover:text-ink">
                            <x-icon name="user" class="h-4 w-4" /> My profile
                        </a>
                    @endif
                </div>

                <div class="border-t border-line p-1.5">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2 rounded-md px-2.5 py-2 text-xs text-muted hover:bg-surface-2 hover:text-ink">
                            <x-icon name="log-out" class="h-4 w-4" /> Sign out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
