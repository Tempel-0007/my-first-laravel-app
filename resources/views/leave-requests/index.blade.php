@extends('layouts.app')

@section('title', 'Leave management')

@section('content')
    @php
        $user = auth()->user();
        $total = $counts->sum();
        $tabs = [
            ['label' => 'All requests', 'value' => null, 'count' => $total],
            ['label' => 'Pending', 'value' => 'pending', 'count' => $counts['pending'] ?? 0],
            ['label' => 'Approved', 'value' => 'approved', 'count' => $counts['approved'] ?? 0],
            ['label' => 'Rejected', 'value' => 'rejected', 'count' => $counts['rejected'] ?? 0],
        ];
    @endphp

    <x-page-header
        title="Leave management"
        :description="$user->isHr() ? 'Review, approve and track leave across your organisation.' : 'Your leave requests and their status.'"
    >
        <x-slot:actions>
            @can('create', \App\Models\LeaveRequest::class)
                <a href="{{ route('leaves.create') }}" class="btn btn-primary">
                    <x-icon name="plus" class="h-4 w-4" /> Request leave
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap gap-1 rounded-lg border border-line bg-surface p-1">
            @foreach ($tabs as $tab)
                <a
                    href="{{ route('leaves.index', array_filter(['status' => $tab['value'], 'q' => request('q')])) }}"
                    class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium transition-colors {{ $status === $tab['value'] ? 'bg-surface-2 text-ink shadow-xs' : 'text-muted hover:text-ink' }}"
                >
                    {{ $tab['label'] }}
                    <span class="rounded-full px-1.5 text-[10px] {{ $status === $tab['value'] ? 'bg-surface text-muted' : 'text-faint' }}">{{ $tab['count'] }}</span>
                </a>
            @endforeach
        </div>

        @if ($user->isHr())
            <form method="GET" action="{{ route('leaves.index') }}" class="relative w-full lg:w-64">
                @if ($status)
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-faint">
                    <x-icon name="search" class="h-4 w-4" />
                </span>
                <input
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Search employee…"
                    class="input py-2 pr-3 pl-9"
                    aria-label="Search leave requests by employee"
                >
            </form>
        @endif
    </div>

    <div class="card">
        @if ($leaves->isEmpty())
            <div class="empty-state py-16">
                <span class="empty-state-icon"><x-icon name="calendar-days" class="h-5 w-5" /></span>
                <p class="text-sm font-medium text-ink">
                    {{ $status ? 'No '.$status.' requests' : 'No leave requests yet' }}
                </p>
                <p class="mt-1 max-w-sm text-xs text-muted">
                    {{ $user->isHr() ? 'Leave requests submitted by your team will appear here.' : 'When you request time off, it will show up here with its approval status.' }}
                </p>
                @can('create', \App\Models\LeaveRequest::class)
                    <a href="{{ route('leaves.create') }}" class="btn btn-primary btn-sm mt-4">
                        <x-icon name="plus" class="h-3.5 w-3.5" /> Request leave
                    </a>
                @endcan
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            @if ($user->isHr())
                                <th>Employee</th>
                            @endif
                            <th>Leave type</th>
                            <th>Dates</th>
                            <th>Days</th>
                            <th class="hidden xl:table-cell">Reason</th>
                            <th>Status</th>
                            <th class="hidden lg:table-cell">Submitted</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($leaves as $leave)
                            <tr>
                                @if ($user->isHr())
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <x-avatar :name="$leave->employee->full_name" :src="$leave->employee->photo_url ?: null" size="sm" />
                                            <div class="min-w-0">
                                                <a href="{{ route('employees.show', $leave->employee) }}" class="block truncate text-xs font-semibold text-ink hover:underline">
                                                    {{ $leave->employee->full_name }}
                                                </a>
                                                <p class="text-[11px] text-faint">{{ $leave->employee->department?->name ?? 'Unassigned' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                @endif
                                <td class="text-xs whitespace-nowrap text-ink">{{ $leave->leave_type->label() }}</td>
                                <td class="text-xs whitespace-nowrap text-muted">
                                    {{ $leave->start_date->format('M j') }} – {{ $leave->end_date->format('M j, Y') }}
                                </td>
                                <td class="text-xs text-muted">{{ $leave->days_requested }}</td>
                                <td class="hidden max-w-[16rem] xl:table-cell">
                                    <p class="truncate text-xs text-muted" title="{{ $leave->reason }}">{{ $leave->reason }}</p>
                                </td>
                                <td><x-badge :variant="$leave->status->badge()">{{ $leave->status->label() }}</x-badge></td>
                                <td class="hidden lg:table-cell">
                                    <span class="text-xs whitespace-nowrap text-muted">{{ $leave->created_at->format('M j, Y') }}</span>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-0.5">
                                        <a href="{{ route('leaves.show', $leave) }}" class="icon-btn" title="View request" aria-label="View leave request">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>

                                        @can('review', $leave)
                                            <form method="POST" action="{{ route('leaves.approve', $leave) }}">
                                                @csrf
                                                <button type="submit" class="icon-btn hover:bg-success-soft hover:text-success" title="Approve request" aria-label="Approve leave request">
                                                    <x-icon name="check" class="h-4 w-4" />
                                                </button>
                                            </form>
                                            <form
                                                method="POST"
                                                action="{{ route('leaves.reject', $leave) }}"
                                                data-employee-name="{{ $leave->employee->full_name }}"
                                                @submit.prevent="$store.confirmDialog.ask($el, {
                                                    title: 'Reject leave request?',
                                                    message: 'The request from ' + $el.dataset.employeeName + ' will be marked as rejected.',
                                                    confirmLabel: 'Reject request',
                                                })"
                                            >
                                                @csrf
                                                <button type="submit" class="icon-btn hover:bg-danger-soft hover:text-danger" title="Reject request" aria-label="Reject leave request">
                                                    <x-icon name="x" class="h-4 w-4" />
                                                </button>
                                            </form>
                                        @endcan

                                        @can('delete', $leave)
                                            <form
                                                method="POST"
                                                action="{{ route('leaves.destroy', $leave) }}"
                                                @submit.prevent="$store.confirmDialog.ask($el, {
                                                    title: 'Withdraw leave request?',
                                                    message: 'This pending request will be permanently withdrawn.',
                                                    confirmLabel: 'Withdraw request',
                                                })"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="icon-btn hover:bg-danger-soft hover:text-danger" title="Withdraw request" aria-label="Withdraw leave request">
                                                    <x-icon name="trash" class="h-4 w-4" />
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-pagination :paginator="$leaves" />
        @endif
    </div>
@endsection
