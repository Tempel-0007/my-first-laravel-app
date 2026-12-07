<?php

use App\Enums\AttendanceStatus;
use App\Enums\LeaveStatus;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;

it('shows live organisation statistics on the HR dashboard', function () {
    $hr = User::factory()->hrAdmin()->create();
    $department = Department::factory()->create(['name' => 'Engineering']);
    $employee = Employee::factory()->create([
        'department_id' => $department->id,
        'first_name' => 'Live',
        'last_name' => 'Employee',
        'date_of_birth' => today()->addDays(3)->subYears(30),
    ]);

    LeaveRequest::factory()->approved()->create([
        'employee_id' => $employee->id,
        'start_date' => today()->subDay(),
        'end_date' => today()->addDay(),
        'status' => LeaveStatus::Approved,
    ]);

    $this->actingAs($hr)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Total employees')
        ->assertSee('Active employees')
        ->assertSee('On leave today')
        ->assertSee('Live Employee')
        ->assertSee('Engineering')
        ->assertSee('Upcoming birthdays');
});

it('shows empty states on a fresh HR dashboard', function () {
    $hr = User::factory()->hrAdmin()->create();

    $this->actingAs($hr)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('No employee history yet')
        ->assertSee('No departments yet')
        ->assertSee('No activity yet');
});

it('shows the personal dashboard for employees', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);

    AttendanceRecord::factory()->create([
        'employee_id' => $employee->id,
        'date' => today(),
        'status' => AttendanceStatus::Present,
        'check_in' => '09:00',
        'check_out' => '17:00',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Days present')
        ->assertSee('Today')
        ->assertSee('Recent attendance')
        ->assertDontSee('Total employees');
});

it('prompts employees without a linked profile to contact HR', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee("isn't linked yet", false);
});

it('renders the monthly report with attendance and leave data', function () {
    $hr = User::factory()->hrAdmin()->create();
    $employee = Employee::factory()->create([
        'first_name' => 'Report',
        'last_name' => 'Subject',
    ]);

    AttendanceRecord::factory()->create([
        'employee_id' => $employee->id,
        'date' => today(),
        'status' => AttendanceStatus::Present,
        'check_in' => '09:00',
        'check_out' => '17:00',
    ]);

    LeaveRequest::factory()->approved()->create([
        'employee_id' => $employee->id,
        'start_date' => today(),
        'end_date' => today()->addDay(),
    ]);

    $this->actingAs($hr)
        ->get(route('reports.index', ['month' => today()->format('Y-m')]))
        ->assertOk()
        ->assertSee('Attendance summary')
        ->assertSee('Report Subject')
        ->assertSee('Leave by status');
});

it('exports monthly attendance and leave reports', function () {
    $hr = User::factory()->hrAdmin()->create();
    $employee = Employee::factory()->create(['first_name' => 'Export', 'last_name' => 'Report']);

    AttendanceRecord::factory()->create([
        'employee_id' => $employee->id,
        'date' => today(),
        'status' => AttendanceStatus::Present,
    ]);

    LeaveRequest::factory()->approved()->create([
        'employee_id' => $employee->id,
        'start_date' => today(),
        'end_date' => today(),
    ]);

    $month = today()->format('Y-m');

    $attendance = $this->actingAs($hr)->get(route('reports.attendance.export', ['month' => $month]));
    $attendance->assertOk()->assertDownload("attendance-{$month}.csv");
    expect($attendance->streamedContent())->toContain('Export Report');

    $leave = $this->actingAs($hr)->get(route('reports.leaves.export', ['month' => $month]));
    $leave->assertOk()->assertDownload("leave-{$month}.csv");
    expect($leave->streamedContent())->toContain('Export Report');
});

it('shows an empty state on the reports page when there is no data', function () {
    $hr = User::factory()->hrAdmin()->create();

    $this->actingAs($hr)
        ->get(route('reports.index'))
        ->assertOk()
        ->assertSee('No attendance data for')
        ->assertSee('No leave requests this month');
});
