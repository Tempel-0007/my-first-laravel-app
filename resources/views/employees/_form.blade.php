@php
    $isEdit = isset($employee) && $employee;
    $action = $isEdit ? route('employees.update', $employee) : route('employees.store');

    $genders = [
        'male' => 'Male',
        'female' => 'Female',
        'non_binary' => 'Non-binary',
        'prefer_not_to_say' => 'Prefer not to say',
    ];

    $currentStatus = old('employment_status', $isEdit ? $employee->employment_status->value : \App\Enums\EmploymentStatus::Active->value);
@endphp

<form
    method="POST"
    action="{{ $action }}"
    enctype="multipart/form-data"
    class="space-y-4"
    x-data="{ photoPreview: null, createAccount: {{ old('create_account') ? 'true' : 'false' }} }"
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-danger/30 bg-danger-soft/50 p-4">
            <p class="flex items-center gap-2 text-xs font-semibold text-danger">
                <x-icon name="alert-circle" class="h-4 w-4" /> Please review the highlighted fields
            </p>
            <ul class="mt-2 list-inside list-disc space-y-0.5 text-[11px] text-danger/90">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="space-y-4">
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Personal information</h2>
                        <p class="card-subtitle">Basic details used across the directory.</p>
                    </div>
                    <x-icon name="user" class="h-4 w-4 text-faint" />
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <div>
                        <label for="first_name" class="label">First name <span class="text-danger">*</span></label>
                        <input id="first_name" name="first_name" type="text" required value="{{ old('first_name', $employee->first_name ?? '') }}" class="input @error('first_name') border-danger/50 @enderror">
                        <x-input-error :messages="$errors->get('first_name')" />
                    </div>

                    <div>
                        <label for="last_name" class="label">Last name <span class="text-danger">*</span></label>
                        <input id="last_name" name="last_name" type="text" required value="{{ old('last_name', $employee->last_name ?? '') }}" class="input @error('last_name') border-danger/50 @enderror">
                        <x-input-error :messages="$errors->get('last_name')" />
                    </div>

                    <div>
                        <label for="email" class="label">Email address <span class="text-danger">*</span></label>
                        <input id="email" name="email" type="email" required value="{{ old('email', $employee->email ?? '') }}" class="input @error('email') border-danger/50 @enderror">
                        <x-input-error :messages="$errors->get('email')" />
                    </div>

                    <div>
                        <label for="phone" class="label">Phone number</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone', $employee->phone ?? '') }}" placeholder="+1 (555) 000-0000" class="input @error('phone') border-danger/50 @enderror">
                        <x-input-error :messages="$errors->get('phone')" />
                    </div>

                    <div>
                        <label for="gender" class="label">Gender</label>
                        <select id="gender" name="gender" class="input @error('gender') border-danger/50 @enderror">
                            <option value="">Prefer not to specify</option>
                            @foreach ($genders as $value => $label)
                                <option value="{{ $value }}" @selected(old('gender', $employee->gender ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('gender')" />
                    </div>

                    <div>
                        <label for="date_of_birth" class="label">Date of birth</label>
                        <input id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth', $isEdit ? $employee->date_of_birth?->format('Y-m-d') : '') }}" class="input @error('date_of_birth') border-danger/50 @enderror">
                        <x-input-error :messages="$errors->get('date_of_birth')" />
                    </div>

                    <div class="sm:col-span-2">
                        <label for="address" class="label">Address</label>
                        <textarea id="address" name="address" rows="2" placeholder="Street, city, state, postal code" class="input resize-none @error('address') border-danger/50 @enderror">{{ old('address', $employee->address ?? '') }}</textarea>
                        <x-input-error :messages="$errors->get('address')" />
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Employment details</h2>
                        <p class="card-subtitle">Role, department and employment status.</p>
                    </div>
                    <x-icon name="briefcase" class="h-4 w-4 text-faint" />
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <div>
                        <label for="employee_number" class="label">Employee ID</label>
                        <input
                            id="employee_number"
                            type="text"
                            value="{{ $isEdit ? $employee->employee_number : $nextEmployeeNumber }}"
                            class="input bg-surface-2 text-muted"
                            readonly
                        >
                        <p class="hint">{{ $isEdit ? 'Employee IDs are permanent.' : 'Generated automatically on save.' }}</p>
                    </div>

                    <div>
                        <label for="department_id" class="label">Department</label>
                        <select id="department_id" name="department_id" class="input @error('department_id') border-danger/50 @enderror">
                            <option value="">Unassigned</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected((string) old('department_id', $employee->department_id ?? '') === (string) $department->id)>
                                    {{ $department->name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('department_id')" />
                    </div>

                    <div>
                        <label for="job_title" class="label">Job title <span class="text-danger">*</span></label>
                        <input id="job_title" name="job_title" type="text" required value="{{ old('job_title', $employee->job_title ?? '') }}" placeholder="e.g. Product Designer" class="input @error('job_title') border-danger/50 @enderror">
                        <x-input-error :messages="$errors->get('job_title')" />
                    </div>

                    <div>
                        <label for="joining_date" class="label">Joining date <span class="text-danger">*</span></label>
                        <input id="joining_date" name="joining_date" type="date" required value="{{ old('joining_date', $isEdit ? $employee->joining_date->format('Y-m-d') : today()->toDateString()) }}" class="input @error('joining_date') border-danger/50 @enderror">
                        <x-input-error :messages="$errors->get('joining_date')" />
                    </div>

                    <div>
                        <label for="employment_status" class="label">Employment status <span class="text-danger">*</span></label>
                        <select id="employment_status" name="employment_status" class="input @error('employment_status') border-danger/50 @enderror">
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected($currentStatus === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('employment_status')" />
                    </div>

                    <div>
                        <label for="emergency_contact" class="label">Emergency contact</label>
                        <input id="emergency_contact" name="emergency_contact" type="text" value="{{ old('emergency_contact', $employee->emergency_contact ?? '') }}" placeholder="Name · phone number" class="input @error('emergency_contact') border-danger/50 @enderror">
                        <x-input-error :messages="$errors->get('emergency_contact')" />
                    </div>
                </div>
            </section>

            @unless ($isEdit)
                <section class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Login account</h2>
                            <p class="card-subtitle">Optional access to the employee portal.</p>
                        </div>
                        <x-icon name="shield" class="h-4 w-4 text-faint" />
                    </div>

                    <div class="p-5">
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-line bg-surface-2/50 p-3.5">
                            <input type="checkbox" name="create_account" value="1" x-model="createAccount" @checked(old('create_account')) class="mt-0.5 h-4 w-4 rounded border-line text-accent focus:ring-accent/30">
                            <span>
                                <span class="block text-xs font-medium text-ink">Create a login account for this employee</span>
                                <span class="mt-0.5 block text-[11px] leading-4 text-muted">They can sign in with their email address to view their profile, attendance and leave.</span>
                            </span>
                        </label>

                        <div x-show="createAccount" x-cloak class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="password" class="label">Temporary password <span class="text-danger">*</span></label>
                                <input id="password" name="password" type="password" autocomplete="new-password" class="input @error('password') border-danger/50 @enderror">
                                <p class="hint">Minimum 8 characters.</p>
                                <x-input-error :messages="$errors->get('password')" />
                            </div>

                            <div>
                                <label for="password_confirmation" class="label">Confirm password</label>
                                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="input">
                            </div>
                        </div>
                    </div>
                </section>
            @endunless
        </div>

        <div class="space-y-4">
            <section class="card p-5">
                <h2 class="section-title">Profile photo</h2>
                <p class="mt-0.5 text-[11px] text-muted">A clear, square photo works best.</p>

                <div class="mt-4 flex flex-col items-center">
                    <div class="relative h-24 w-24">
                        <img x-show="photoPreview" x-cloak :src="photoPreview" alt="Selected photo preview" class="h-24 w-24 rounded-full object-cover ring-1 ring-line">
                        <div x-show="!photoPreview">
                            @if ($isEdit)
                                <x-avatar :name="$employee->full_name" :src="$employee->photo_url ?: null" size="xl" />
                            @else
                                <span class="flex h-24 w-24 items-center justify-center rounded-full border border-dashed border-line-strong bg-surface-2 text-faint">
                                    <x-icon name="user" class="h-7 w-7" />
                                </span>
                            @endif
                        </div>
                    </div>

                    <input
                        id="profile_photo"
                        name="profile_photo"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        class="sr-only"
                        @change="
                            const file = $event.target.files[0];
                            if (file) {
                                const reader = new FileReader();
                                reader.onload = (event) => { photoPreview = event.target.result; };
                                reader.readAsDataURL(file);
                            }
                        "
                    >

                    <label for="profile_photo" class="btn btn-secondary btn-sm mt-4 cursor-pointer">
                        <x-icon name="upload" class="h-3.5 w-3.5" /> Choose photo
                    </label>
                    <p class="mt-2 text-center text-[10px] text-faint">JPG, PNG or WebP · up to 2 MB</p>
                    <x-input-error :messages="$errors->get('profile_photo')" class="justify-center" />
                </div>
            </section>

            @if ($isEdit)
                <section class="card p-5">
                    <h2 class="section-title">Access</h2>
                    <div class="mt-3 flex items-center justify-between gap-3 text-xs">
                        <span class="text-muted">Login account</span>
                        <x-badge :variant="$employee->user_id ? 'success' : 'neutral'">
                            {{ $employee->user_id ? 'Linked' : 'Not linked' }}
                        </x-badge>
                    </div>
                    <p class="mt-2 text-[11px] leading-5 text-faint">
                        {{ $employee->user_id ? 'This employee can sign in and view their own records.' : 'No login account is connected to this employee.' }}
                    </p>
                </section>
            @else
                <section class="card p-5">
                    <h2 class="section-title">Before you save</h2>
                    <ul class="mt-3 space-y-2.5 text-[11px] leading-5 text-muted">
                        <li class="flex gap-2">
                            <x-icon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-success" />
                            Employee IDs are generated automatically and remain unique.
                        </li>
                        <li class="flex gap-2">
                            <x-icon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-success" />
                            Email addresses must be unique across the directory.
                        </li>
                        <li class="flex gap-2">
                            <x-icon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-success" />
                            Photos are validated and stored privately on the public disk.
                        </li>
                    </ul>
                </section>
            @endif
        </div>
    </div>

    <div class="flex flex-col-reverse gap-2 border-t border-line pt-4 sm:flex-row sm:items-center sm:justify-end">
        <a href="{{ $isEdit ? route('employees.show', $employee) : route('employees.index') }}" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">
            <x-icon name="check" class="h-4 w-4" /> {{ $isEdit ? 'Save changes' : 'Create employee' }}
        </button>
    </div>
</form>
