@extends('layouts.app')

@section('title', $employee->full_name)

@section('content')
    @php
        $genderLabels = [
            'male' => 'Male',
            'female' => 'Female',
            'non_binary' => 'Non-binary',
            'prefer_not_to_say' => 'Prefer not to say',
        ];
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        @can('viewAny', \App\Models\Employee::class)
            <a href="{{ route('employees.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted transition-colors hover:text-ink">
                <x-icon name="arrow-left" class="h-3.5 w-3.5" /> Back to directory
            </a>
        @endcan

        <div class="flex items-center gap-2">
            @can('update', $employee)
                <a href="{{ route('employees.edit', $employee) }}" class="btn btn-secondary">
                    <x-icon name="pencil" class="h-4 w-4" /> Edit employee
                </a>
            @endcan

            @can('delete', $employee)
                <form
                    method="POST"
                    action="{{ route('employees.destroy', $employee) }}"
                    data-employee-name="{{ $employee->full_name }}"
                    @submit.prevent="$store.confirmDialog.ask($el, {
                        title: 'Delete employee?',
                        message: 'This will permanently remove ' + $el.dataset.employeeName + ' and their attendance and leave records.',
                        confirmLabel: 'Delete employee',
                    })"
                >
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-secondary text-danger hover:bg-danger-soft">
                        <x-icon name="trash" class="h-4 w-4" /> Delete
                    </button>
                </form>
            @endcan
        </div>
    </div>

    <section class="card p-5 sm:p-6">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
            <x-avatar :name="$employee->full_name" :src="$employee->photo_url ?: null" size="xl" class="ring-2 ring-surface" />

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-semibold tracking-tight text-ink">{{ $employee->full_name }}</h2>
                    <x-badge :variant="$employee->employment_status->badge()">{{ $employee->employment_status->label() }}</x-badge>
                </div>

                <p class="mt-1 text-sm text-muted">
                    {{ $employee->job_title }}
                    @if ($employee->department)
                        · <a href="{{ route('departments.show', $employee->department) }}" class="font-medium text-ink hover:underline">{{ $employee->department->name }}</a>
                    @endif
                </p>

                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11px] text-faint">
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="hash" class="h-3.5 w-3.5" /> {{ $employee->employee_number }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="mail" class="h-3.5 w-3.5" /> {{ $employee->email }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="calendar" class="h-3.5 w-3.5" /> Joined {{ $employee->joining_date->format('M j, Y') }}
                    </span>
                </div>
            </div>

            <div class="shrink-0 rounded-lg border border-line bg-surface-2/60 px-4 py-3 text-center">
                <p class="text-[10px] font-medium tracking-wide text-faint uppercase">Tenure</p>
                <p class="mt-1 text-sm font-semibold text-ink">{{ $tenure }}</p>
            </div>
        </div>
    </section>

    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card p-4">
            <div class="flex items-center gap-2 text-faint">
                <x-icon name="calendar-check" class="h-4 w-4" />
                <p class="text-[11px] font-medium">Attendance this month</p>
            </div>
            <p class="mt-2 text-xl font-semibold text-ink">{{ $attendanceThisMonth }}</p>
            <p class="mt-0.5 text-[11px] text-faint">days recorded</p>
        </div>

        <div class="card p-4">
            <div class="flex items-center gap-2 text-faint">
                <x-icon name="check-circle" class="h-4 w-4" />
                <p class="text-[11px] font-medium">Days present</p>
            </div>
            <p class="mt-2 text-xl font-semibold text-ink">{{ $presentThisMonth }}</p>
            <p class="mt-0.5 text-[11px] text-faint">this month</p>
        </div>

        <div class="card p-4">
            <div class="flex items-center gap-2 text-faint">
                <x-icon name="calendar-days" class="h-4 w-4" />
                <p class="text-[11px] font-medium">Approved leave</p>
            </div>
            <p class="mt-2 text-xl font-semibold text-ink">{{ $approvedLeaveDays }}</p>
            <p class="mt-0.5 text-[11px] text-faint">days in total</p>
        </div>

        <div class="card p-4">
            <div class="flex items-center gap-2 text-faint">
                <x-icon name="clock" class="h-4 w-4" />
                <p class="text-[11px] font-medium">Pending requests</p>
            </div>
            <p class="mt-2 text-xl font-semibold text-ink">{{ $pendingLeaves }}</p>
            <p class="mt-0.5 text-[11px] text-faint">awaiting review</p>
        </div>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Contact information</h2>
                <x-icon name="phone" class="h-4 w-4 text-faint" />
            </div>

            <dl class="divide-y divide-line/70">
                <div class="flex items-start gap-3 px-5 py-3.5">
                    <span class="mt-0.5 text-faint"><x-icon name="mail" class="h-4 w-4" /></span>
                    <div class="min-w-0">
                        <dt class="text-[10px] font-medium tracking-wide text-faint uppercase">Email</dt>
                        <dd class="mt-0.5 truncate text-xs text-ink">{{ $employee->email }}</dd>
                    </div>
                </div>
                <div class="flex items-start gap-3 px-5 py-3.5">
                    <span class="mt-0.5 text-faint"><x-icon name="phone" class="h-4 w-4" /></span>
                    <div class="min-w-0">
                        <dt class="text-[10px] font-medium tracking-wide text-faint uppercase">Phone</dt>
                        <dd class="mt-0.5 text-xs text-ink">{{ $employee->phone ?? 'Not provided' }}</dd>
                    </div>
                </div>
                <div class="flex items-start gap-3 px-5 py-3.5">
                    <span class="mt-0.5 text-faint"><x-icon name="calendar" class="h-4 w-4" /></span>
                    <div class="min-w-0">
                        <dt class="text-[10px] font-medium tracking-wide text-faint uppercase">Date of birth</dt>
                        <dd class="mt-0.5 text-xs text-ink">{{ $employee->date_of_birth?->format('F j, Y') ?? 'Not provided' }}</dd>
                    </div>
                </div>
                <div class="flex items-start gap-3 px-5 py-3.5">
                    <span class="mt-0.5 text-faint"><x-icon name="user" class="h-4 w-4" /></span>
                    <div class="min-w-0">
                        <dt class="text-[10px] font-medium tracking-wide text-faint uppercase">Gender</dt>
                        <dd class="mt-0.5 text-xs text-ink">{{ $genderLabels[$employee->gender] ?? 'Not specified' }}</dd>
                    </div>
                </div>
                <div class="flex items-start gap-3 px-5 py-3.5">
                    <span class="mt-0.5 text-faint"><x-icon name="map-pin" class="h-4 w-4" /></span>
                    <div class="min-w-0">
                        <dt class="text-[10px] font-medium tracking-wide text-faint uppercase">Address</dt>
                        <dd class="mt-0.5 text-xs leading-5 text-ink">{{ $employee->address ?? 'Not provided' }}</dd>
                    </div>
                </div>
            </dl>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Employment details</h2>
                <x-icon name="briefcase" class="h-4 w-4 text-faint" />
            </div>

            <dl class="divide-y divide-line/70">
                <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                    <dt class="text-xs text-muted">Employee ID</dt>
                    <dd class="text-xs font-medium text-ink">{{ $employee->employee_number }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                    <dt class="text-xs text-muted">Department</dt>
                    <dd class="text-xs font-medium text-ink">
                        @if ($employee->department)
                            <a href="{{ route('departments.show', $employee->department) }}" class="hover:underline">{{ $employee->department->name }}</a>
                        @else
                            Unassigned
                        @endif
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                    <dt class="text-xs text-muted">Job title</dt>
                    <dd class="text-xs font-medium text-ink">{{ $employee->job_title }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                    <dt class="text-xs text-muted">Joining date</dt>
                    <dd class="text-xs font-medium text-ink">{{ $employee->joining_date->format('F j, Y') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                    <dt class="text-xs text-muted">Emergency contact</dt>
                    <dd class="max-w-[60%] truncate text-right text-xs font-medium text-ink">{{ $employee->emergency_contact ?? 'Not provided' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                    <dt class="text-xs text-muted">Login account</dt>
                    <dd>
                        <x-badge :variant="$employee->user_id ? 'success' : 'neutral'">{{ $employee->user_id ? 'Linked' : 'Not linked' }}</x-badge>
                    </dd>
                </div>
            </dl>
        </section>
    </div>

    <div class="mt-4 grid gap-4 xl:grid-cols-2">
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Recent attendance</h2>
                    <p class="card-subtitle">Last six recorded days</p>
                </div>
                <a href="{{ route('attendance.index', ['q' => $employee->employee_number]) }}" class="text-[11px] font-medium text-accent hover:text-accent-hover">View attendance</a>
            </div>

            @if ($recentAttendance->isEmpty())
                <div class="empty-state py-10">
                    <span class="empty-state-icon"><x-icon name="calendar-check" class="h-5 w-5" /></span>
                    <p class="text-sm font-medium text-ink">No attendance yet</p>
                    <p class="mt-1 text-xs text-muted">Attendance records will appear here.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Check in</th>
                                <th>Check out</th>
                                <th>Hours</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentAttendance as $record)
                                <tr>
                                    <td class="text-xs whitespace-nowrap text-ink">{{ $record->date->format('D, M j') }}</td>
                                    <td class="text-xs text-muted">{{ $record->check_in ? substr($record->check_in, 0, 5) : '—' }}</td>
                                    <td class="text-xs text-muted">{{ $record->check_out ? substr($record->check_out, 0, 5) : '—' }}</td>
                                    <td class="text-xs text-muted">{{ $record->worked_hours ? $record->worked_hours.' h' : '—' }}</td>
                                    <td><x-badge :variant="$record->status->badge()">{{ $record->status->label() }}</x-badge></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Leave history</h2>
                    <p class="card-subtitle">Latest requests and outcomes</p>
                </div>
                <a href="{{ route('leaves.index') }}" class="text-[11px] font-medium text-accent hover:text-accent-hover">View leave</a>
            </div>

            @if ($recentLeaves->isEmpty())
                <div class="empty-state py-10">
                    <span class="empty-state-icon"><x-icon name="calendar-days" class="h-5 w-5" /></span>
                    <p class="text-sm font-medium text-ink">No leave requests</p>
                    <p class="mt-1 text-xs text-muted">Leave history will appear here.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Dates</th>
                                <th>Days</th>
                                <th>Status</th>
                                <th class="text-right">View</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentLeaves as $leave)
                                <tr>
                                    <td class="text-xs whitespace-nowrap text-ink">{{ $leave->leave_type->label() }}</td>
                                    <td class="text-xs whitespace-nowrap text-muted">{{ $leave->start_date->format('M j') }} – {{ $leave->end_date->format('M j') }}</td>
                                    <td class="text-xs text-muted">{{ $leave->days_requested }}</td>
                                    <td><x-badge :variant="$leave->status->badge()">{{ $leave->status->label() }}</x-badge></td>
                                    <td class="text-right">
                                        <a href="{{ route('leaves.show', $leave) }}" class="icon-btn" title="View leave request" aria-label="View leave request">
                                            <x-icon name="chevron-right" class="h-4 w-4" />
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
