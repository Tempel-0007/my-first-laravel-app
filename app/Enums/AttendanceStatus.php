<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Late = 'late';
    case HalfDay = 'half_day';
    case Absent = 'absent';
    case OnLeave = 'on_leave';

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Present',
            self::Late => 'Late',
            self::HalfDay => 'Half day',
            self::Absent => 'Absent',
            self::OnLeave => 'On leave',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Present => 'success',
            self::Late => 'warning',
            self::HalfDay => 'warning',
            self::Absent => 'danger',
            self::OnLeave => 'info',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $status) => [$status->value => $status->label()])->all();
    }
}
