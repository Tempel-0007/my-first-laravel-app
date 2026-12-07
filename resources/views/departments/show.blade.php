@extends('layouts.app')

@section('title', $department->name)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('departments.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted transition-colors hover:text-ink">
            <x-icon name="arrow-left" class="h-3.5 w-3.5" /> Back to departments
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('departments.edit', $department) }}" class="btn btn-secondary">
                <x-icon name="pencil" class="h-4 w-4" /> Edit department
            </a>

            @if ($department->employees_count > 0)
                <span class="btn btn-secondary cursor-not-allowed opacity-50" title="Reassign all employees before deleting">
                    <x-icon name="trash" class="h-4 w-4" /> Delete
                </span>
            @else
                <form
                    method="POST"
                    action="{{ route('departments.destroy', $department) }}"
                    data-department-name="{{ $department->name }}"
                    @submit.prevent="$store.confirmDialog.ask($el, {
                        title: 'Delete department?',
                        message: 'This will permanently delete ' + $el.dataset.departmentName + '.',
                        confirmLabel: 'Delete department',
                    })"
                >
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-secondary text-danger hover:bg-danger-soft">
                        <x-icon name="trash" class="h-4 w-4" /> Delete
                    </button>
                </form>
            @endif
        </div>
    </div>

    <section class="card p-5 sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-semibold tracking-tight text-ink">{{ $department->name }}</h2>
                    <span class="badge badge-neutral">{{ $department->code }}</span>
                </div>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">
                    {{ $department->description ?: 'No description has been added for this department yet.' }}
                </p>
            </div>

            <div class="flex shrink-0 gap-3">
                <div class="rounded-lg border border-line bg-surface-2/60 px-4 py-3 text-center">
                    <p class="text-lg leading-none font-semibold text-ink">{{ $department->employees_count }}</p>
                    <p class="mt-1 text-[10px] tracking-wide text-faint uppercase">Employees</p>
                </div>
                <div class="rounded-lg border border-line bg-surface-2/60 px-4 py-3 text-center">
                    <p class="text-lg leading-none font-semibold text-ink">{{ $department->active_employees_count }}</p>
                    <p class="mt-1 text-[10px] tracking-wide text-faint uppercase">Active</p>
                </div>
            </div>
        </div>

        @if ($department->employees_count > 0)
            <div class="mt-5 flex items-start gap-2.5 rounded-lg border border-line bg-surface-2/60 p-3 text-[11px] leading-5 text-muted">
                <x-icon name="info" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-faint" />
                This department can't be deleted while it has employees. Reassign them to another department first.
            </div>
        @endif
    </section>

    <div class="mt-4 card">
        <div class="flex flex-col gap-3 border-b border-line p-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="card-title">Employees in this department</h2>
                <p class="card-subtitle">{{ $department->employees_count }} total · {{ $department->active_employees_count }} active</p>
            </div>

            <form method="GET" action="{{ route('departments.show', $department) }}" class="relative w-full sm:w-64">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-faint">
                    <x-icon name="search" class="h-4 w-4" />
                </span>
                <input
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Search employees…"
                    class="input py-2 pr-3 pl-9"
                    aria-label="Search employees in this department"
                >
            </form>
        </div>

        @if ($employees->isEmpty())
            <div class="empty-state py-14">
                <span class="empty-state-icon"><x-icon name="users" class="h-5 w-5" /></span>
                <p class="text-sm font-medium text-ink">{{ request('q') ? 'No employees match your search' : 'No employees in this department' }}</p>
                <p class="mt-1 max-w-sm text-xs text-muted">
                    {{ request('q') ? 'Try a different term.' : 'Assign employees to this department from their profile or when adding a new employee.' }}
                </p>
                @if (request('q'))
                    <a href="{{ route('departments.show', $department) }}" class="btn btn-secondary btn-sm mt-4">Clear search</a>
                @else
                    <a href="{{ route('employees.create') }}" class="btn btn-primary btn-sm mt-4">
                        <x-icon name="plus" class="h-3.5 w-3.5" /> Add employee
                    </a>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th class="hidden sm:table-cell">Position</th>
                            <th class="hidden md:table-cell">Email</th>
                            <th>Status</th>
                            <th class="hidden lg:table-cell">Joined</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <x-avatar :name="$employee->full_name" :src="$employee->photo_url ?: null" size="sm" />
                                        <div class="min-w-0">
                                            <a href="{{ route('employees.show', $employee) }}" class="block truncate text-xs font-semibold text-ink hover:underline">
                                                {{ $employee->full_name }}
                                            </a>
                                            <p class="text-[11px] text-faint">{{ $employee->employee_number }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="hidden sm:table-cell"><span class="text-xs text-muted">{{ $employee->job_title }}</span></td>
                                <td class="hidden md:table-cell"><span class="text-xs text-muted">{{ $employee->email }}</span></td>
                                <td><x-badge :variant="$employee->employment_status->badge()">{{ $employee->employment_status->label() }}</x-badge></td>
                                <td class="hidden lg:table-cell"><span class="text-xs whitespace-nowrap text-muted">{{ $employee->joining_date->format('M j, Y') }}</span></td>
                                <td class="text-right">
                                    <a href="{{ route('employees.show', $employee) }}" class="icon-btn" title="View profile" aria-label="View {{ $employee->full_name }}">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-pagination :paginator="$employees" />
        @endif
    </div>
@endsection
