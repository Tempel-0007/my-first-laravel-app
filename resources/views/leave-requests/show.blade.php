@extends('layouts.app')

@section('title', 'Leave request')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('leaves.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted transition-colors hover:text-ink">
            <x-icon name="arrow-left" class="h-3.5 w-3.5" /> Back to leave
        </a>

        <div class="flex items-center gap-2">
            @can('review', $leave)
                <form method="POST" action="{{ route('leaves.approve', $leave) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <x-icon name="check" class="h-4 w-4" /> Approve request
                    </button>
                </form>
                <form
                    method="POST"
                    action="{{ route('leaves.reject', $leave) }}"
                    @submit.prevent="$store.confirmDialog.ask($el, {
                        title: 'Reject leave request?',
                        message: 'This request will be marked as rejected.',
                        confirmLabel: 'Reject request',
                    })"
                >
                    @csrf
                    <button type="submit" class="btn btn-secondary text-danger hover:bg-danger-soft">
                        <x-icon name="x" class="h-4 w-4" /> Reject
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
                    <button type="submit" class="btn btn-secondary text-danger hover:bg-danger-soft">
                        <x-icon name="trash" class="h-4 w-4" /> Withdraw
                    </button>
                </form>
            @endcan
        </div>
    </div>

    <section class="card p-5 sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-semibold tracking-tight text-ink">{{ $leave->leave_type->label() }}</h2>
                    <x-badge :variant="$leave->status->badge()">{{ $leave->status->label() }}</x-badge>
                </div>

                <p class="mt-1.5 text-sm text-muted">
                    {{ $leave->start_date->format('l, M j, Y') }} – {{ $leave->end_date->format('l, M j, Y') }}
                </p>

                <p class="mt-2 text-[11px] text-faint">
                    Requested by
                    <a href="{{ route('employees.show', $leave->employee) }}" class="font-medium text-ink hover:underline">{{ $leave->employee->full_name }}</a>
                    on {{ $leave->created_at->format('M j, Y \a\t H:i') }}
                </p>
            </div>

            <div class="flex shrink-0 gap-3">
                <div class="rounded-lg border border-line bg-surface-2/60 px-4 py-3 text-center">
                    <p class="text-lg leading-none font-semibold text-ink">{{ $leave->days_requested }}</p>
                    <p class="mt-1 text-[10px] tracking-wide text-faint uppercase">{{ \Illuminate\Support\Str::plural('Day', $leave->days_requested) }}</p>
                </div>
            </div>
        </div>
    </section>

    <div class="mt-4 grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="space-y-4">
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Request details</h2>
                    <x-icon name="calendar-days" class="h-4 w-4 text-faint" />
                </div>

                <dl class="divide-y divide-line/70">
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                        <dt class="text-xs text-muted">Leave type</dt>
                        <dd class="text-xs font-medium text-ink">{{ $leave->leave_type->label() }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                        <dt class="text-xs text-muted">Start date</dt>
                        <dd class="text-xs font-medium text-ink">{{ $leave->start_date->format('F j, Y') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                        <dt class="text-xs text-muted">End date</dt>
                        <dd class="text-xs font-medium text-ink">{{ $leave->end_date->format('F j, Y') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                        <dt class="text-xs text-muted">Total days</dt>
                        <dd class="text-xs font-medium text-ink">{{ $leave->days_requested }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                        <dt class="text-xs text-muted">Status</dt>
                        <dd><x-badge :variant="$leave->status->badge()">{{ $leave->status->label() }}</x-badge></dd>
                    </div>
                    <div class="px-5 py-3.5">
                        <dt class="text-xs text-muted">Reason</dt>
                        <dd class="mt-1.5 text-xs leading-5 whitespace-pre-line text-ink">{{ $leave->reason }}</dd>
                    </div>
                </dl>
            </section>

            @if ($leave->review_note || $leave->reviewed_at)
                <section class="card">
                    <div class="card-header">
                        <h2 class="card-title">Review</h2>
                        <x-icon name="shield" class="h-4 w-4 text-faint" />
                    </div>

                    <dl class="divide-y divide-line/70">
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-xs text-muted">Reviewed by</dt>
                            <dd class="text-xs font-medium text-ink">{{ $leave->reviewer?->name ?? 'Not reviewed' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-xs text-muted">Reviewed at</dt>
                            <dd class="text-xs font-medium text-ink">{{ $leave->reviewed_at?->format('M j, Y \a\t H:i') ?? '—' }}</dd>
                        </div>
                        @if ($leave->review_note)
                            <div class="px-5 py-3.5">
                                <dt class="text-xs text-muted">Note</dt>
                                <dd class="mt-1.5 text-xs leading-5 whitespace-pre-line text-ink">{{ $leave->review_note }}</dd>
                            </div>
                        @endif
                    </dl>
                </section>
            @endif
        </div>

        <div class="space-y-4">
            <section class="card p-5">
                <h2 class="section-title">Employee</h2>

                <div class="mt-3 flex items-center gap-3">
                    <x-avatar :name="$leave->employee->full_name" :src="$leave->employee->photo_url ?: null" size="lg" />
                    <div class="min-w-0">
                        <p class="truncate text-xs font-semibold text-ink">{{ $leave->employee->full_name }}</p>
                        <p class="truncate text-[11px] text-muted">{{ $leave->employee->job_title }}</p>
                        <p class="mt-0.5 text-[10px] text-faint">{{ $leave->employee->department?->name ?? 'Unassigned' }}</p>
                    </div>
                </div>

                <div class="mt-4 space-y-2 border-t border-line pt-4 text-[11px]">
                    <div class="flex justify-between gap-3">
                        <span class="text-muted">Employee ID</span>
                        <span class="font-medium text-ink">{{ $leave->employee->employee_number }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-muted">Email</span>
                        <span class="max-w-[60%] truncate font-medium text-ink">{{ $leave->employee->email }}</span>
                    </div>
                </div>

                <a href="{{ route('employees.show', $leave->employee) }}" class="btn btn-secondary btn-sm mt-4 w-full">
                    View employee profile <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                </a>
            </section>

            <section class="card p-5">
                <h2 class="section-title">Timeline</h2>

                <ol class="mt-4 space-y-4">
                    <li class="flex gap-3">
                        <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-accent"></span>
                        <div>
                            <p class="text-xs font-medium text-ink">Request submitted</p>
                            <p class="mt-0.5 text-[11px] text-faint">{{ $leave->created_at->format('M j, Y \a\t H:i') }}</p>
                        </div>
                    </li>

                    <li class="flex gap-3">
                        <span class="mt-1 h-2 w-2 shrink-0 rounded-full {{ $leave->reviewed_at ? 'bg-accent' : 'bg-line-strong' }}"></span>
                        <div>
                            <p class="text-xs font-medium {{ $leave->reviewed_at ? 'text-ink' : 'text-muted' }}">Reviewed</p>
                            <p class="mt-0.5 text-[11px] text-faint">
                                {{ $leave->reviewed_at ? $leave->reviewed_at->format('M j, Y \a\t H:i') : 'Awaiting review' }}
                            </p>
                        </div>
                    </li>

                    <li class="flex gap-3">
                        <span class="mt-1 h-2 w-2 shrink-0 rounded-full {{ $leave->isPending() ? 'bg-line-strong' : ($leave->status === \App\Enums\LeaveStatus::Approved ? 'bg-success' : 'bg-danger') }}"></span>
                        <div>
                            <p class="text-xs font-medium {{ $leave->isPending() ? 'text-muted' : 'text-ink' }}">Decision</p>
                            <p class="mt-0.5 text-[11px] text-faint">
                                {{ $leave->isPending() ? 'Pending' : $leave->status->label() }}
                            </p>
                        </div>
                    </li>
                </ol>
            </section>
        </div>
    </div>
@endsection
