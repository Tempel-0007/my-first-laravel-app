<?php

use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;

it('renders every HR page', function () {
    $hr = User::factory()->hrAdmin()->create();
    $department = Department::factory()->create();
    $employee = Employee::factory()->create(['department_id' => $department->id]);
    $leave = LeaveRequest::factory()->create(['employee_id' => $employee->id]);
    $record = AttendanceRecord::factory()->create([
        'employee_id' => $employee->id,
        'date' => today(),
    ]);

    $this->actingAs($hr)->get(route('dashboard'))->assertOk();
    $this->actingAs($hr)->get(route('employees.index'))->assertOk();
    $this->actingAs($hr)->get(route('employees.index', ['sort' => 'department', 'direction' => 'desc', 'q' => 'a']))->assertOk();
    $this->actingAs($hr)->get(route('employees.create'))->assertOk();
    $this->actingAs($hr)->get(route('employees.show', $employee))->assertOk();
    $this->actingAs($hr)->get(route('employees.edit', $employee))->assertOk();
    $this->actingAs($hr)->get(route('departments.index'))->assertOk();
    $this->actingAs($hr)->get(route('departments.create'))->assertOk();
    $this->actingAs($hr)->get(route('departments.show', $department))->assertOk();
    $this->actingAs($hr)->get(route('departments.edit', $department))->assertOk();
    $this->actingAs($hr)->get(route('attendance.index'))->assertOk();
    $this->actingAs($hr)->get(route('attendance.create'))->assertOk();
    $this->actingAs($hr)->get(route('attendance.edit', $record))->assertOk();
    $this->actingAs($hr)->get(route('leaves.index'))->assertOk();
    $this->actingAs($hr)->get(route('leaves.index', ['status' => 'pending']))->assertOk();
    $this->actingAs($hr)->get(route('leaves.create'))->assertOk();
    $this->actingAs($hr)->get(route('leaves.show', $leave))->assertOk();
    $this->actingAs($hr)->get(route('reports.index'))->assertOk();
    $this->actingAs($hr)->get(route('settings.index'))->assertOk();
});

it('renders every employee page', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    $leave = LeaveRequest::factory()->create(['employee_id' => $employee->id]);

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
    $this->actingAs($user)->get(route('employees.show', $employee))->assertOk();
    $this->actingAs($user)->get(route('attendance.index'))->assertOk();
    $this->actingAs($user)->get(route('attendance.index', ['month' => today()->format('Y-m')]))->assertOk();
    $this->actingAs($user)->get(route('leaves.index'))->assertOk();
    $this->actingAs($user)->get(route('leaves.create'))->assertOk();
    $this->actingAs($user)->get(route('leaves.show', $leave))->assertOk();
    $this->actingAs($user)->get(route('settings.index'))->assertOk();
});
