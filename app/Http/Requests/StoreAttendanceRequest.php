<?php

namespace App\Http\Requests;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceRecord;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttendanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $record = $this->route('attendanceRecord');

        return $record
            ? $this->user()->can('update', $record)
            : $this->user()->can('create', AttendanceRecord::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var AttendanceRecord|null $record */
        $record = $this->route('attendanceRecord');

        $uniqueForDay = function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            $exists = AttendanceRecord::query()
                ->where('employee_id', $this->integer('employee_id'))
                ->whereDate('date', (string) $value)
                ->when($record, fn ($query) => $query->whereKeyNot($record->id))
                ->exists();

            if ($exists) {
                $fail('An attendance record already exists for this employee on the selected date.');
            }
        };

        return [
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')],
            'date' => ['required', 'date', 'before_or_equal:today', $uniqueForDay],
            'check_in' => ['nullable', 'date_format:H:i', 'required_with:check_out'],
            'check_out' => ['nullable', 'date_format:H:i', 'after:check_in'],
            'status' => ['required', Rule::enum(AttendanceStatus::class)],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'check_out.after' => 'The check-out time must be after the check-in time.',
            'check_in.required_with' => 'A check-in time is required when a check-out time is provided.',
        ];
    }
}
