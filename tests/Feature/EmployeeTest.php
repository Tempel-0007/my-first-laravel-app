<?php

use App\Enums\EmploymentStatus;
use App\Enums\Role;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function employeePayload(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Nora',
        'last_name' => 'Fischer',
        'email' => 'nora.fischer@example.com',
        'phone' => '+1 (555) 010-2030',
        'gender' => 'female',
        'date_of_birth' => '1991-04-12',
        'address' => '12 Rose Avenue, Portland, OR',
        'department_id' => Department::factory()->create()->id,
        'job_title' => 'Software Engineer',
        'joining_date' => today()->subMonth()->toDateString(),
        'employment_status' => EmploymentStatus::Active->value,
        'emergency_contact' => 'Erin Fischer · +1 (555) 010-9999',
    ], $overrides);
}

it('creates an employee with an automatically generated employee id', function () {
    $hr = User::factory()->hrAdmin()->create();

    $this->actingAs($hr)
        ->post(route('employees.store'), employeePayload())
        ->assertRedirect();

    $employee = Employee::where('email', 'nora.fischer@example.com')->firstOrFail();

    expect($employee->employee_number)->toBe('EMP-0001')
        ->and($employee->employment_status)->toBe(EmploymentStatus::Active);

    $this->actingAs($hr)
        ->post(route('employees.store'), employeePayload([
            'email' => 'second@example.com',
            'first_name' => 'Sam',
        ]));

    expect(Employee::where('email', 'second@example.com')->firstOrFail()->employee_number)->toBe('EMP-0002');
});

it('creates a login account when requested', function () {
    $hr = User::factory()->hrAdmin()->create();

    $this->actingAs($hr)->post(route('employees.store'), employeePayload([
        'create_account' => '1',
        'password' => 'strong-password',
        'password_confirmation' => 'strong-password',
    ]));

    $employee = Employee::where('email', 'nora.fischer@example.com')->firstOrFail();
    $account = User::where('email', 'nora.fischer@example.com')->firstOrFail();

    expect($account->role)->toBe(Role::Employee)
        ->and($employee->user_id)->toBe($account->id);
});

it('validates required employee fields and duplicate emails', function () {
    $hr = User::factory()->hrAdmin()->create();
    Employee::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($hr)
        ->post(route('employees.store'), [
            'email' => 'taken@example.com',
            'employment_status' => 'not-a-status',
        ])
        ->assertSessionHasErrors(['first_name', 'last_name', 'email', 'job_title', 'joining_date', 'employment_status']);
});

it('requires a password when creating an account', function () {
    $hr = User::factory()->hrAdmin()->create();

    $this->actingAs($hr)
        ->post(route('employees.store'), employeePayload(['create_account' => '1']))
        ->assertSessionHasErrors('password');
});

it('rejects non-image profile uploads', function () {
    $hr = User::factory()->hrAdmin()->create();

    $this->actingAs($hr)
        ->post(route('employees.store'), employeePayload([
            'profile_photo' => UploadedFile::fake()->create('resume.pdf', 120, 'application/pdf'),
        ]))
        ->assertSessionHasErrors('profile_photo');
});

it('stores a profile photo on the public disk', function () {
    Storage::fake('public');

    $hr = User::factory()->hrAdmin()->create();

    $this->actingAs($hr)->post(route('employees.store'), employeePayload([
        'profile_photo' => UploadedFile::fake()->image('avatar.jpg', 200, 200),
    ]));

    $employee = Employee::where('email', 'nora.fischer@example.com')->firstOrFail();

    expect($employee->profile_photo)->not->toBeNull();
    Storage::disk('public')->assertExists($employee->profile_photo);
});

it('updates an employee', function () {
    $hr = User::factory()->hrAdmin()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($hr)
        ->put(route('employees.update', $employee), employeePayload([
            'email' => $employee->email,
            'first_name' => 'Updated',
            'job_title' => 'Staff Engineer',
        ]))
        ->assertRedirect(route('employees.show', $employee));

    expect($employee->refresh())
        ->first_name->toBe('Updated')
        ->job_title->toBe('Staff Engineer')
        ->employee_number->toBe($employee->employee_number);
});

it('deletes an employee', function () {
    $hr = User::factory()->hrAdmin()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($hr)
        ->delete(route('employees.destroy', $employee))
        ->assertRedirect(route('employees.index'));

    $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
});

it('filters the directory by search, department and status', function () {
    $hr = User::factory()->hrAdmin()->create();
    $engineering = Department::factory()->create(['name' => 'Engineering']);
    $finance = Department::factory()->create(['name' => 'Finance']);

    Employee::factory()->create([
        'first_name' => 'Aaron',
        'last_name' => 'Stone',
        'department_id' => $engineering->id,
        'employment_status' => EmploymentStatus::Active,
    ]);

    Employee::factory()->inactive()->create([
        'first_name' => 'Bianca',
        'last_name' => 'Reyes',
        'department_id' => $finance->id,
    ]);

    $this->actingAs($hr)
        ->get(route('employees.index', ['q' => 'Aaron']))
        ->assertOk()
        ->assertSee('Aaron Stone')
        ->assertDontSee('Bianca Reyes');

    $this->actingAs($hr)
        ->get(route('employees.index', ['department' => $finance->id]))
        ->assertOk()
        ->assertSee('Bianca Reyes')
        ->assertDontSee('Aaron Stone');

    $this->actingAs($hr)
        ->get(route('employees.index', ['status' => 'inactive']))
        ->assertOk()
        ->assertSee('Bianca Reyes')
        ->assertDontSee('Aaron Stone');
});

it('sorts the directory by name', function () {
    $hr = User::factory()->hrAdmin()->create();

    Employee::factory()->create(['first_name' => 'Zoe', 'last_name' => 'Ames']);
    Employee::factory()->create(['first_name' => 'Aaron', 'last_name' => 'Vale']);

    $this->actingAs($hr)
        ->get(route('employees.index', ['sort' => 'first_name', 'direction' => 'asc']))
        ->assertOk()
        ->assertSeeInOrder(['Aaron Vale', 'Zoe Ames']);
});

it('exports the employee directory to csv', function () {
    $hr = User::factory()->hrAdmin()->create();
    Employee::factory()->create([
        'first_name' => 'Export',
        'last_name' => 'Person',
        'email' => 'export.person@example.com',
        'employee_number' => 'EMP-9001',
    ]);

    $response = $this->actingAs($hr)->get(route('employees.export'));

    $response->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8')
        ->assertDownload('employees-'.today()->toDateString().'.csv');

    $content = $response->streamedContent();

    expect($content)->toContain('Employee ID')
        ->toContain('EMP-9001')
        ->toContain('export.person@example.com');
});

it('shows the employee profile with related records', function () {
    $hr = User::factory()->hrAdmin()->create();
    $employee = Employee::factory()->create([
        'first_name' => 'Profile',
        'last_name' => 'Person',
        'job_title' => 'Product Manager',
    ]);

    $this->actingAs($hr)
        ->get(route('employees.show', $employee))
        ->assertOk()
        ->assertSee('Profile Person')
        ->assertSee('Product Manager')
        ->assertSee('Employment details');
});

it('shows empty states when the directory has no employees', function () {
    $hr = User::factory()->hrAdmin()->create();

    $this->actingAs($hr)
        ->get(route('employees.index'))
        ->assertOk()
        ->assertSee('Your directory is empty');
});
