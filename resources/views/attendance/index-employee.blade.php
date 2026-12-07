@extends('layouts.app')

@section('title', 'Attendance')

@section('content')
    <x-page-header title="My attendance" description="Your recorded attendance and monthly summary." />

    @if (! $employee)
        <div class="card">
            <div class="empty-state py-16">
                <span class="empty-state-icon"><x-icon name="calendar-check" class="h-5 w-5" /></span>
                <p class="text-sm font-medium text-ink">Your employee profile isn't linked yet</p>
                <p class="mt-1 max-w-sm text-xs text-muted">Contact your HR team so your attendance can be recorded.</p>
            </div>
        </div>
    @else
        <div class="card mb-4">
            <form method="GET" action="{{ route('attendance.index') }}" class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
                <div class="flex items-center gap-2">
                    <label for="month" class="text-xs font-medium whitespace-nowrap text-muted">Month</label>
                    <input id="month" type="month" name="month" value="{{ $month }}" class="input w-auto py-2">
                </div>

                <button type="submit" class="btn btn-secondary py-2 sm:ml-auto">
                    <x-icon name="filter" class="h-3.5 w-3.5" /> View month
                </button>

                @if ($month !== now()->format('Y-m'))
                    <a href="{{ route('attendance.index') }}" class="btn btn-ghost py-2">This month</a>
                @endif
            </form>
        </div>

        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <div class="card p-4">
                <p class="text-[10px] font-semibold tracking-wide text-faint uppercase">Days present</p>
                <p class="mt-2 text-xl font-semibold text-ink">{{ $summary['present'] }}</p>
            </div>
            <div class="card p-4">
                <p class="text-[10px] font-semibold tracking-wide text-faint uppercase">Late arrivals</p>
                <p class="mt-2 text-xl font-semibold text-ink">{{ $summary['late'] }}</p>
            </div>
            <div class="card p-4">
                <p class="text-[10px] font-semibold tracking-wide text-faint uppercase">Absent days</p>
                <p class="mt-2 text-xl font-semibold text-ink">{{ $summary['absent'] }}</p>
            </div>
            <div class="card p-4">
                <p class="text-[10px] font-semibold tracking-wide text-faint uppercase">Hours logged</p>
                <p class="mt-2 text-xl font-semibold text-ink">{{ $summary['hours'] }}</p>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header">
                <div>
                    <h2 class="card-title">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->format('F Y') }}</h2>
                    <p class="card-subtitle">{{ $records->total() }} {{ \Illuminate\Support\Str::plural('day', $records->total()) }} recorded</p>
                </div>
                <span class="badge badge-neutral">{{ $employee->employee_number }}</span>
            </div>

            @if ($records->isEmpty())
                <div class="empty-state py-14">
                    <span class="empty-state-icon"><x-icon name="calendar" class="h-5 w-5" /></span>
                    <p class="text-sm font-medium text-ink">No attendance this month</p>
                    <p class="mt-1 max-w-sm text-xs text-muted">There are no attendance records for the selected month.</p>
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
                                <th class="hidden md:table-cell">Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($records as $record)
                                <tr>
                                    <td class="text-xs whitespace-nowrap text-ink">{{ $record->date->format('D, M j, Y') }}</td>
                                    <td class="text-xs text-muted">{{ $record->check_in ? substr($record->check_in, 0, 5) : '—' }}</td>
                                    <td class="text-xs text-muted">{{ $record->check_out ? substr($record->check_out, 0, 5) : '—' }}</td>
                                    <td class="text-xs text-muted">{{ $record->worked_hours ? $record->worked_hours.' h' : '—' }}</td>
                                    <td><x-badge :variant="$record->status->badge()">{{ $record->status->label() }}</x-badge></td>
                                    <td class="hidden md:table-cell"><span class="text-xs text-muted">{{ $record->notes ?? '—' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <x-pagination :paginator="$records" />
            @endif
        </div>
    @endif
@endsection
