@extends('layouts.app')

@section('title', 'Overview')

@section('content')
    @php
        $user = auth()->user();
        $firstName = explode(' ', trim($user->name))[0];
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

        $growthValues = $growth->pluck('value');
        $growthMax = max(1, (int) $growthValues->max());
        $chartWidth = 600;
        $chartHeight = 180;
        $count = max(1, $growth->count() - 1);
        $points = $growth->values()->map(function ($point, $index) use ($chartWidth, $chartHeight, $count, $growthMax) {
            return [
                'x' => 10 + ($index * ($chartWidth - 20) / $count),
                'y' => $chartHeight - 14 - (($point['value'] / $growthMax) * ($chartHeight - 34)),
                'value' => $point['value'],
                'label' => $point['full_label'],
            ];
        });
        $linePoints = $points->map(fn ($point) => round($point['x'], 1).','.round($point['y'], 1))->implode(' ');
        $areaPath = 'M '.round($points->first()['x'], 1).' '.$chartHeight.' L '.$linePoints.' L '.round($points->last()['x'], 1).' '.$chartHeight.' Z';
    @endphp

    <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-[11px] font-medium tracking-[0.12em] text-faint uppercase">{{ now()->format('l, F j, Y') }}</p>
            <h2 class="mt-1 text-xl font-semibold tracking-tight text-ink">{{ $greeting }}, {{ $firstName }}</h2>
            <p class="mt-1 text-sm text-muted">Here's what's happening across your organisation today.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('employees.create') }}" class="btn btn-primary">
                <x-icon name="plus" class="h-4 w-4" /> Add employee
            </a>
            <a href="{{ route('attendance.create') }}" class="btn btn-secondary">
                <x-icon name="calendar-check" class="h-4 w-4" /> Record attendance
            </a>
            <a href="{{ route('leaves.index', ['status' => 'pending']) }}" class="btn btn-secondary">
                <x-icon name="calendar-days" class="h-4 w-4" /> Review leave
                @if (($notificationCount ?? 0) > 0)
                    <span class="ml-0.5 rounded-full bg-warning-soft px-1.5 text-[10px] font-semibold text-warning">{{ $notificationCount }}</span>
                @endif
            </a>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <div class="stat-card">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-xs font-medium text-muted">{{ $stat['label'] }}</p>
                    <span class="stat-icon">
                        <x-icon :name="$stat['icon']" class="h-4 w-4" />
                    </span>
                </div>

                <p class="stat-value mt-3 text-[26px] leading-none font-semibold tracking-tight text-ink" data-count="{{ $stat['value'] }}">{{ number_format($stat['value']) }}</p>

                <div class="mt-2.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-[11px]">
                    @if ($stat['change'] !== null && $stat['change'] !== 0)
                        <span class="inline-flex items-center gap-0.5 font-medium {{ $stat['change'] > 0 ? 'text-success' : 'text-danger' }}">
                            <x-icon :name="$stat['change'] > 0 ? 'arrow-up-right' : 'arrow-down-right'" class="h-3 w-3" />
                            {{ abs($stat['change']) }}
                        </span>
                    @endif
                    <span class="text-faint">{{ $stat['caption'] }}</span>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <section class="card chart-card lg:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Employee growth</h2>
                    <p class="card-subtitle">Headcount across the last six months</p>
                </div>
                @if ($growthValues->count() > 1)
                    @php $growthDelta = $growthValues->last() - $growthValues->first(); @endphp
                    <span class="badge {{ $growthDelta > 0 ? 'badge-success' : 'badge-neutral' }}">
                        <x-icon name="{{ $growthDelta >= 0 ? 'trending-up' : 'arrow-down' }}" class="h-3 w-3" />
                        {{ $growthDelta > 0 ? '+' : '' }}{{ $growthDelta }} since {{ $growth->first()['label'] }}
                    </span>
                @endif
            </div>

            <div class="p-5">
                @if ($growthValues->max() === 0)
                    <div class="empty-state py-10">
                        <span class="empty-state-icon"><x-icon name="bar-chart" class="h-5 w-5" /></span>
                        <p class="text-sm font-medium text-ink">No employee history yet</p>
                        <p class="mt-1 text-xs text-muted">Growth will appear here once employees are added.</p>
                    </div>
                @else
                    <div class="relative w-full">
                        <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}" class="h-48 w-full overflow-visible" role="img" aria-label="Employee growth over the last six months">
                            <defs>
                                <linearGradient id="growthGradient" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="var(--app-accent)" stop-opacity="0.18" />
                                    <stop offset="100%" stop-color="var(--app-accent)" stop-opacity="0" />
                                </linearGradient>
                            </defs>

                            @foreach ([0.25, 0.5, 0.75, 1] as $line)
                                <line
                                    x1="10"
                                    x2="{{ $chartWidth - 10 }}"
                                    y1="{{ round($chartHeight * $line, 1) }}"
                                    y2="{{ round($chartHeight * $line, 1) }}"
                                    stroke="var(--app-line)"
                                    stroke-width="1"
                                    stroke-dasharray="3 5"
                                />
                            @endforeach

                            <path d="{{ $areaPath }}" class="chart-area" fill="url(#growthGradient)" />
                            <polyline points="{{ $linePoints }}" class="chart-line" pathLength="1" fill="none" stroke="var(--app-accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />

                            @foreach ($points as $index => $point)
                                <g class="chart-dot" style="--i: {{ $index }}">
                                    <circle cx="{{ round($point['x'], 1) }}" cy="{{ round($point['y'], 1) }}" r="3.5" fill="var(--app-surface)" stroke="var(--app-accent)" stroke-width="2" />
                                    <title>{{ $point['label'] }}: {{ $point['value'] }} employees</title>
                                </g>
                            @endforeach
                        </svg>

                        <div class="mt-2 flex items-center justify-between px-1">
                            @foreach ($growth as $month)
                                <span class="text-[10px] font-medium text-faint">{{ $month['label'] }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <section class="card chart-card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Department distribution</h2>
                    <p class="card-subtitle">Headcount by team</p>
                </div>
                <a href="{{ route('departments.index') }}" class="text-[11px] font-medium text-accent hover:text-accent-hover">View all</a>
            </div>

            <div class="space-y-4 p-5">
                @forelse ($departments->take(6) as $department)
                    <div>
                        <div class="flex items-center justify-between gap-3 text-xs">
                            <span class="truncate font-medium text-ink">{{ $department->name }}</span>
                            <span class="shrink-0 text-faint">{{ $department->employees_count }}</span>
                        </div>
                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-surface-2">
                            <div
                                class="bar-fill"
                                style="width: {{ max(3, round($department->employees_count / $distributionMax * 100)) }}%; animation-delay: {{ 180 + $loop->index * 70 }}ms"
                            ></div>
                        </div>
                    </div>
                @empty
                    <div class="empty-state py-8">
                        <span class="empty-state-icon"><x-icon name="building-2" class="h-5 w-5" /></span>
                        <p class="text-sm font-medium text-ink">No departments yet</p>
                        <p class="mt-1 text-xs text-muted">Create a department to organise your teams.</p>
                        <a href="{{ route('departments.create') }}" class="btn btn-secondary btn-sm mt-4">
                            <x-icon name="plus" class="h-3.5 w-3.5" /> Add department
                        </a>
                    </div>
                @endforelse

                @if ($departments->count() > 6)
                    <p class="pt-1 text-[11px] text-faint">+ {{ $departments->count() - 6 }} more departments</p>
                @endif
            </div>
        </section>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <section class="card lg:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Recent employee registrations</h2>
                    <p class="card-subtitle">The newest additions to your directory</p>
                </div>
                <a href="{{ route('employees.index', ['sort' => 'joining_date', 'direction' => 'desc']) }}" class="text-[11px] font-medium text-accent hover:text-accent-hover">View directory</a>
            </div>

            @forelse ($recentEmployees as $employee)
                <a href="{{ route('employees.show', $employee) }}" class="list-item flex items-center gap-3 border-b border-line/70 px-5 py-3 transition-colors last:border-0 hover:bg-surface-2/60">
                    <x-avatar :name="$employee->full_name" :src="$employee->photo_url ?: null" size="md" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-medium text-ink">{{ $employee->full_name }}</p>
                        <p class="mt-0.5 truncate text-[11px] text-muted">
                            {{ $employee->job_title }}@if ($employee->department) · {{ $employee->department->name }}@endif
                        </p>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="text-[11px] font-medium text-ink">{{ $employee->joining_date->format('M j, Y') }}</p>
                        <p class="mt-0.5 text-[10px] text-faint">{{ $employee->employee_number }}</p>
                    </div>
                </a>
            @empty
                <div class="empty-state py-10">
                    <span class="empty-state-icon"><x-icon name="users" class="h-5 w-5" /></span>
                    <p class="text-sm font-medium text-ink">No employees yet</p>
                    <p class="mt-1 text-xs text-muted">Add your first employee to get started.</p>
                    <a href="{{ route('employees.create') }}" class="btn btn-primary btn-sm mt-4">
                        <x-icon name="plus" class="h-3.5 w-3.5" /> Add employee
                    </a>
                </div>
            @endforelse
        </section>

        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Upcoming birthdays</h2>
                    <p class="card-subtitle">Next 30 days</p>
                </div>
                <x-icon name="cake" class="h-4 w-4 text-faint" />
            </div>

            <div class="p-2">
                @forelse ($birthdays as $birthday)
                    <a href="{{ route('employees.show', $birthday['employee']) }}" class="list-item flex items-center gap-3 rounded-lg px-3 py-2.5 transition-colors hover:bg-surface-2">
                        <x-avatar :name="$birthday['employee']->full_name" :src="$birthday['employee']->photo_url ?: null" size="sm" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-medium text-ink">{{ $birthday['employee']->full_name }}</p>
                            <p class="text-[11px] text-muted">
                                {{ match (true) {
                                    $birthday['days'] === 0 => 'Today',
                                    $birthday['days'] === 1 => 'Tomorrow',
                                    default => $birthday['date']->format('M j'),
                                } }}
                            </p>
                        </div>
                        <span class="text-[10px] text-faint">{{ $birthday['date']->format('Y') }}</span>
                    </a>
                @empty
                    <div class="empty-state py-10">
                        <span class="empty-state-icon"><x-icon name="cake" class="h-5 w-5" /></span>
                        <p class="text-sm font-medium text-ink">No birthdays coming up</p>
                        <p class="mt-1 text-xs text-muted">Add dates of birth to employee profiles.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    <section class="card mt-4">
        <div class="card-header">
            <div>
                <h2 class="card-title">Recent employee activity</h2>
                <p class="card-subtitle">Latest leave submissions and decisions</p>
            </div>
            <a href="{{ route('leaves.index') }}" class="text-[11px] font-medium text-accent hover:text-accent-hover">All leave requests</a>
        </div>

        @forelse ($recentActivity as $leave)
            <a href="{{ route('leaves.show', $leave) }}" class="list-item flex items-center gap-3 border-b border-line/70 px-5 py-3 transition-colors last:border-0 hover:bg-surface-2/60">
                <x-avatar :name="$leave->employee->full_name" size="sm" />
                <div class="min-w-0 flex-1">
                    <p class="text-xs text-ink">
                        <span class="font-medium">{{ $leave->employee->full_name }}</span>
                        <span class="text-muted">
                            @if ($leave->status === \App\Enums\LeaveStatus::Pending)
                                requested {{ strtolower($leave->leave_type->label()) }}
                            @else
                                had {{ strtolower($leave->leave_type->label()) }} {{ $leave->status->label() }}
                            @endif
                        </span>
                    </p>
                    <p class="mt-0.5 text-[11px] text-muted">
                        {{ $leave->start_date->format('M j') }} – {{ $leave->end_date->format('M j, Y') }}
                        · {{ $leave->days_requested }} {{ \Illuminate\Support\Str::plural('day', $leave->days_requested) }}
                    </p>
                </div>
                <x-badge :variant="$leave->status->badge()">{{ $leave->status->label() }}</x-badge>
                <span class="hidden shrink-0 text-[10px] text-faint sm:block">{{ $leave->updated_at->diffForHumans() }}</span>
            </a>
        @empty
            <div class="empty-state py-10">
                <span class="empty-state-icon"><x-icon name="calendar-days" class="h-5 w-5" /></span>
                <p class="text-sm font-medium text-ink">No activity yet</p>
                <p class="mt-1 text-xs text-muted">Leave requests and decisions will show up here.</p>
            </div>
        @endforelse
    </section>
@endsection
