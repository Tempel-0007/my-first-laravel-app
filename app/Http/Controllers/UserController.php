<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display the login accounts.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $request->validate([
            'role' => ['nullable', 'string'],
            'status' => ['nullable', 'in:active,inactive'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $role = Role::tryFrom((string) $request->query('role'));
        $status = $request->query('status');
        $term = $request->string('q')->trim()->toString();

        $accounts = User::query()
            ->with('employee')
            ->when($term !== '', function ($query) use ($term): void {
                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%");
                });
            })
            ->when($role, fn ($query) => $query->where('role', $role->value))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('users.index', [
            'accounts' => $accounts,
            'roles' => Role::cases(),
            'stats' => [
                'total' => User::query()->count(),
                'active' => User::query()->where('is_active', true)->count(),
                'inactive' => User::query()->where('is_active', false)->count(),
            ],
        ]);
    }

    /**
     * Show the form for creating a login account.
     */
    public function create(Request $request): View
    {
        $this->authorize('create', User::class);

        return view('users.create', [
            'roles' => $this->creatableRoles($request->user()),
        ]);
    }

    /**
     * Store a new login account.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $availableRoles = array_map(
            fn (Role $role): string => $role->value,
            $this->creatableRoles($request->user()),
        );

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'role' => ['required', Rule::in($availableRoles)],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $account = User::create([
            ...$validated,
            'is_active' => true,
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', "A login account for {$account->name} has been created.");
    }

    /**
     * Activate or deactivate a login account.
     */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $this->authorize('manage', $user);

        $user->update(['is_active' => ! $user->is_active]);

        if (! $user->is_active) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        return back()->with(
            'success',
            $user->is_active
                ? "{$user->name}'s account has been reactivated."
                : "{$user->name}'s account has been deactivated and signed out.",
        );
    }

    /**
     * Roles the current user is allowed to assign.
     *
     * @return array<int, Role>
     */
    private function creatableRoles(User $user): array
    {
        return $user->isSuperAdmin() ? Role::cases() : [Role::Employee];
    }
}
