<?php

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Engineering', 'Product', 'Design', 'Marketing', 'Sales',
            'People Operations', 'Finance', 'Customer Success', 'Legal', 'Operations',
        ]);

        return [
            'name' => $name,
            'code' => Str::upper(Str::substr(Str::slug($name, ''), 0, 6)),
            'description' => fake()->sentence(12),
        ];
    }
}
