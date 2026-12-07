@extends('layouts.app')

@section('title', 'Edit department')

@section('content')
    <div class="mb-6">
        <a href="{{ route('departments.show', $department) }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted transition-colors hover:text-ink">
            <x-icon name="arrow-left" class="h-3.5 w-3.5" /> Back to department
        </a>
        <h2 class="mt-3 text-xl font-semibold tracking-tight text-ink">Edit {{ $department->name }}</h2>
        <p class="mt-1 text-sm text-muted">Update the name, code or description of this department.</p>
    </div>

    @include('departments._form', ['department' => $department])
@endsection
