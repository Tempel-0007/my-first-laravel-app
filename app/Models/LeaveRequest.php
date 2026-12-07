<?php

namespace App\Models;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'employee_id',
    'leave_type',
    'start_date',
    'end_date',
    'reason',
    'status',
    'reviewed_by',
    'reviewed_at',
    'review_note',
])]
class LeaveRequest extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'reviewed_at' => 'datetime',
            'leave_type' => LeaveType::class,
            'status' => LeaveStatus::class,
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Inclusive number of days requested.
     */
    public function daysRequested(): Attribute
    {
        return Attribute::get(fn (): int => $this->start_date->diffInDays($this->end_date) + 1);
    }

    public function isPending(): bool
    {
        return $this->status === LeaveStatus::Pending;
    }
}
