<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\EmploymentStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\Role;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $departments = collect([
            ['name' => 'Engineering', 'code' => 'ENG', 'description' => 'Product engineering, platform and infrastructure.'],
            ['name' => 'Product', 'code' => 'PROD', 'description' => 'Product strategy, research and delivery.'],
            ['name' => 'Design', 'code' => 'DES', 'description' => 'Product design, brand and design systems.'],
            ['name' => 'Marketing', 'code' => 'MKT', 'description' => 'Brand, content, demand generation and communications.'],
            ['name' => 'Sales', 'code' => 'SALES', 'description' => 'New business, account management and partnerships.'],
            ['name' => 'People Operations', 'code' => 'POPS', 'description' => 'Talent, culture, workplace and people programmes.'],
            ['name' => 'Finance', 'code' => 'FIN', 'description' => 'Accounting, planning and commercial operations.'],
            ['name' => 'Customer Success', 'code' => 'CS', 'description' => 'Onboarding, support and customer outcomes.'],
        ])->map(fn (array $department): Department => Department::updateOrCreate(
            ['code' => $department['code']],
            $department
        ));

        $admin = User::updateOrCreate(
            ['email' => 'admin@northwind.test'],
            ['name' => 'Avery Cole', 'password' => 'password', 'role' => Role::SuperAdmin],
        );

        $hrUser = User::updateOrCreate(
            ['email' => 'hr@northwind.test'],
            ['name' => 'Jordan Blake', 'password' => 'password', 'role' => Role::HrAdmin],
        );

        $mayaUser = User::updateOrCreate(
            ['email' => 'maya@northwind.test'],
            ['name' => 'Maya Chen', 'password' => 'password', 'role' => Role::Employee],
        );

        $hrEmployee = Employee::firstOrCreate(
            ['email' => 'hr@northwind.test'],
            [
                'user_id' => $hrUser->id,
                'department_id' => $departments->firstWhere('code', 'POPS')->id,
                'employee_number' => 'EMP-0001',
                'first_name' => 'Jordan',
                'last_name' => 'Blake',
                'phone' => '+1 (415) 555-0114',
                'gender' => 'female',
                'date_of_birth' => '1989-09-12',
                'address' => '1 Market Street, San Francisco, CA',
                'job_title' => 'People Operations Lead',
                'joining_date' => today()->subYears(4)->subMonths(2),
                'employment_status' => EmploymentStatus::Active,
                'emergency_contact' => 'Sam Blake · +1 (415) 555-0198',
            ],
        );

        $mayaEmployee = Employee::firstOrCreate(
            ['email' => 'maya@northwind.test'],
            [
                'user_id' => $mayaUser->id,
                'department_id' => $departments->firstWhere('code', 'DES')->id,
                'employee_number' => 'EMP-0002',
                'first_name' => 'Maya',
                'last_name' => 'Chen',
                'phone' => '+1 (415) 555-0122',
                'gender' => 'female',
                'date_of_birth' => today()->addDays(6)->subYears(31),
                'address' => '485 Valencia Street, San Francisco, CA',
                'job_title' => 'Senior Product Designer',
                'joining_date' => today()->subYears(2)->subMonths(5),
                'employment_status' => EmploymentStatus::Active,
                'emergency_contact' => 'Daniel Chen · +1 (415) 555-0166',
            ],
        );

        $hrEmployee->update(['user_id' => $hrUser->id]);
        $mayaEmployee->update(['user_id' => $mayaUser->id]);

        if (Employee::query()->count() < 8) {
            $titles = [
                'ENG' => ['Software Engineer', 'Senior Software Engineer', 'Engineering Manager', 'Platform Engineer'],
                'PROD' => ['Product Manager', 'Product Analyst', 'Group Product Manager'],
                'DES' => ['Product Designer', 'Brand Designer', 'Design Lead'],
                'MKT' => ['Marketing Manager', 'Content Strategist', 'Growth Marketer'],
                'SALES' => ['Account Executive', 'Sales Development Rep', 'Sales Director'],
                'POPS' => ['People Partner', 'Talent Partner', 'Workplace Coordinator'],
                'FIN' => ['Financial Analyst', 'Accountant', 'Finance Manager'],
                'CS' => ['Customer Success Manager', 'Support Specialist', 'Implementation Lead'],
            ];

            foreach (range(1, 28) as $index) {
                $department = $departments->random();
                $titleOptions = $titles[$department->code];
                $joinedAt = fake()->dateTimeBetween('-4 years', '-1 week');
                $firstName = fake()->firstName();
                $lastName = fake()->lastName();
                $status = fake()->randomElement([
                    EmploymentStatus::Active,
                    EmploymentStatus::Active,
                    EmploymentStatus::Active,
                    EmploymentStatus::Active,
                    EmploymentStatus::OnLeave,
                    EmploymentStatus::Inactive,
                ]);

                Employee::factory()->create([
                    'department_id' => $department->id,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => strtolower($firstName.'.'.$lastName).'.'.$index.'@northwind.test',
                    'job_title' => fake()->randomElement($titleOptions),
                    'joining_date' => $joinedAt,
                    'employment_status' => $status,
                    'date_of_birth' => fake()->optional(0.85)->dateTimeBetween('-58 years', '-24 years'),
                ]);
            }
        }

        $this->seedAttendance();

        if (LeaveRequest::query()->count() === 0) {
            $employees = Employee::query()->get();

            foreach (range(1, 10) as $index) {
                $start = today()->addDays(fake()->numberBetween(3, 40));
                $days = fake()->numberBetween(1, 4);

                LeaveRequest::factory()->create([
                    'employee_id' => $employees->random()->id,
                    'leave_type' => fake()->randomElement(LeaveType::cases()),
                    'start_date' => $start,
                    'end_date' => $start->copy()->addDays($days - 1),
                    'status' => LeaveStatus::Pending,
                ]);
            }

            foreach (range(1, 6) as $index) {
                $start = today()->subDays(fake()->numberBetween(5, 45));
                $days = fake()->numberBetween(1, 3);

                LeaveRequest::factory()->approved()->create([
                    'employee_id' => $employees->random()->id,
                    'leave_type' => fake()->randomElement([LeaveType::Annual, LeaveType::Sick]),
                    'start_date' => $start,
                    'end_date' => $start->copy()->addDays($days - 1),
                    'reviewed_by' => $admin->id,
                ]);
            }

            LeaveRequest::factory()->rejected()->create([
                'employee_id' => $employees->random()->id,
                'leave_type' => LeaveType::Unpaid,
                'start_date' => today()->addDays(8),
                'end_date' => today()->addDays(10),
                'reviewed_by' => $admin->id,
            ]);

            foreach ([0, 1] as $offset) {
                $employee = $employees->random();

                LeaveRequest::factory()->approved()->create([
                    'employee_id' => $employee->id,
                    'leave_type' => LeaveType::Annual,
                    'start_date' => today()->subDays(1),
                    'end_date' => today()->addDays($offset),
                    'reviewed_by' => $hrUser->id,
                ]);
            }
        }

        $this->command?->info('Seeded '.Department::count().' departments, '.Employee::count().' employees, '.AttendanceRecord::count().' attendance records and '.LeaveRequest::count().' leave requests.');
        $this->command?->info('Demo logins: admin@northwind.test / hr@northwind.test / maya@northwind.test — password: password');
    }

    /**
     * Seed weekday attendance for the last 45 days.
     */
    private function seedAttendance(): void
    {
        $employees = Employee::query()->get();
        $rows = [];
        $now = now();

        for ($daysAgo = 45; $daysAgo >= 0; $daysAgo--) {
            $date = today()->subDays($daysAgo);

            if ($date->isWeekend()) {
                continue;
            }

            foreach ($employees as $employee) {
                if ($employee->employment_status === EmploymentStatus::Inactive) {
                    continue;
                }

                if ($employee->joining_date->gt($date)) {
                    continue;
                }

                if (fake()->boolean(6)) {
                    continue;
                }

                $status = fake()->randomElement([
                    AttendanceStatus::Present,
                    AttendanceStatus::Present,
                    AttendanceStatus::Present,
                    AttendanceStatus::Present,
                    AttendanceStatus::Present,
                    AttendanceStatus::Late,
                    AttendanceStatus::HalfDay,
                    AttendanceStatus::Absent,
                    AttendanceStatus::OnLeave,
                ]);

                $hasTimes = ! in_array($status, [AttendanceStatus::Absent, AttendanceStatus::OnLeave], true);

                $checkIn = match (true) {
                    ! $hasTimes => null,
                    $status === AttendanceStatus::Late => '09:'.str_pad((string) fake()->numberBetween(16, 55), 2, '0', STR_PAD_LEFT),
                    default => '0'.fake()->numberBetween(8, 8).':'.str_pad((string) fake()->numberBetween(30, 59), 2, '0', STR_PAD_LEFT),
                };

                $checkOut = match (true) {
                    ! $hasTimes => null,
                    $status === AttendanceStatus::HalfDay => '13:'.str_pad((string) fake()->numberBetween(0, 30), 2, '0', STR_PAD_LEFT),
                    default => '17:'.str_pad((string) fake()->numberBetween(0, 50), 2, '0', STR_PAD_LEFT),
                };

                $rows[] = [
                    'employee_id' => $employee->id,
                    'date' => $date->toDateString(),
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'status' => $status->value,
                    'notes' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 400) as $chunk) {
            AttendanceRecord::insertOrIgnore($chunk);
        }
    }
}
