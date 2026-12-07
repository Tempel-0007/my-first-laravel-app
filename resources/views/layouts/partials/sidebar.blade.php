@php
    $user = auth()->user();
    $isHr = $user->isHr();
    $myEmployee = $user->employee;

    $items = [
        [
            'label' => 'Overview',
            'icon' => 'layout-dashboard',
            'url' => route('dashboard'),
            'active' => request()->routeIs('dashboard'),
        ],
    ];

    if ($isHr) {
        $items[] = [
            'label' => 'Employees',
            'icon' => 'users',
            'url' => route('employees.index'),
            'active' => request()->routeIs('employees.*'),
        ];
        $items[] = [
            'label' => 'Departments',
            'icon' => 'building-2',
            'url' => route('departments.index'),
            'active' => request()->routeIs('departments.*'),
        ];
    } elseif ($myEmployee) {
        $items[] = [
            'label' => 'My profile',
            'icon' => 'user',
            'url' => route('employees.show', $myEmployee),
            'active' => request()->routeIs('employees.show') && request()->route('employee')?->is($myEmployee),
        ];
    }

    $items[] = [
        'label' => 'Attendance',
        'icon' => 'calendar-check',
        'url' => route('attendance.index'),
        'active' => request()->routeIs('attendance.*'),
    ];
    $items[] = [
        'label' => 'Leave management',
        'icon' => 'calendar-days',
        'url' => route('leaves.index'),
        'active' => request()->routeIs('leaves.*'),
    ];

    if ($isHr) {
        $items[] = [
            'label' => 'Reports',
            'icon' => 'bar-chart',
            'url' => route('reports.index'),
            'active' => request()->routeIs('reports.*'),
        ];
        $items[] = [
            'label' => 'User accounts',
            'icon' => 'shield',
            'url' => route('users.index'),
            'active' => request()->routeIs('users.*'),
        ];
    }

    $items[] = [
        'label' => 'Settings',
        'icon' => 'settings',
        'url' => route('settings.index'),
        'active' => request()->routeIs('settings.*'),
    ];
@endphp

<aside
    class="fixed inset-y-0 left-0 z-50 flex w-[264px] flex-col border-r border-line bg-surface transition-all duration-200 ease-out lg:translate-x-0"
    :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full', collapsed ? 'lg:w-[76px]' : 'lg:w-[264px]']"
    aria-label="Sidebar"
>
    <div class="flex h-16 shrink-0 items-center gap-2 border-b border-line px-4 lg:px-[18px]">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2.5">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-solid text-[13px] font-semibold text-solid-fg">
                {{ mb_substr(config('app.name'), 0, 1) }}
            </span>
            <span class="min-w-0 leading-tight" x-show="!collapsed || sidebarOpen">
                <span class="block truncate text-[13px] font-semibold text-ink">{{ config('app.name') }}</span>
                <span class="block truncate text-[10px] font-medium tracking-wide text-faint uppercase">People operations</span>
            </span>
        </a>

        <button type="button" class="icon-btn ml-auto h-8 w-8 lg:hidden" @click="sidebarOpen = false" aria-label="Close sidebar">
            <x-icon name="x" class="h-4 w-4" />
        </button>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Main navigation" @click="sidebarOpen = false">
        <p class="px-3 pb-2 text-[10px] font-semibold tracking-[0.14em] text-faint uppercase" x-show="!collapsed || sidebarOpen">Workspace</p>

        @foreach ($items as $item)
            <a
                href="{{ $item['url'] }}"
                class="nav-link nav-anim group {{ $item['active'] ? 'nav-link-active' : '' }}"
                style="animation-delay: {{ 80 + $loop->index * 40 }}ms"
                :class="collapsed ? 'lg:justify-center lg:px-0' : ''"
                @if ($item['active']) aria-current="page" @endif
            >
                <x-icon :name="$item['icon']" class="nav-icon" />
                <span class="truncate" x-show="!collapsed || sidebarOpen">{{ $item['label'] }}</span>
                @if ($item['label'] === 'Leave management' && ($notificationCount ?? 0) > 0)
                    <span class="ml-auto rounded-full bg-surface px-1.5 py-0.5 text-[10px] font-semibold text-muted ring-1 ring-line" x-show="!collapsed || sidebarOpen">
                        {{ $notificationCount }}
                    </span>
                @endif
            </a>
        @endforeach
    </nav>

    <div class="border-t border-line p-3">
        <div class="flex items-center gap-1 rounded-lg p-1 hover:bg-surface-2">
            <a href="{{ route('settings.index') }}" class="flex min-w-0 flex-1 items-center gap-2.5 rounded-md px-1.5 py-1.5">
                <x-avatar :name="$user->name" size="sm" />
                <span class="min-w-0 leading-tight" x-show="!collapsed || sidebarOpen">
                    <span class="block truncate text-xs font-semibold text-ink">{{ $user->name }}</span>
                    <span class="block truncate text-[10px] text-faint">{{ $user->displayRole() }}</span>
                </span>
            </a>

            <form method="POST" action="{{ route('logout') }}" x-show="!collapsed || sidebarOpen">
                @csrf
                <button type="submit" class="icon-btn h-8 w-8" title="Sign out" aria-label="Sign out">
                    <x-icon name="log-out" class="h-4 w-4" />
                </button>
            </form>
        </div>
    </div>
</aside>
