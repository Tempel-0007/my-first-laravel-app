<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['employee_id', 'date', 'check_in', 'check_out', 'status', 'notes'])]
class AttendanceRecord extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'status' => AttendanceStatus::class,
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Worked hours derived from check-in and check-out times.
     */
    public function workedHours(): Attribute
    {
        return Attribute::get(function (): ?float {
            if (! $this->check_in || ! $this->check_out) {
                return null;
            }

            $in = strtotime($this->check_in);
            $out = strtotime($this->check_out);

            return $out > $in ? round(($out - $in) / 3600, 2) : null;
        });
    }
}
