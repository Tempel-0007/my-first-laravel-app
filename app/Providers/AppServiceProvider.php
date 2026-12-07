<?php

namespace App\Providers;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(function (User $user): ?bool {
            return $user->isSuperAdmin() ? true : null;
        });

        View::composer('layouts.app', function ($view): void {
            $user = auth()->user();

            if (! $user) {
                return;
            }

            $pendingQuery = LeaveRequest::query()->where('status', 'pending');

            if (! $user->isHr()) {
                $employeeId = $user->employee?->id;
                $pendingQuery->where('employee_id', $employeeId ?? 0);
            }

            $view->with([
                'notificationCount' => (clone $pendingQuery)->count(),
                'notifications' => (clone $pendingQuery)
                    ->with('employee')
                    ->latest()
                    ->take(5)
                    ->get(),
            ]);
        });
    }
}
