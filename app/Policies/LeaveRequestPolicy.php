<?php

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
{
    /**
     * Managers see every request; employees see their own (scoped in the controller).
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the leave request.
     */
    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->isHr() || $leaveRequest->employee?->user_id === $user->id;
    }

    /**
     * Determine whether the user can submit leave requests.
     */
    public function create(User $user): bool
    {
        return $user->isHr() || $user->employee !== null;
    }

    /**
     * Employees may only withdraw (delete) their own pending requests.
     */
    public function delete(User $user, LeaveRequest $leaveRequest): bool
    {
        return $leaveRequest->isPending()
            && ($user->isHr() || $leaveRequest->employee?->user_id === $user->id);
    }

    /**
     * Determine whether the user can approve or reject the request.
     */
    public function review(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->isHr() && $leaveRequest->isPending();
    }

    /**
     * Determine whether the user can restore the leave request.
     */
    public function restore(User $user, LeaveRequest $leaveRequest): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the leave request.
     */
    public function forceDelete(User $user, LeaveRequest $leaveRequest): bool
    {
        return false;
    }
}
