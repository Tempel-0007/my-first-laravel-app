@extends('layouts.app')

@section('title', 'Attendance')

@section('content')
    @php
        $statusCards = [
            ['label' => 'Present', 'status' => \App\Enums\AttendanceStatus::Present, 'variant' => 'success'],
            ['label' => 'Late', 'status' => \App\Enums\AttendanceStatus::Late, 'variant' => 'warning'],
            ['label' => 'Half day', 'status' => \App\Enums\AttendanceStatus::HalfDay, 'variant' => 'warning'],
            ['label' => 'Absent', 'status' => \App\Enums\AttendanceStatus::Absent, 'variant' => 'danger'],
            ['label' => 'On leave', 'status' => \App\Enums\AttendanceStatus::OnLeave, 'variant' => 'info'],
        ];
    @endphp

    <x-page-header title="Attendance" description="Daily attendance across your organisation.">
        <x-slot:actions>
            <a href="{{ route('reports.index', ['month' => $date->format('Y-m')]) }}" class="btn btn-secondary">
                <x-icon name="bar-chart" class="h-4 w-4" /> Monthly report
            </a>
            <a href="{{ route('attendance.create') }}" class="btn btn-primary">
                <x-icon name="plus" class="h-4 w-4" /> Record attendance
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-4">
        <form method="GET" action="{{ route('attendance.index') }}" class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
            <div class="flex items-center gap-2">
                <label for="date" class="text-xs font-medium whitespace-nowrap text-muted">Date</label>
                <input
                    id="date"
                    type="date"
                    name="date"
                    value="{{ $date->toDateString() }}"
                    max="{{ today()->toDateString() }}"
                    class="input w-auto py-2"
                >
            </div>

            <div class="relative flex-1 sm:max-w-xs">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-faint">
                    <x-icon name="search" class="h-4 w-4" />
                </span>
                <input
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Search employee…"
                    class="input py-2 pr-3 pl-9"
                    aria-label="Search employee"
                >
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="btn btn-secondary py-2">
                    <x-icon name="filter" class="h-3.5 w-3.5" /> Apply
                </button>
                @if (request()->filled('q') || ! $date->isToday())
                    <a href="{{ route('attendance.index') }}" class="btn btn-ghost py-2">Today</a>
                @endif
            </div>

            <p class="text-[11px] text-faint sm:ml-auto">{{ $date->format('l, F j, Y') }}</p>
        </form>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
        @foreach ($statusCards as $card)
            <div class="card p-4">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[10px] font-semibold tracking-wide text-faint uppercase">{{ $card['label'] }}</p>
                    <span class="h-1.5 w-1.5 rounded-full {{ match ($card['variant']) {
                        'success' => 'bg-success',
                        'warning' => 'bg-warning',
                        'danger' => 'bg-danger',
                        'info' => 'bg-info',
                        default => 'bg-muted',
                    } }}"></span>
                </div>
                <p class="mt-2 text-xl font-semibold text-ink">{{ $counts[$card['status']->value] ?? 0 }}</p>
            </div>
        @endforeach

        <div class="card p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[10px] font-semibold tracking-wide text-faint uppercase">Not recorded</p>
                <span class="h-1.5 w-1.5 rounded-full bg-line-strong"></span>
            </div>
            <p class="mt-2 text-xl font-semibold text-ink">{{ $notRecorded }}</p>
        </div>
    </div>

    <div class="card mt-4">
        <div class="flex flex-col gap-2 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="card-title">Attendance records</h2>
                <p class="card-subtitle">{{ $records->total() }} {{ \Illuminate\Support\Str::plural('record', $records->total()) }} on {{ $date->format('M j, Y') }}</p>
            </div>
        </div>

        @if ($records->isEmpty())
            <div class="empty-state py-14">
                <span class="empty-state-icon"><x-icon name="calendar-check" class="h-5 w-5" /></span>
                <p class="text-sm font-medium text-ink">No attendance recorded for this day</p>
                <p class="mt-1 max-w-sm text-xs text-muted">
                    {{ request('q') ? 'No matches for your search on this date.' : 'Record attendance for your employees to build daily and monthly reports.' }}
                </p>
                <a href="{{ route('attendance.create') }}" class="btn btn-primary btn-sm mt-4">
                    <x-icon name="plus" class="h-3.5 w-3.5" /> Record attendance
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Date</th>
                            <th>Check in</th>
                            <th>Check out</th>
                            <th>Hours</th>
                            <th>Status</th>
                            <th class="hidden lg:table-cell">Notes</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($records as $record)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <x-avatar :name="$record->employee->full_name" :src="$record->employee->photo_url ?: null" size="sm" />
                                        <div class="min-w-0">
                                            <a href="{{ route('employees.show', $record->employee) }}" class="block truncate text-xs font-semibold text-ink hover:underline">
                                                {{ $record->employee->full_name }}
                                            </a>
                                            <p class="text-[11px] text-faint">
                                                {{ $record->employee->employee_number }}@if ($record->employee->department) · {{ $record->employee->department->name }}@endif
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-xs whitespace-nowrap text-muted">{{ $record->date->format('M j, Y') }}</td>
                                <td class="text-xs text-muted">{{ $record->check_in ? substr($record->check_in, 0, 5) : '—' }}</td>
                                <td class="text-xs text-muted">{{ $record->check_out ? substr($record->check_out, 0, 5) : '—' }}</td>
                                <td class="text-xs text-muted">{{ $record->worked_hours ? $record->worked_hours.' h' : '—' }}</td>
                                <td><x-badge :variant="$record->status->badge()">{{ $record->status->label() }}</x-badge></td>
                                <td class="hidden max-w-[16rem] truncate lg:table-cell">
                                    <span class="text-xs text-muted">{{ $record->notes ?? '—' }}</span>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-0.5">
                                        <a href="{{ route('attendance.edit', $record) }}" class="icon-btn" title="Edit record" aria-label="Edit attendance record">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                        <form
                                            method="POST"
                                            action="{{ route('attendance.destroy', $record) }}"
                                            data-record-label="{{ $record->employee->full_name }} on {{ $record->date->format('M j, Y') }}"
                                            @submit.prevent="$store.confirmDialog.ask($el, {
                                                title: 'Delete attendance record?',
                                                message: 'This will remove the attendance record for ' + $el.dataset.recordLabel + '.',
                                                confirmLabel: 'Delete record',
                                            })"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="icon-btn hover:bg-danger-soft hover:text-danger" title="Delete record" aria-label="Delete attendance record">
                                                <x-icon name="trash" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-pagination :paginator="$records" />
        @endif
    </div>
@endsection
