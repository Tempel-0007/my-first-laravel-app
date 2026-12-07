@extends('layouts.app')

@section('title', 'Employees')

@section('content')
    @php
        $hasFilters = request()->filled('q') || request()->filled('department') || request()->filled('status');
        $sortLink = function (string $column) use ($sort, $direction): string {
            $nextDirection = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';

            return route('employees.index', array_merge(request()->query(), ['sort' => $column, 'direction' => $nextDirection]));
        };
        $sortIcon = fn (string $column) => $sort === $column ? ($direction === 'asc' ? 'arrow-up' : 'arrow-down') : 'chevrons-up-down';
    @endphp

    <x-page-header title="Employees" description="Your organisation's complete employee directory.">
        <x-slot:actions>
            <a href="{{ route('employees.export', request()->query()) }}" class="btn btn-secondary">
                <x-icon name="download" class="h-4 w-4" /> Export CSV
            </a>
            <a href="{{ route('employees.create') }}" class="btn btn-primary">
                <x-icon name="plus" class="h-4 w-4" /> Add employee
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <form method="GET" action="{{ route('employees.index') }}" class="flex flex-col gap-3 border-b border-line p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-faint">
                    <x-icon name="search" class="h-4 w-4" />
                </span>
                <input
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Search by name, email, ID or job title…"
                    class="input py-2 pr-3 pl-9"
                    aria-label="Search employees"
                >
            </div>

            <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                <select name="department" class="input py-2" aria-label="Filter by department">
                    <option value="">All departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((string) request('department') === (string) $department->id)>
                            {{ $department->name }}
                        </option>
                    @endforeach
                </select>

                <select name="status" class="input py-2" aria-label="Filter by status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="btn btn-secondary py-2">
                    <x-icon name="filter" class="h-3.5 w-3.5" /> Apply
                </button>
                @if ($hasFilters)
                    <a href="{{ route('employees.index') }}" class="btn btn-ghost py-2">Reset</a>
                @endif
            </div>

            @if (request('sort'))
                <input type="hidden" name="sort" value="{{ request('sort') }}">
                <input type="hidden" name="direction" value="{{ request('direction') }}">
            @endif
        </form>

        @if ($employees->isEmpty())
            <div class="empty-state">
                <span class="empty-state-icon"><x-icon name="users" class="h-5 w-5" /></span>
                @if ($hasFilters)
                    <p class="text-sm font-medium text-ink">No employees match your filters</p>
                    <p class="mt-1 max-w-sm text-xs text-muted">Try a different search term or clear the filters to see the full directory.</p>
                    <a href="{{ route('employees.index') }}" class="btn btn-secondary btn-sm mt-4">
                        <x-icon name="refresh" class="h-3.5 w-3.5" /> Clear filters
                    </a>
                @else
                    <p class="text-sm font-medium text-ink">Your directory is empty</p>
                    <p class="mt-1 max-w-sm text-xs text-muted">Add your first employee to start building your organisation.</p>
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
                            <th>
                                <a href="{{ $sortLink('employee_number') }}" class="inline-flex items-center gap-1 hover:text-ink">
                                    Employee ID <x-icon :name="$sortIcon('employee_number')" class="h-3 w-3" />
                                </a>
                            </th>
                            <th>
                                <a href="{{ $sortLink('first_name') }}" class="inline-flex items-center gap-1 hover:text-ink">
                                    Employee <x-icon :name="$sortIcon('first_name')" class="h-3 w-3" />
                                </a>
                            </th>
                            <th class="hidden md:table-cell">
                                <a href="{{ $sortLink('email') }}" class="inline-flex items-center gap-1 hover:text-ink">
                                    Email <x-icon :name="$sortIcon('email')" class="h-3 w-3" />
                                </a>
                            </th>
                            <th class="hidden xl:table-cell">Phone</th>
                            <th>
                                <a href="{{ $sortLink('department') }}" class="inline-flex items-center gap-1 hover:text-ink">
                                    Department <x-icon :name="$sortIcon('department')" class="h-3 w-3" />
                                </a>
                            </th>
                            <th class="hidden sm:table-cell">
                                <a href="{{ $sortLink('job_title') }}" class="inline-flex items-center gap-1 hover:text-ink">
                                    Position <x-icon :name="$sortIcon('job_title')" class="h-3 w-3" />
                                </a>
                            </th>
                            <th>
                                <a href="{{ $sortLink('employment_status') }}" class="inline-flex items-center gap-1 hover:text-ink">
                                    Status <x-icon :name="$sortIcon('employment_status')" class="h-3 w-3" />
                                </a>
                            </th>
                            <th class="hidden lg:table-cell">
                                <a href="{{ $sortLink('joining_date') }}" class="inline-flex items-center gap-1 hover:text-ink">
                                    Joined <x-icon :name="$sortIcon('joining_date')" class="h-3 w-3" />
                                </a>
                            </th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            <tr>
                                <td class="text-xs font-medium whitespace-nowrap text-faint">{{ $employee->employee_number }}</td>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <x-avatar :name="$employee->full_name" :src="$employee->photo_url ?: null" size="md" />
                                        <div class="min-w-0">
                                            <a href="{{ route('employees.show', $employee) }}" class="block truncate text-xs font-semibold text-ink hover:underline">
                                                {{ $employee->full_name }}
                                            </a>
                                            <p class="mt-0.5 truncate text-[11px] text-faint sm:hidden">{{ $employee->job_title }}</p>
                                            <p class="hidden text-[11px] text-faint sm:block">{{ $employee->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="hidden md:table-cell">
                                    <span class="text-xs text-muted">{{ $employee->email }}</span>
                                </td>
                                <td class="hidden xl:table-cell">
                                    <span class="text-xs text-muted">{{ $employee->phone ?? '—' }}</span>
                                </td>
                                <td>
                                    <span class="text-xs text-muted">{{ $employee->department?->name ?? 'Unassigned' }}</span>
                                </td>
                                <td class="hidden sm:table-cell">
                                    <span class="text-xs text-muted">{{ $employee->job_title }}</span>
                                </td>
                                <td>
                                    <x-badge :variant="$employee->employment_status->badge()">{{ $employee->employment_status->label() }}</x-badge>
                                </td>
                                <td class="hidden lg:table-cell">
                                    <span class="text-xs whitespace-nowrap text-muted">{{ $employee->joining_date->format('M j, Y') }}</span>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-0.5">
                                        <a href="{{ route('employees.show', $employee) }}" class="icon-btn" title="View profile" aria-label="View {{ $employee->full_name }}">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                        <a href="{{ route('employees.edit', $employee) }}" class="icon-btn" title="Edit employee" aria-label="Edit {{ $employee->full_name }}">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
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
                                            <button type="submit" class="icon-btn hover:bg-danger-soft hover:text-danger" title="Delete employee" aria-label="Delete {{ $employee->full_name }}">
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

            <x-pagination :paginator="$employees" />
        @endif
    </div>
@endsection
