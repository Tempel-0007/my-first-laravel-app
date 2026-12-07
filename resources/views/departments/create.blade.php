@extends('layouts.app')

@section('title', 'Add department')

@section('content')
    <div class="mb-6">
        <a href="{{ route('departments.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted transition-colors hover:text-ink">
            <x-icon name="arrow-left" class="h-3.5 w-3.5" /> Back to departments
        </a>
        <h2 class="mt-3 text-xl font-semibold tracking-tight text-ink">Add a department</h2>
        <p class="mt-1 text-sm text-muted">Give your teams a home and track headcount by function.</p>
    </div>

    @include('departments._form', ['department' => null])
@endsection
