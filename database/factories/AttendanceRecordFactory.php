<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceRecord>
 */
class AttendanceRecordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $status = fake()->randomElement([
            AttendanceStatus::Present,
            AttendanceStatus::Present,
            AttendanceStatus::Present,
            AttendanceStatus::Late,
            AttendanceStatus::HalfDay,
            AttendanceStatus::Absent,
        ]);

        return [
            'employee_id' => Employee::factory(),
            'date' => fake()->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'status' => $status,
            'check_in' => in_array($status, [AttendanceStatus::Absent, AttendanceStatus::OnLeave], true)
                ? null
                : ($status === AttendanceStatus::Late ? '09:'.fake()->numberBetween(16, 59) : '0'.fake()->numberBetween(8, 8).':'.fake()->numberBetween(30, 59)),
            'check_out' => in_array($status, [AttendanceStatus::Absent, AttendanceStatus::OnLeave], true)
                ? null
                : '17:'.fake()->numberBetween(0, 45),
        ];
    }
}
