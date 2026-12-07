@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <x-page-header title="Settings" description="Manage your account details, security and appearance." />

    <div class="grid gap-4 lg:grid-cols-2">
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Profile</h2>
                    <p class="card-subtitle">Your name and sign-in email address.</p>
                </div>
                <x-icon name="user" class="h-4 w-4 text-faint" />
            </div>

            <form method="POST" action="{{ route('settings.profile') }}" class="p-5">
                @csrf
                @method('PUT')

                <div class="flex items-center gap-3 border-b border-line pb-4">
                    <x-avatar :name="$user->name" size="lg" />
                    <div>
                        <p class="text-sm font-semibold text-ink">{{ $user->name }}</p>
                        <p class="text-[11px] text-muted">{{ $user->displayRole() }} · Sign-in account</p>
                    </div>
                </div>

                <div class="mt-4 space-y-4">
                    <div>
                        <label for="name" class="label">Full name</label>
                        <input id="name" name="name" type="text" required value="{{ old('name', $user->name) }}" class="input @error('name') border-danger/50 @enderror">
                        <x-input-error :messages="$errors->get('name')" />
                    </div>

                    <div>
                        <label for="email" class="label">Email address</label>
                        <input id="email" name="email" type="email" required value="{{ old('email', $user->email) }}" class="input @error('email') border-danger/50 @enderror">
                        <x-input-error :messages="$errors->get('email')" />
                    </div>
                </div>

                <div class="mt-5 flex justify-end">
                    <button type="submit" class="btn btn-primary">Save profile</button>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Password</h2>
                    <p class="card-subtitle">Use at least 8 characters for a strong password.</p>
                </div>
                <x-icon name="key" class="h-4 w-4 text-faint" />
            </div>

            <form method="POST" action="{{ route('settings.password') }}" class="p-5">
                @csrf
                @method('PUT')

                <div class="space-y-4">
                    <div>
                        <label for="current_password" class="label">Current password</label>
                        <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="input @error('current_password') border-danger/50 @enderror">
                        <x-input-error :messages="$errors->get('current_password')" />
                    </div>

                    <div>
                        <label for="password" class="label">New password</label>
                        <input id="password" name="password" type="password" required autocomplete="new-password" class="input @error('password') border-danger/50 @enderror">
                        <x-input-error :messages="$errors->get('password')" />
                    </div>

                    <div>
                        <label for="password_confirmation" class="label">Confirm new password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
                    </div>
                </div>

                <div class="mt-5 flex justify-end">
                    <button type="submit" class="btn btn-primary">Update password</button>
                </div>
            </form>
        </section>
    </div>

    <section class="card mt-4">
        <div class="card-header">
            <div>
                <h2 class="card-title">Appearance</h2>
                <p class="card-subtitle">Choose how the workspace looks on this device.</p>
            </div>
            <x-icon name="sun" class="h-4 w-4 text-faint" />
        </div>

        <div class="grid gap-3 p-5 sm:grid-cols-3">
            @foreach ([
                ['value' => 'light', 'label' => 'Light', 'description' => 'Always use the light theme', 'icon' => 'sun'],
                ['value' => 'dark', 'label' => 'Dark', 'description' => 'Always use the dark theme', 'icon' => 'moon'],
                ['value' => 'system', 'label' => 'System', 'description' => 'Match your device settings', 'icon' => 'monitor'],
            ] as $option)
                <button
                    type="button"
                    @click="$store.theme.set('{{ $option['value'] }}')"
                    class="flex items-start gap-3 rounded-lg border p-3.5 text-left transition-colors"
                    :class="$store.theme.value === '{{ $option['value'] }}' ? 'border-accent/60 bg-accent-soft/50 ring-1 ring-accent/20' : 'border-line bg-surface hover:bg-surface-2'"
                >
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-line bg-surface text-muted">
                        <x-icon :name="$option['icon']" class="h-4 w-4" />
                    </span>
                    <span class="min-w-0">
                        <span class="flex items-center gap-1.5 text-xs font-medium text-ink">
                            {{ $option['label'] }}
                            <span x-show="$store.theme.value === '{{ $option['value'] }}'" x-cloak class="text-accent"><x-icon name="check" class="h-3 w-3" /></span>
                        </span>
                        <span class="mt-0.5 block text-[11px] text-muted">{{ $option['description'] }}</span>
                    </span>
                </button>
            @endforeach
        </div>
    </section>

    <section class="card mt-4">
        <div class="card-header">
            <div>
                <h2 class="card-title">Account information</h2>
                <p class="card-subtitle">Your role and linked employee record.</p>
            </div>
            <x-icon name="shield" class="h-4 w-4 text-faint" />
        </div>

        <dl class="divide-y divide-line/70">
            <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                <dt class="text-xs text-muted">Role</dt>
                <dd class="text-xs font-medium text-ink">{{ $user->displayRole() }}</dd>
            </div>
            <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                <dt class="text-xs text-muted">Member since</dt>
                <dd class="text-xs font-medium text-ink">{{ $user->created_at->format('F j, Y') }}</dd>
            </div>
            <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                <dt class="text-xs text-muted">Employee profile</dt>
                <dd class="text-xs font-medium text-ink">
                    @if ($user->employee)
                        <a href="{{ route('employees.show', $user->employee) }}" class="text-accent hover:underline">{{ $user->employee->full_name }}</a>
                    @else
                        Not linked
                    @endif
                </dd>
            </div>
        </dl>
    </section>
@endsection
