<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\User;

class AttendanceRecordPolicy
{
    /**
     * Both managers and employees can open the attendance module (scoped per role).
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the attendance record.
     */
    public function view(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return $user->isHr() || $attendanceRecord->employee?->user_id === $user->id;
    }

    /**
     * Determine whether the user can create attendance records.
     */
    public function create(User $user): bool
    {
        return $user->isHr();
    }

    /**
     * Determine whether the user can update the attendance record.
     */
    public function update(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return $user->isHr();
    }

    /**
     * Determine whether the user can delete the attendance record.
     */
    public function delete(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return $user->isHr();
    }

    /**
     * Determine whether the user can restore the attendance record.
     */
    public function restore(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the attendance record.
     */
    public function forceDelete(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return false;
    }
}
