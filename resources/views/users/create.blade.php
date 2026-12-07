@extends('layouts.app')

@section('title', 'Create account')

@section('content')
    <div class="mb-6">
        <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted transition-colors hover:text-ink">
            <x-icon name="arrow-left" class="h-3.5 w-3.5" /> Back to user accounts
        </a>
        <h2 class="mt-3 text-xl font-semibold tracking-tight text-ink">Create a login account</h2>
        <p class="mt-1 text-sm text-muted">Give someone access to the workspace with a role and password.</p>
    </div>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
        <form method="POST" action="{{ route('users.store') }}" class="card">
            @csrf

            <div class="card-header">
                <div>
                    <h2 class="card-title">Account details</h2>
                    <p class="card-subtitle">The email address is used to sign in.</p>
                </div>
                <x-icon name="shield" class="h-4 w-4 text-faint" />
            </div>

            <div class="space-y-4 p-5">
                @if ($errors->any())
                    <div class="rounded-lg border border-danger/30 bg-danger-soft/50 p-3 text-[11px] text-danger">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div>
                    <label for="name" class="label">Full name <span class="text-danger">*</span></label>
                    <input id="name" name="name" type="text" required value="{{ old('name') }}" placeholder="e.g. Casey Morgan" class="input @error('name') border-danger/50 @enderror">
                    <x-input-error :messages="$errors->get('name')" />
                </div>

                <div>
                    <label for="email" class="label">Email address <span class="text-danger">*</span></label>
                    <input id="email" name="email" type="email" required value="{{ old('email') }}" placeholder="person@northwind.test" class="input @error('email') border-danger/50 @enderror">
                    <x-input-error :messages="$errors->get('email')" />
                </div>

                <div>
                    <label for="role" class="label">Role <span class="text-danger">*</span></label>
                    <select id="role" name="role" required class="input @error('role') border-danger/50 @enderror">
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption->value }}" @selected(old('role', $roleOption->value) === $roleOption->value)>
                                {{ $roleOption->label() }}
                            </option>
                        @endforeach
                    </select>
                    <p class="hint">
                        @if (auth()->user()->isSuperAdmin())
                            HR accounts manage people operations. Employee accounts get the self-service portal.
                        @else
                            HR users can only create Employee accounts. Contact a super admin for HR access.
                        @endif
                    </p>
                    <x-input-error :messages="$errors->get('role')" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="label">Password <span class="text-danger">*</span></label>
                        <input id="password" name="password" type="password" required autocomplete="new-password" class="input @error('password') border-danger/50 @enderror">
                        <p class="hint">Minimum 8 characters.</p>
                        <x-input-error :messages="$errors->get('password')" />
                    </div>

                    <div>
                        <label for="password_confirmation" class="label">Confirm password <span class="text-danger">*</span></label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-line p-4 sm:flex-row sm:justify-end">
                <a href="{{ route('users.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <x-icon name="check" class="h-4 w-4" /> Create account
                </button>
            </div>
        </form>

        <aside class="space-y-4">
            <section class="card p-5">
                <h2 class="section-title">Roles explained</h2>
                <dl class="mt-3 space-y-3 text-[11px] leading-5">
                    <div>
                        <dt class="font-medium text-ink">Super Admin</dt>
                        <dd class="text-muted">Full access to every module, report and account.</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-ink">HR / Admin</dt>
                        <dd class="text-muted">Manages employees, departments, attendance and leave. Cannot change super admins.</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-ink">Employee</dt>
                        <dd class="text-muted">Views their own profile, attendance and leave, and submits requests.</dd>
                    </div>
                </dl>
            </section>

            <section class="card p-5">
                <h2 class="section-title">Good to know</h2>
                <ul class="mt-3 space-y-2.5 text-[11px] leading-5 text-muted">
                    <li class="flex gap-2">
                        <x-icon name="info" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-faint" />
                        Accounts are active immediately and can be deactivated at any time.
                    </li>
                    <li class="flex gap-2">
                        <x-icon name="info" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-faint" />
                        Employee accounts can be linked to an employee profile from the employee record.
                    </li>
                    <li class="flex gap-2">
                        <x-icon name="info" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-faint" />
                        You can't deactivate the account you're signed in with.
                    </li>
                </ul>
            </section>
        </aside>
    </div>
@endsection
