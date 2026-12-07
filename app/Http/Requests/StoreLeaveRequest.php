<?php

namespace App\Http\Requests;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Models\LeaveRequest;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLeaveRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', LeaveRequest::class);
    }

    /**
     * Employees can only request leave for themselves.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->user()->isHr()) {
            $this->merge(['employee_id' => $this->user()->employee?->id]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')],
            'leave_type' => ['required', Rule::enum(LeaveType::class)],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * Reject requests that overlap existing pending or approved leave.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $overlaps = LeaveRequest::query()
                    ->where('employee_id', $this->integer('employee_id'))
                    ->whereIn('status', [LeaveStatus::Pending, LeaveStatus::Approved])
                    ->whereDate('start_date', '<=', $this->date('end_date'))
                    ->whereDate('end_date', '>=', $this->date('start_date'))
                    ->exists();

                if ($overlaps) {
                    $validator->errors()->add(
                        'start_date',
                        'This employee already has a pending or approved leave request covering these dates.'
                    );
                }
            },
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
            'employee_id.required' => 'Select the employee this leave request belongs to.',
            'reason.min' => 'Please provide a little more detail about the reason for leave.',
        ];
    }
}
