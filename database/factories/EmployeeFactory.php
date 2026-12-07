<?php

namespace Database\Factories;

use App\Enums\EmploymentStatus;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $joinedAt = fake()->dateTimeBetween('-4 years', 'now');
        $firstName = fake()->firstName();
        $lastName = fake()->lastName();

        return [
            'department_id' => Department::factory(),
            'employee_number' => 'EMP-'.fake()->unique()->numerify('####'),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => strtolower($firstName.'.'.$lastName).'.'.fake()->unique()->numerify('###').'@example.com',
            'phone' => fake()->numerify('+1 (###) ###-####'),
            'gender' => fake()->randomElement(['male', 'female', 'non_binary', 'prefer_not_to_say']),
            'date_of_birth' => fake()->dateTimeBetween('-60 years', '-22 years'),
            'address' => fake()->streetAddress().', '.fake()->city().', '.fake()->stateAbbr(),
            'job_title' => fake()->randomElement([
                'Software Engineer', 'Senior Software Engineer', 'Product Manager', 'Designer',
                'Marketing Specialist', 'Account Executive', 'People Partner', 'Financial Analyst',
                'Support Lead', 'Engineering Manager',
            ]),
            'joining_date' => $joinedAt,
            'employment_status' => EmploymentStatus::Active,
            'emergency_contact' => fake()->name().' · '.fake()->numerify('+1 (###) ###-####'),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'employment_status' => EmploymentStatus::Inactive,
        ]);
    }

    public function onLeave(): static
    {
        return $this->state(fn (array $attributes) => [
            'employment_status' => EmploymentStatus::OnLeave,
        ]);
    }
}
