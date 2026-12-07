@php
    $isEdit = isset($record) && $record;
    $action = $isEdit ? route('attendance.update', $record) : route('attendance.store');
@endphp

<form method="POST" action="{{ $action }}" class="card max-w-2xl">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="card-header">
        <div>
            <h2 class="card-title">{{ $isEdit ? 'Edit attendance record' : 'Record attendance' }}</h2>
            <p class="card-subtitle">Only one record is allowed per employee per day.</p>
        </div>
        <x-icon name="calendar-check" class="h-4 w-4 text-faint" />
    </div>

    <div class="grid gap-4 p-5 sm:grid-cols-2">
        @if ($errors->any())
            <div class="rounded-lg border border-danger/30 bg-danger-soft/50 p-3 text-[11px] text-danger sm:col-span-2">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="sm:col-span-2">
            <label for="employee_id" class="label">Employee <span class="text-danger">*</span></label>
            <select id="employee_id" name="employee_id" required class="input @error('employee_id') border-danger/50 @enderror">
                <option value="">Select an employee</option>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}" @selected((string) old('employee_id', $record->employee_id ?? '') === (string) $employee->id)>
                        {{ $employee->full_name }} · {{ $employee->employee_number }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('employee_id')" />
        </div>

        <div>
            <label for="date" class="label">Date <span class="text-danger">*</span></label>
            <input
                id="date"
                name="date"
                type="date"
                required
                max="{{ today()->toDateString() }}"
                value="{{ old('date', $isEdit ? $record->date->format('Y-m-d') : today()->toDateString()) }}"
                class="input @error('date') border-danger/50 @enderror"
            >
            <x-input-error :messages="$errors->get('date')" />
        </div>

        <div>
            <label for="status" class="label">Status <span class="text-danger">*</span></label>
            <select id="status" name="status" required class="input @error('status') border-danger/50 @enderror">
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $isEdit ? $record->status->value : \App\Enums\AttendanceStatus::Present->value) === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('status')" />
        </div>

        <div>
            <label for="check_in" class="label">Check-in time</label>
            <input
                id="check_in"
                name="check_in"
                type="time"
                value="{{ old('check_in', $isEdit && $record->check_in ? substr($record->check_in, 0, 5) : '') }}"
                class="input @error('check_in') border-danger/50 @enderror"
            >
            <x-input-error :messages="$errors->get('check_in')" />
        </div>

        <div>
            <label for="check_out" class="label">Check-out time</label>
            <input
                id="check_out"
                name="check_out"
                type="time"
                value="{{ old('check_out', $isEdit && $record->check_out ? substr($record->check_out, 0, 5) : '') }}"
                class="input @error('check_out') border-danger/50 @enderror"
            >
            <x-input-error :messages="$errors->get('check_out')" />
        </div>

        <div class="sm:col-span-2">
            <label for="notes" class="label">Notes</label>
            <textarea
                id="notes"
                name="notes"
                rows="3"
                maxlength="255"
                placeholder="Optional note about this record"
                class="input resize-none @error('notes') border-danger/50 @enderror"
            >{{ old('notes', $record->notes ?? '') }}</textarea>
            <x-input-error :messages="$errors->get('notes')" />
        </div>

        <p class="flex items-start gap-2 text-[11px] leading-5 text-faint sm:col-span-2">
            <x-icon name="info" class="mt-0.5 h-3.5 w-3.5 shrink-0" />
            Working hours are calculated automatically when both check-in and check-out times are provided.
        </p>
    </div>

    <div class="flex flex-col-reverse gap-2 border-t border-line p-4 sm:flex-row sm:justify-end">
        <a href="{{ route('attendance.index', $isEdit ? ['date' => $record->date->toDateString()] : []) }}" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">
            <x-icon name="check" class="h-4 w-4" /> {{ $isEdit ? 'Save changes' : 'Save record' }}
        </button>
    </div>
</form>
