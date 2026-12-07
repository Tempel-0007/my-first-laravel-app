@extends('layouts.app')

@section('title', 'Departments')

@section('content')
    <x-page-header
        title="Departments"
        :description="$departments->count().' departments · '.$totalHeadcount.' employees assigned'"
    >
        <x-slot:actions>
            <a href="{{ route('departments.create') }}" class="btn btn-primary">
                <x-icon name="plus" class="h-4 w-4" /> Add department
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('departments.index') }}" class="relative w-full sm:max-w-xs">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-faint">
                <x-icon name="search" class="h-4 w-4" />
            </span>
            <input
                type="search"
                name="q"
                value="{{ request('q') }}"
                placeholder="Search departments…"
                class="input py-2 pr-3 pl-9"
                aria-label="Search departments"
            >
        </form>

        @if (request('q'))
            <a href="{{ route('departments.index') }}" class="btn btn-ghost btn-sm self-start">Clear search</a>
        @endif
    </div>

    @if ($departments->isEmpty())
        <div class="card">
            <div class="empty-state py-16">
                <span class="empty-state-icon"><x-icon name="building-2" class="h-5 w-5" /></span>
                <p class="text-sm font-medium text-ink">{{ request('q') ? 'No departments match your search' : 'No departments yet' }}</p>
                <p class="mt-1 max-w-sm text-xs text-muted">
                    {{ request('q') ? 'Try a different term or clear the search.' : 'Create departments to organise your employees and track headcount.' }}
                </p>
                @if (request('q'))
                    <a href="{{ route('departments.index') }}" class="btn btn-secondary btn-sm mt-4">Clear search</a>
                @else
                    <a href="{{ route('departments.create') }}" class="btn btn-primary btn-sm mt-4">
                        <x-icon name="plus" class="h-3.5 w-3.5" /> Add department
                    </a>
                @endif
            </div>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($departments as $department)
                <div class="card flex flex-col p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('departments.show', $department) }}" class="block truncate text-sm font-semibold text-ink hover:underline">
                                {{ $department->name }}
                            </a>
                            <p class="mt-1 text-[10px] font-medium tracking-wider text-faint uppercase">{{ $department->code }}</p>
                        </div>

                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-line bg-surface-2 text-muted">
                            <x-icon name="building-2" class="h-4 w-4" />
                        </span>
                    </div>

                    <p class="mt-3 min-h-[2.25rem] text-xs leading-5 text-muted">
                        {{ $department->description ?: 'No description provided.' }}
                    </p>

                    <div class="mt-4 flex items-end justify-between gap-3 border-t border-line pt-4">
                        <div>
                            <p class="text-lg leading-none font-semibold text-ink">{{ $department->employees_count }}</p>
                            <p class="mt-1 text-[10px] text-faint">
                                {{ \Illuminate\Support\Str::plural('employee', $department->employees_count) }} · {{ $department->active_employees_count }} active
                            </p>
                        </div>

                        <div class="flex items-center gap-0.5">
                            <a href="{{ route('departments.show', $department) }}" class="icon-btn" title="View department" aria-label="View {{ $department->name }}">
                                <x-icon name="eye" class="h-4 w-4" />
                            </a>
                            <a href="{{ route('departments.edit', $department) }}" class="icon-btn" title="Edit department" aria-label="Edit {{ $department->name }}">
                                <x-icon name="pencil" class="h-4 w-4" />
                            </a>

                            @if ($department->employees_count > 0)
                                <span class="icon-btn cursor-not-allowed opacity-40" title="Reassign all employees before deleting" aria-label="Cannot delete {{ $department->name }} while it has employees">
                                    <x-icon name="trash" class="h-4 w-4" />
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
                                    <button type="submit" class="icon-btn hover:bg-danger-soft hover:text-danger" title="Delete department" aria-label="Delete {{ $department->name }}">
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
