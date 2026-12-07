@extends('layouts.app')

@section('title', 'Request leave')

@section('content')
    @php
        $user = auth()->user();
        $defaultEmployeeId = old('employee_id', $user->isHr() ? $employee?->id : $employee?->id);
        $startDefault = old('start_date', today()->toDateString());
        $endDefault = old('end_date', '');
    @endphp

    <div class="mb-6">
        <a href="{{ route('leaves.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted transition-colors hover:text-ink">
            <x-icon name="arrow-left" class="h-3.5 w-3.5" /> Back to leave
        </a>
        <h2 class="mt-3 text-xl font-semibold tracking-tight text-ink">Request leave</h2>
        <p class="mt-1 text-sm text-muted">Submit a request for approval. You'll see its status in your leave history.</p>
    </div>

    <form
        method="POST"
        action="{{ route('leaves.store') }}"
        class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px]"
        x-data="{
            start: '{{ $startDefault }}',
            end: '{{ $endDefault }}',
            get days() {
                if (!this.start || !this.end) return 0;
                const start = new Date(this.start + 'T00:00:00');
                const end = new Date(this.end + 'T00:00:00');
                if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime()) || end < start) return 0;
                return Math.round((end - start) / 86400000) + 1;
            },
        }"
    >
        @csrf

        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Request details</h2>
                    <p class="card-subtitle">Choose your leave type and the dates you'll be away.</p>
                </div>
                <x-icon name="calendar-days" class="h-4 w-4 text-faint" />
            </div>

            <div class="grid gap-4 p-5 sm:grid-cols-2">
                @if ($errors->any())
                    <div class="rounded-lg border border-danger/30 bg-danger-soft/50 p-3 text-[11px] text-danger sm:col-span-2">
                        {{ $errors->first() }}
                    </div>
                @endif

                @if ($user->isHr())
                    <div class="sm:col-span-2">
                        <label for="employee_id" class="label">Employee <span class="text-danger">*</span></label>
                        <select id="employee_id" name="employee_id" required class="input @error('employee_id') border-danger/50 @enderror">
                            <option value="">Select an employee</option>
                            @foreach ($employees as $option)
                                <option value="{{ $option->id }}" @selected((string) $defaultEmployeeId === (string) $option->id)>
                                    {{ $option->full_name }} · {{ $option->employee_number }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('employee_id')" />
                    </div>
                @else
                    <input type="hidden" name="employee_id" value="{{ $employee?->id }}">
                    <div class="sm:col-span-2 flex items-center gap-3 rounded-lg border border-line bg-surface-2/60 p-3">
                        <x-avatar :name="$employee?->full_name ?? $user->name" :src="$employee?->photo_url ?: null" size="sm" />
                        <div>
                            <p class="text-[10px] font-medium tracking-wide text-faint uppercase">Requesting as</p>
                            <p class="text-xs font-medium text-ink">{{ $employee?->full_name ?? $user->name }}</p>
                        </div>
                    </div>
                @endif

                <div class="sm:col-span-2">
                    <label for="leave_type" class="label">Leave type <span class="text-danger">*</span></label>
                    <select id="leave_type" name="leave_type" required class="input @error('leave_type') border-danger/50 @enderror">
                        <option value="">Select a leave type</option>
                        @foreach ($leaveTypes as $value => $label)
                            <option value="{{ $value }}" @selected(old('leave_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('leave_type')" />
                </div>

                <div>
                    <label for="start_date" class="label">Start date <span class="text-danger">*</span></label>
                    <input
                        id="start_date"
                        name="start_date"
                        type="date"
                        required
                        min="{{ today()->toDateString() }}"
                        value="{{ $startDefault }}"
                        x-model="start"
                        class="input @error('start_date') border-danger/50 @enderror"
                    >
                    <x-input-error :messages="$errors->get('start_date')" />
                </div>

                <div>
                    <label for="end_date" class="label">End date <span class="text-danger">*</span></label>
                    <input
                        id="end_date"
                        name="end_date"
                        type="date"
                        required
                        min="{{ today()->toDateString() }}"
                        value="{{ $endDefault }}"
                        x-model="end"
                        class="input @error('end_date') border-danger/50 @enderror"
                    >
                    <x-input-error :messages="$errors->get('end_date')" />
                </div>

                <div class="sm:col-span-2">
                    <label for="reason" class="label">Reason <span class="text-danger">*</span></label>
                    <textarea
                        id="reason"
                        name="reason"
                        rows="5"
                        required
                        minlength="10"
                        maxlength="1000"
                        placeholder="Give your manager a little context about this request…"
                        class="input resize-none @error('reason') border-danger/50 @enderror"
                    >{{ old('reason') }}</textarea>
                    <p class="hint">At least 10 characters.</p>
                    <x-input-error :messages="$errors->get('reason')" />
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-line p-4 sm:flex-row sm:justify-end">
                <a href="{{ route('leaves.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <x-icon name="check" class="h-4 w-4" /> Submit request
                </button>
            </div>
        </section>

        <aside class="space-y-4">
            <section class="card p-5">
                <h2 class="section-title">Summary</h2>

                <div class="mt-4 rounded-lg border border-line bg-surface-2/60 p-4 text-center">
                    <p class="text-2xl font-semibold tracking-tight text-ink" x-text="days"></p>
                    <p class="mt-1 text-[11px] text-muted" x-text="days === 1 ? 'day requested' : 'days requested'"></p>
                </div>

                <dl class="mt-4 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">From</dt>
                        <dd class="font-medium text-ink" x-text="start || '—'"></dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">To</dt>
                        <dd class="font-medium text-ink" x-text="end || '—'"></dd>
                    </div>
                </dl>
            </section>

            <section class="card p-5">
                <h2 class="section-title">Before you submit</h2>
                <ul class="mt-3 space-y-2.5 text-[11px] leading-5 text-muted">
                    <li class="flex gap-2">
                        <x-icon name="info" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-faint" />
                        Overlapping pending or approved requests for the same dates aren't allowed.
                    </li>
                    <li class="flex gap-2">
                        <x-icon name="info" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-faint" />
                        Start dates must be today or later.
                    </li>
                    <li class="flex gap-2">
                        <x-icon name="info" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-faint" />
                        You can withdraw a request while it's still pending.
                    </li>
                </ul>
            </section>
        </aside>
    </form>
@endsection
