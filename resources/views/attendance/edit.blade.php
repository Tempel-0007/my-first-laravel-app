@extends('layouts.app')

@section('title', 'Edit attendance')

@section('content')
    <div class="mb-6">
        <a href="{{ route('attendance.index', ['date' => $record->date->toDateString()]) }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted transition-colors hover:text-ink">
            <x-icon name="arrow-left" class="h-3.5 w-3.5" /> Back to attendance
        </a>
        <h2 class="mt-3 text-xl font-semibold tracking-tight text-ink">Edit attendance record</h2>
        <p class="mt-1 text-sm text-muted">{{ $record->employee->full_name }} · {{ $record->date->format('F j, Y') }}</p>
    </div>

    @include('attendance._form', ['record' => $record, 'employees' => $employees, 'statuses' => $statuses])
@endsection
