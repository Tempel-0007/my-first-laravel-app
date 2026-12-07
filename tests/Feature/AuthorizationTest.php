<?php

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;

function employeeAccount(): array
{
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);

    return [$user, $employee];
}

it('prevents employees from accessing the employee directory', function () {
    [$user] = employeeAccount();

    $this->actingAs($user)->get(route('employees.index'))->assertForbidden();
    $this->actingAs($user)->get(route('employees.create'))->assertForbidden();
    $this->actingAs($user)->get(route('employees.export'))->assertForbidden();
});

it('lets employees view only their own profile', function () {
    [$user, $employee] = employeeAccount();
    $other = Employee::factory()->create();

    $this->actingAs($user)->get(route('employees.show', $employee))->assertOk();
    $this->actingAs($user)->get(route('employees.show', $other))->assertForbidden();
    $this->actingAs($user)->get(route('employees.edit', $employee))->assertForbidden();
});

it('prevents employees from managing departments and reports', function () {
    [$user] = employeeAccount();

    $this->actingAs($user)->get(route('departments.index'))->assertForbidden();
    $this->actingAs($user)->get(route('departments.create'))->assertForbidden();
    $this->actingAs($user)->get(route('reports.index'))->assertForbidden();
});

it('lets employees access their attendance and leave history', function () {
    [$user] = employeeAccount();

    $this->actingAs($user)->get(route('attendance.index'))->assertOk();
    $this->actingAs($user)->get(route('leaves.index'))->assertOk();
});

it('prevents employees from recording attendance or reviewing leave', function () {
    [$user, $employee] = employeeAccount();
    $otherUser = User::factory()->create();
    $otherEmployee = Employee::factory()->create(['user_id' => $otherUser->id]);
    $leave = LeaveRequest::factory()->create(['employee_id' => $otherEmployee->id]);

    $this->actingAs($user)->post(route('attendance.store'), [
        'employee_id' => $employee->id,
        'date' => today()->toDateString(),
        'status' => 'present',
    ])->assertForbidden();

    $this->actingAs($user)->post(route('leaves.approve', $leave))->assertForbidden();
    $this->actingAs($user)->post(route('leaves.reject', $leave))->assertForbidden();
});

it('allows HR to access management modules', function () {
    $hr = User::factory()->hrAdmin()->create();

    $this->actingAs($hr)->get(route('employees.index'))->assertOk();
    $this->actingAs($hr)->get(route('departments.index'))->assertOk();
    $this->actingAs($hr)->get(route('attendance.index'))->assertOk();
    $this->actingAs($hr)->get(route('leaves.index'))->assertOk();
    $this->actingAs($hr)->get(route('reports.index'))->assertOk();
    $this->actingAs($hr)->get(route('settings.index'))->assertOk();
});

it('gives super admins full access', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->get(route('employees.index'))->assertOk();
    $this->actingAs($admin)->get(route('departments.create'))->assertOk();
    $this->actingAs($admin)->get(route('reports.index'))->assertOk();
    $this->actingAs($admin)->get(route('attendance.create'))->assertOk();
});

it('blocks guests from protected routes', function () {
    $this->get(route('employees.index'))->assertRedirect(route('login'));
    $this->get(route('reports.index'))->assertRedirect(route('login'));
    $this->get(route('settings.index'))->assertRedirect(route('login'));
});
