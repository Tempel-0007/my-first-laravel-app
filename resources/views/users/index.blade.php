@extends('layouts.app')

@section('title', 'User accounts')

@section('content')
    @php
        $hasFilters = request()->filled('q') || request()->filled('role') || request()->filled('status');

        $roleVariants = [
            'super_admin' => 'info',
            'hr_admin' => 'warning',
            'employee' => 'neutral',
        ];
    @endphp

    <x-page-header
        title="User accounts"
        description="Manage who can sign in. Deactivated accounts are signed out immediately."
    >
        <x-slot:actions>
            <a href="{{ route('users.create') }}" class="btn btn-primary">
                <x-icon name="user-plus" class="h-4 w-4" /> Create account
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="card p-4">
            <div class="flex items-center justify-between">
                <p class="text-[10px] font-semibold tracking-wide text-faint uppercase">Total accounts</p>
                <x-icon name="users" class="h-3.5 w-3.5 text-faint" />
            </div>
            <p class="mt-2 text-xl font-semibold text-ink">{{ $stats['total'] }}</p>
        </div>

        <div class="card p-4">
            <div class="flex items-center justify-between">
                <p class="text-[10px] font-semibold tracking-wide text-faint uppercase">Active</p>
                <x-icon name="user-check" class="h-3.5 w-3.5 text-success" />
            </div>
            <p class="mt-2 text-xl font-semibold text-ink">{{ $stats['active'] }}</p>
        </div>

        <div class="card p-4">
            <div class="flex items-center justify-between">
                <p class="text-[10px] font-semibold tracking-wide text-faint uppercase">Deactivated</p>
                <x-icon name="user-x" class="h-3.5 w-3.5 text-faint" />
            </div>
            <p class="mt-2 text-xl font-semibold text-ink">{{ $stats['inactive'] }}</p>
        </div>
    </div>

    <div class="card mt-4">
        <form method="GET" action="{{ route('users.index') }}" class="flex flex-col gap-3 border-b border-line p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-faint">
                    <x-icon name="search" class="h-4 w-4" />
                </span>
                <input
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Search by name or email…"
                    class="input py-2 pr-3 pl-9"
                    aria-label="Search accounts"
                >
            </div>

            <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                <select name="role" class="input py-2" aria-label="Filter by role">
                    <option value="">All roles</option>
                    @foreach ($roles as $roleOption)
                        <option value="{{ $roleOption->value }}" @selected(request('role') === $roleOption->value)>{{ $roleOption->label() }}</option>
                    @endforeach
                </select>

                <select name="status" class="input py-2" aria-label="Filter by status">
                    <option value="">All statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Deactivated</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="btn btn-secondary py-2">
                    <x-icon name="filter" class="h-3.5 w-3.5" /> Apply
                </button>
                @if ($hasFilters)
                    <a href="{{ route('users.index') }}" class="btn btn-ghost py-2">Reset</a>
                @endif
            </div>
        </form>

        @if ($accounts->isEmpty())
            <div class="empty-state py-16">
                <span class="empty-state-icon"><x-icon name="shield" class="h-5 w-5" /></span>
                <p class="text-sm font-medium text-ink">{{ $hasFilters ? 'No accounts match your filters' : 'No login accounts yet' }}</p>
                <p class="mt-1 max-w-sm text-xs text-muted">
                    {{ $hasFilters ? 'Try a different search term or clear the filters.' : 'Create the first login account to give someone access to the workspace.' }}
                </p>
                @if ($hasFilters)
                    <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm mt-4">Clear filters</a>
                @else
                    <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm mt-4">
                        <x-icon name="user-plus" class="h-3.5 w-3.5" /> Create account
                    </a>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Account</th>
                            <th>Role</th>
                            <th class="hidden md:table-cell">Employee profile</th>
                            <th>Status</th>
                            <th class="hidden lg:table-cell">Created</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($accounts as $account)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <x-avatar :name="$account->name" size="md" />
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-semibold text-ink">
                                                {{ $account->name }}
                                                @if ($account->is(auth()->user()))
                                                    <span class="ml-1 text-[10px] font-normal text-faint">(you)</span>
                                                @endif
                                            </p>
                                            <p class="truncate text-[11px] text-faint">{{ $account->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <x-badge :variant="$roleVariants[$account->role->value] ?? 'neutral'">{{ $account->displayRole() }}</x-badge>
                                </td>
                                <td class="hidden md:table-cell">
                                    @if ($account->employee)
                                        <a href="{{ route('employees.show', $account->employee) }}" class="text-xs text-muted hover:underline">
                                            {{ $account->employee->full_name }}
                                        </a>
                                    @else
                                        <span class="text-xs text-faint">Not linked</span>
                                    @endif
                                </td>
                                <td>
                                    <x-badge :variant="$account->is_active ? 'success' : 'neutral'">
                                        {{ $account->is_active ? 'Active' : 'Deactivated' }}
                                    </x-badge>
                                </td>
                                <td class="hidden lg:table-cell">
                                    <span class="text-xs whitespace-nowrap text-muted">{{ $account->created_at->format('M j, Y') }}</span>
                                </td>
                                <td>
                                    <div class="flex justify-end">
                                        @if ($account->is(auth()->user()))
                                            <span class="text-[11px] text-faint">Current account</span>
                                        @elseif (auth()->user()->can('manage', $account))
                                            <form
                                                method="POST"
                                                action="{{ route('users.status', $account) }}"
                                                data-account-name="{{ $account->name }}"
                                                @if ($account->is_active)
                                                    @submit.prevent="$store.confirmDialog.ask($el, {
                                                        title: 'Deactivate account?',
                                                        message: $el.dataset.accountName + ' will be signed out and unable to log in until reactivated.',
                                                        confirmLabel: 'Deactivate account',
                                                    })"
                                                @endif
                                            >
                                                @csrf
                                                @method('PATCH')
                                                @if ($account->is_active)
                                                    <button type="submit" class="icon-btn hover:bg-danger-soft hover:text-danger" title="Deactivate account" aria-label="Deactivate {{ $account->name }}">
                                                        <x-icon name="user-x" class="h-4 w-4" />
                                                    </button>
                                                @else
                                                    <button type="submit" class="icon-btn hover:bg-success-soft hover:text-success" title="Reactivate account" aria-label="Reactivate {{ $account->name }}">
                                                        <x-icon name="user-check" class="h-4 w-4" />
                                                    </button>
                                                @endif
                                            </form>
                                        @else
                                            <span class="text-[11px] text-faint">Super admin</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-pagination :paginator="$accounts" />
        @endif
    </div>
@endsection
