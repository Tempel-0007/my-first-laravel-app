@extends('layouts.app')

@section('title', 'Overview')

@section('content')
    @php
        $user = auth()->user();
        $firstName = explode(' ', trim($user->name))[0];
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    @endphp

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-medium tracking-[0.12em] text-faint uppercase">{{ now()->format('l, F j, Y') }}</p>
            <h2 class="mt-1 text-xl font-semibold tracking-tight text-ink">{{ $greeting }}, {{ $firstName }}</h2>
            <p class="mt-1 text-sm text-muted">A snapshot of your attendance and leave.</p>
        </div>

        @if ($employee)
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('leaves.create') }}" class="btn btn-primary">
                    <x-icon name="plus" class="h-4 w-4" /> Request leave
                </a>
                <a href="{{ route('attendance.index') }}" class="btn btn-secondary">
                    <x-icon name="calendar-check" class="h-4 w-4" /> My attendance
                </a>
            </div>
        @endif
    </div>

    @if (! $employee)
        <div class="card">
            <div class="empty-state py-16">
                <span class="empty-state-icon"><x-icon name="user" class="h-5 w-5" /></span>
                <p class="text-sm font-medium text-ink">Your employee profile isn't linked yet</p>
                <p class="mt-1 max-w-sm text-xs leading-5 text-muted">
                    Your account is active, but it isn't connected to an employee record. Contact your HR team to have your profile set up.
                </p>
            </div>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($stats as $stat)
                <div class="stat-card">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-xs font-medium text-muted">{{ $stat['label'] }}</p>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-line bg-surface-2 text-muted">
                            <x-icon :name="$stat['icon']" class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-3 text-[26px] leading-none font-semibold tracking-tight text-ink">{{ $stat['value'] }}</p>
                    <p class="mt-2.5 text-[11px] text-faint">{{ $stat['caption'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-4 grid gap-4 lg:grid-cols-3">
            <section class="card p-5">
                <div class="flex items-center gap-3">
                    <x-avatar :name="$employee->full_name" :src="$employee->photo_url ?: null" size="lg" />
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-ink">{{ $employee->full_name }}</p>
                        <p class="truncate text-xs text-muted">{{ $employee->job_title }}</p>
                        <p class="mt-1 text-[11px] text-faint">{{ $employee->department?->name ?? 'No department' }}</p>
                    </div>
                </div>

                <dl class="mt-5 space-y-3 border-t border-line pt-4 text-xs">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-muted">Employee ID</dt>
                        <dd class="font-medium text-ink">{{ $employee->employee_number }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-muted">Email</dt>
                        <dd class="max-w-[60%] truncate font-medium text-ink">{{ $employee->email }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-muted">Joined</dt>
                        <dd class="font-medium text-ink">{{ $employee->joining_date->format('M j, Y') }}</dd>
                    </div>
                </dl>

                <a href="{{ route('employees.show', $employee) }}" class="btn btn-secondary btn-sm mt-5 w-full">
                    View my profile <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                </a>
            </section>

            <section class="card p-5">
                <div class="flex items-center justify-between">
                    <h2 class="section-title">Today</h2>
                    <x-badge :variant="$todayRecord?->status->badge() ?? 'neutral'">
                        {{ $todayRecord?->status->label() ?? 'Not recorded' }}
                    </x-badge>
                </div>

                <p class="mt-1 text-xs text-muted">{{ now()->format('l, F j') }}</p>

                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div class="rounded-lg border border-line bg-surface-2/60 p-3">
                        <p class="text-[10px] font-medium tracking-wide text-faint uppercase">Check in</p>
                        <p class="mt-1 text-sm font-semibold text-ink">{{ $todayRecord?->check_in ? substr($todayRecord->check_in, 0, 5) : '—' }}</p>
                    </div>
                    <div class="rounded-lg border border-line bg-surface-2/60 p-3">
                        <p class="text-[10px] font-medium tracking-wide text-faint uppercase">Check out</p>
                        <p class="mt-1 text-sm font-semibold text-ink">{{ $todayRecord?->check_out ? substr($todayRecord->check_out, 0, 5) : '—' }}</p>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between rounded-lg border border-line bg-surface-2/60 p-3 text-xs">
                    <span class="text-muted">Hours logged</span>
                    <span class="font-semibold text-ink">{{ $todayRecord?->worked_hours ? $todayRecord->worked_hours.' h' : '—' }}</span>
                </div>

                <a href="{{ route('attendance.index') }}" class="btn btn-ghost btn-sm mt-4 w-full">
                    View attendance history <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                </a>
            </section>

            <section class="card p-5">
                <div class="flex items-center justify-between">
                    <h2 class="section-title">Leave this year</h2>
                    <x-icon name="calendar-days" class="h-4 w-4 text-faint" />
                </div>

                <p class="mt-4 text-3xl font-semibold tracking-tight text-ink">{{ $approvedDaysThisYear }}</p>
                <p class="mt-1 text-xs text-muted">approved leave days in {{ now()->year }}</p>

                <div class="mt-5 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-muted">Pending requests</span>
                        <span class="font-medium text-ink">{{ $employee->leaveRequests()->where('status', \App\Enums\LeaveStatus::Pending)->count() }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-muted">Total requests</span>
                        <span class="font-medium text-ink">{{ $employee->leaveRequests()->count() }}</span>
                    </div>
                </div>

                <a href="{{ route('leaves.index') }}" class="btn btn-secondary btn-sm mt-5 w-full">
                    Leave history <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                </a>
            </section>
        </div>

        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Recent attendance</h2>
                        <p class="card-subtitle">Your last five recorded days</p>
                    </div>
                    <a href="{{ route('attendance.index') }}" class="text-[11px] font-medium text-accent hover:text-accent-hover">View all</a>
                </div>

                @forelse ($recentAttendance as $record)
                    <div class="flex items-center gap-3 border-b border-line/70 px-5 py-3 last:border-0">
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-line bg-surface-2 text-faint">
                            <x-icon name="calendar" class="h-3.5 w-3.5" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-ink">{{ $record->date->format('D, M j') }}</p>
                            <p class="mt-0.5 text-[11px] text-muted">
                                {{ $record->check_in ? substr($record->check_in, 0, 5) : '—' }}
                                to {{ $record->check_out ? substr($record->check_out, 0, 5) : '—' }}
                            </p>
                        </div>
                        <span class="text-[11px] text-muted">{{ $record->worked_hours ? $record->worked_hours.' h' : '' }}</span>
                        <x-badge :variant="$record->status->badge()">{{ $record->status->label() }}</x-badge>
                    </div>
                @empty
                    <div class="empty-state py-10">
                        <span class="empty-state-icon"><x-icon name="calendar-check" class="h-5 w-5" /></span>
                        <p class="text-sm font-medium text-ink">No attendance recorded</p>
                        <p class="mt-1 text-xs text-muted">Your recorded days will appear here.</p>
                    </div>
                @endforelse
            </section>

            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Recent leave requests</h2>
                        <p class="card-subtitle">Your latest submissions and decisions</p>
                    </div>
                    <a href="{{ route('leaves.index') }}" class="text-[11px] font-medium text-accent hover:text-accent-hover">View all</a>
                </div>

                @forelse ($recentLeaves as $leave)
                    <a href="{{ route('leaves.show', $leave) }}" class="flex items-center gap-3 border-b border-line/70 px-5 py-3 transition-colors last:border-0 hover:bg-surface-2/60">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-ink">{{ $leave->leave_type->label() }}</p>
                            <p class="mt-0.5 text-[11px] text-muted">
                                {{ $leave->start_date->format('M j') }} – {{ $leave->end_date->format('M j, Y') }}
                                · {{ $leave->days_requested }} {{ \Illuminate\Support\Str::plural('day', $leave->days_requested) }}
                            </p>
                        </div>
                        <x-badge :variant="$leave->status->badge()">{{ $leave->status->label() }}</x-badge>
                    </a>
                @empty
                    <div class="empty-state py-10">
                        <span class="empty-state-icon"><x-icon name="calendar-days" class="h-5 w-5" /></span>
                        <p class="text-sm font-medium text-ink">No leave requests yet</p>
                        <p class="mt-1 text-xs text-muted">Submit a request when you need time away.</p>
                        <a href="{{ route('leaves.create') }}" class="btn btn-secondary btn-sm mt-4">
                            <x-icon name="plus" class="h-3.5 w-3.5" /> Request leave
                        </a>
                    </div>
                @endforelse
            </section>
        </div>
    @endif
@endsection
