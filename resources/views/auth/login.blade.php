@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <div class="w-full max-w-sm">
        <div class="mb-8 flex items-center gap-2.5 lg:hidden">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-solid text-[13px] font-semibold text-solid-fg">
                {{ mb_substr(config('app.name'), 0, 1) }}
            </span>
            <span class="text-sm font-semibold tracking-tight">{{ config('app.name') }}</span>
        </div>

        <p class="text-[11px] font-semibold tracking-[0.16em] text-faint uppercase">Welcome back</p>
        <h1 class="mt-1.5 text-2xl font-semibold tracking-tight text-ink">Sign in to your workspace</h1>
        <p class="mt-2 text-sm text-muted">Use the credentials provided by your HR team.</p>

        @if (session('error'))
            <div class="mt-6 flex items-start gap-2.5 rounded-lg border border-danger/30 bg-danger-soft/60 p-3 text-xs leading-5 text-danger" role="alert">
                <x-icon name="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                {{ session('error') }}
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('login.store') }}"
            class="mt-8 space-y-5"
            x-data="{ loading: false, showPassword: false }"
            @submit="loading = true"
            novalidate
        >
            @csrf

            <div>
                <label for="email" class="label">Email address</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-faint">
                        <x-icon name="mail" class="h-4 w-4" />
                    </span>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="you@company.com"
                        class="input py-2.5 pr-3 pl-9 @error('email') border-danger/50 @enderror"
                    >
                </div>
                <x-input-error :messages="$errors->get('email')" />
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="password" class="label">Password</label>
                </div>
                <div class="relative" x-data="{ show: false }">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-faint">
                        <x-icon name="key" class="h-4 w-4" />
                    </span>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        x-bind:type="show ? 'text' : 'password'"
                        required
                        autocomplete="current-password"
                        placeholder="Enter your password"
                        class="input py-2.5 pr-10 pl-9 @error('password') border-danger/50 @enderror"
                    >
                    <button
                        type="button"
                        class="absolute inset-y-0 right-2 my-auto flex h-7 w-7 items-center justify-center rounded-md text-faint transition-colors hover:text-ink"
                        @click="show = !show"
                        :aria-label="show ? 'Hide password' : 'Show password'"
                    >
                        <x-icon name="eye" class="h-4 w-4" />
                    </button>
                </div>
                <x-input-error :messages="$errors->get('password')" />
            </div>

            <label class="flex cursor-pointer items-center gap-2 text-xs text-muted select-none">
                <input type="checkbox" name="remember" value="1" class="h-3.5 w-3.5 rounded border-line text-accent focus:ring-accent/30">
                Keep me signed in
            </label>

            <button type="submit" class="btn btn-primary w-full py-2.5" x-bind:disabled="loading">
                <svg x-show="loading" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" stroke-opacity="0.25" />
                    <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
                </svg>
                <span x-show="!loading">Sign in</span>
                <span x-show="loading" x-cloak>Signing in…</span>
            </button>
        </form>

        @if (app()->environment('local'))
            <div class="mt-8 rounded-xl border border-line bg-surface p-4">
                <p class="flex items-center gap-1.5 text-[11px] font-semibold tracking-wide text-faint uppercase">
                    <x-icon name="shield" class="h-3.5 w-3.5" /> Demo accounts
                </p>
                <dl class="mt-3 space-y-2 text-[11px]">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Super admin</dt>
                        <dd class="font-medium text-ink">admin@northwind.test · password</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">HR admin</dt>
                        <dd class="font-medium text-ink">hr@northwind.test · password</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Employee</dt>
                        <dd class="font-medium text-ink">maya@northwind.test · password</dd>
                    </div>
                </dl>
            </div>
        @endif
    </div>
@endsection
