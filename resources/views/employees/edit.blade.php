@extends('layouts.app')

@section('title', 'Edit employee')

@section('content')
    <div class="mb-6">
        <a href="{{ route('employees.show', $employee) }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted transition-colors hover:text-ink">
            <x-icon name="arrow-left" class="h-3.5 w-3.5" /> Back to profile
        </a>
        <h2 class="mt-3 text-xl font-semibold tracking-tight text-ink">Edit {{ $employee->full_name }}</h2>
        <p class="mt-1 text-sm text-muted">Update personal and employment details for this employee.</p>
    </div>

    @include('employees._form', [
        'employee' => $employee,
        'departments' => $departments,
        'statuses' => $statuses,
    ])
@endsection
