<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case HrAdmin = 'hr_admin';
    case Employee = 'employee';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::HrAdmin => 'HR / Admin',
            self::Employee => 'Employee',
        };
    }

    /**
     * Whether the role can manage employees, departments, attendance and leave.
     */
    public function canManageHr(): bool
    {
        return in_array($this, [self::SuperAdmin, self::HrAdmin], true);
    }
}
