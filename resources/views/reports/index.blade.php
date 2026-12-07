@extends('layouts.app')

@section('title', 'Reports')

@section('content')
    <x-page-header title="Reports" description="Monthly attendance and leave insights across your organisation.">
        <x-slot:actions>
            <a href="{{ route('reports.attendance.export', ['month' => $month]) }}" class="btn btn-secondary">
                <x-icon name="download" class="h-4 w-4" /> Attendance CSV
            </a>
            <a href="{{ route('reports.leaves.export', ['month' => $month]) }}" class="btn btn-secondary">
                <x-icon name="download" class="h-4 w-4" /> Leave CSV
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-4">
        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
            <div class="flex items-center gap-2">
                <label for="month" class="text-xs font-medium whitespace-nowrap text-muted">Reporting month</label>
                <input id="month" type="month" name="month" value="{{ $month }}" class="input w-auto py-2">
            </div>

            <button type="submit" class="btn btn-secondary py-2">
                <x-icon name="filter" class="h-3.5 w-3.5" /> Apply
            </button>

            @if ($month !== now()->format('Y-m'))
                <a href="{{ route('reports.index') }}" class="btn btn-ghost py-2">This month</a>
            @endif

            <p class="text-[11px] text-faint sm:ml-auto">{{ $monthLabel }}</p>
        </form>
    </div>

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <div class="card p-4">
            <div class="flex items-center justify-between">
                <p class="text-[10px] font-semibold tracking-wide text-faint uppercase">Days recorded</p>
                <x-icon name="calendar-check" class="h-3.5 w-3.5 text-faint" />
            </div>
            <p class="mt-2 text-xl font-semibold text-ink">{{ number_format($summary['recorded']) }}</p>
            <p class="mt-0.5 text-[10px] text-faint">attendance entries</p>
        </div>

        <div class="card p-4">
            <div class="flex items-center justify-between">
                <p class="text-[10px] font-semibold tracking-wide text-faint uppercase">Hours logged</p>
                <x-icon name="timer" class="h-3.5 w-3.5 text-faint" />
            </div>
            <p class="mt-2 text-xl font-semibold text-ink">{{ number_format($summary['hours'], 1) }}</p>
            <p class="mt-0.5 text-[10px] text-faint">total working hours</p>
        </div>

        <div class="card p-4">
            <div class="flex items-center justify-between">
                <p class="text-[10px] font-semibold tracking-wide text-faint uppercase">Approved leave</p>
                <x-icon name="calendar-days" class="h-3.5 w-3.5 text-faint" />
            </div>
            <p class="mt-2 text-xl font-semibold text-ink">{{ number_format($summary['leaveDays']) }}</p>
            <p class="mt-0.5 text-[10px] text-faint">leave days taken</p>
        </div>

        <div class="card p-4">
            <div class="flex items-center justify-between">
                <p class="text-[10px] font-semibold tracking-wide text-faint uppercase">Pending leave</p>
                <x-icon name="clock" class="h-3.5 w-3.5 text-faint" />
            </div>
            <p class="mt-2 text-xl font-semibold text-ink">{{ number_format($summary['pending']) }}</p>
            <p class="mt-0.5 text-[10px] text-faint">awaiting decision</p>
        </div>
    </div>

    <section class="card mt-4">
        <div class="card-header">
            <div>
                <h2 class="card-title">Attendance summary</h2>
                <p class="card-subtitle">Per employee totals for {{ $monthLabel }}</p>
            </div>
            <x-icon name="users" class="h-4 w-4 text-faint" />
        </div>

        @if ($rows->isEmpty())
            <div class="empty-state py-14">
                <span class="empty-state-icon"><x-icon name="bar-chart" class="h-5 w-5" /></span>
                <p class="text-sm font-medium text-ink">No attendance data for {{ $monthLabel }}</p>
                <p class="mt-1 max-w-sm text-xs text-muted">Attendance records will feed this report once they're logged for the month.</p>
                <a href="{{ route('attendance.create') }}" class="btn btn-secondary btn-sm mt-4">
                    <x-icon name="plus" class="h-3.5 w-3.5" /> Record attendance
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th class="hidden md:table-cell">Department</th>
                            <th>Recorded</th>
                            <th>Present</th>
                            <th>Late</th>
                            <th class="hidden sm:table-cell">Half day</th>
                            <th>Absent</th>
                            <th class="hidden sm:table-cell">On leave</th>
                            <th>Hours</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <x-avatar :name="$row['employee']->full_name" :src="$row['employee']->photo_url ?: null" size="sm" />
                                        <div class="min-w-0">
                                            <a href="{{ route('employees.show', $row['employee']) }}" class="block truncate text-xs font-semibold text-ink hover:underline">
                                                {{ $row['employee']->full_name }}
                                            </a>
                                            <p class="text-[11px] text-faint">{{ $row['employee']->employee_number }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="hidden md:table-cell"><span class="text-xs text-muted">{{ $row['employee']->department?->name ?? 'Unassigned' }}</span></td>
                                <td class="text-xs font-medium text-ink">{{ $row['days_recorded'] }}</td>
                                <td class="text-xs text-muted">{{ $row['present'] }}</td>
                                <td class="text-xs text-muted">{{ $row['late'] }}</td>
                                <td class="hidden sm:table-cell text-xs text-muted">{{ $row['half_day'] }}</td>
                                <td class="text-xs text-muted">{{ $row['absent'] }}</td>
                                <td class="hidden sm:table-cell text-xs text-muted">{{ $row['on_leave'] }}</td>
                                <td class="text-xs whitespace-nowrap text-muted">{{ $row['hours'] }} h</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-pagination :paginator="$rows" />
        @endif
    </section>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Leave by status</h2>
                    <p class="card-subtitle">Requests starting in {{ $monthLabel }}</p>
                </div>
                <a href="{{ route('leaves.index') }}" class="text-[11px] font-medium text-accent hover:text-accent-hover">Manage leave</a>
            </div>

            <div class="grid grid-cols-3 gap-3 p-5">
                <div class="rounded-lg border border-line bg-surface-2/60 p-3 text-center">
                    <p class="text-lg font-semibold text-warning">{{ $leaveStatusCounts['pending'] }}</p>
                    <p class="mt-1 text-[10px] font-medium tracking-wide text-faint uppercase">Pending</p>
                </div>
                <div class="rounded-lg border border-line bg-surface-2/60 p-3 text-center">
                    <p class="text-lg font-semibold text-success">{{ $leaveStatusCounts['approved'] }}</p>
                    <p class="mt-1 text-[10px] font-medium tracking-wide text-faint uppercase">Approved</p>
                </div>
                <div class="rounded-lg border border-line bg-surface-2/60 p-3 text-center">
                    <p class="text-lg font-semibold text-danger">{{ $leaveStatusCounts['rejected'] }}</p>
                    <p class="mt-1 text-[10px] font-medium tracking-wide text-faint uppercase">Rejected</p>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Leave type breakdown</h2>
                    <p class="card-subtitle">Requests by category</p>
                </div>
                <x-icon name="calendar-days" class="h-4 w-4 text-faint" />
            </div>

            <div class="space-y-4 p-5">
                @forelse ($leaveByType as $type => $count)
                    <div>
                        <div class="flex items-center justify-between gap-3 text-xs">
                            <span class="truncate font-medium text-ink">{{ $type }}</span>
                            <span class="shrink-0 text-faint">{{ $count }}</span>
                        </div>
                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-surface-2">
                            <div class="h-full rounded-full bg-accent/80" style="width: {{ max(4, round($count / $leaveTypeMax * 100)) }}%"></div>
                        </div>
                    </div>
                @empty
                    <div class="empty-state py-8">
                        <span class="empty-state-icon"><x-icon name="calendar-days" class="h-5 w-5" /></span>
                        <p class="text-sm font-medium text-ink">No leave requests this month</p>
                        <p class="mt-1 text-xs text-muted">Leave data will appear here as requests are submitted.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
