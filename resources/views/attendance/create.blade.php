@extends('layouts.app')

@section('title', 'Record attendance')

@section('content')
    <div class="mb-6">
        <a href="{{ route('attendance.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted transition-colors hover:text-ink">
            <x-icon name="arrow-left" class="h-3.5 w-3.5" /> Back to attendance
        </a>
        <h2 class="mt-3 text-xl font-semibold tracking-tight text-ink">Record attendance</h2>
        <p class="mt-1 text-sm text-muted">Log a daily attendance record for an employee.</p>
    </div>

    @include('attendance._form', ['record' => null, 'employees' => $employees, 'statuses' => $statuses])
@endsection
