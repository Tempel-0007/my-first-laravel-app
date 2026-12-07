@php
    $isEdit = isset($department) && $department;
    $action = $isEdit ? route('departments.update', $department) : route('departments.store');
@endphp

<form method="POST" action="{{ $action }}" class="card max-w-2xl">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="card-header">
        <div>
            <h2 class="card-title">{{ $isEdit ? 'Department details' : 'New department' }}</h2>
            <p class="card-subtitle">Names and codes must be unique across the organisation.</p>
        </div>
        <x-icon name="building-2" class="h-4 w-4 text-faint" />
    </div>

    <div class="space-y-4 p-5">
        @if ($errors->any())
            <div class="rounded-lg border border-danger/30 bg-danger-soft/50 p-3 text-[11px] text-danger">
                {{ $errors->first() }}
            </div>
        @endif

        <div>
            <label for="name" class="label">Department name <span class="text-danger">*</span></label>
            <input
                id="name"
                name="name"
                type="text"
                required
                value="{{ old('name', $department->name ?? '') }}"
                placeholder="e.g. Engineering"
                class="input @error('name') border-danger/50 @enderror"
            >
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div>
            <label for="code" class="label">Department code <span class="text-danger">*</span></label>
            <input
                id="code"
                name="code"
                type="text"
                required
                maxlength="20"
                value="{{ old('code', $department->code ?? '') }}"
                placeholder="e.g. ENG"
                class="input uppercase @error('code') border-danger/50 @enderror"
            >
            <p class="hint">Short identifier used in reports. Letters, numbers, dashes and underscores.</p>
            <x-input-error :messages="$errors->get('code')" />
        </div>

        <div>
            <label for="description" class="label">Description</label>
            <textarea
                id="description"
                name="description"
                rows="4"
                placeholder="What does this department do?"
                class="input resize-none @error('description') border-danger/50 @enderror"
            >{{ old('description', $department->description ?? '') }}</textarea>
            <x-input-error :messages="$errors->get('description')" />
        </div>
    </div>

    <div class="flex flex-col-reverse gap-2 border-t border-line p-4 sm:flex-row sm:justify-end">
        <a href="{{ $isEdit ? route('departments.show', $department) : route('departments.index') }}" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">
            <x-icon name="check" class="h-4 w-4" /> {{ $isEdit ? 'Save changes' : 'Create department' }}
        </button>
    </div>
</form>
