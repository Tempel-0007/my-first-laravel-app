@extends('layouts.app')

@section('title', 'Add employee')

@section('content')
    <div class="mb-6">
        <a href="{{ route('employees.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted transition-colors hover:text-ink">
            <x-icon name="arrow-left" class="h-3.5 w-3.5" /> Back to directory
        </a>
        <h2 class="mt-3 text-xl font-semibold tracking-tight text-ink">Add a new employee</h2>
        <p class="mt-1 text-sm text-muted">Create an employee record and optionally give them portal access.</p>
    </div>

    @include('employees._form', [
        'employee' => null,
        'departments' => $departments,
        'statuses' => $statuses,
        'nextEmployeeNumber' => $nextEmployeeNumber,
    ])
@endsection
