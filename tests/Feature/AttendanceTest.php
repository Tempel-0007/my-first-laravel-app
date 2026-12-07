<?php

use App\Enums\AttendanceStatus;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;

it('allows HR to record attendance', function () {
    $hr = User::factory()->hrAdmin()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($hr)
        ->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'date' => today()->toDateString(),
            'check_in' => '09:00',
            'check_out' => '17:30',
            'status' => 'present',
            'notes' => 'On time.',
        ])
        ->assertRedirect(route('attendance.index', ['date' => today()->toDateString()]));

    $record = AttendanceRecord::firstOrFail();

    expect($record->employee_id)->toBe($employee->id)
        ->and($record->status)->toBe(AttendanceStatus::Present)
        ->and($record->worked_hours)->toBe(8.5);
});

it('prevents duplicate attendance records for the same employee and date', function () {
    $hr = User::factory()->hrAdmin()->create();
    $employee = Employee::factory()->create();

    AttendanceRecord::factory()->create([
        'employee_id' => $employee->id,
        'date' => today(),
    ]);

    $this->actingAs($hr)
        ->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'date' => today()->toDateString(),
            'status' => 'present',
        ])
        ->assertSessionHasErrors('date');

    expect(AttendanceRecord::count())->toBe(1);
});

it('validates check-out after check-in and future dates', function () {
    $hr = User::factory()->hrAdmin()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($hr)
        ->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'date' => today()->toDateString(),
            'check_in' => '17:00',
            'check_out' => '09:00',
            'status' => 'present',
        ])
        ->assertSessionHasErrors('check_out');

    $this->actingAs($hr)
        ->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'date' => today()->addDay()->toDateString(),
            'status' => 'present',
        ])
        ->assertSessionHasErrors('date');
});

it('calculates worked hours from the times', function () {
    $record = AttendanceRecord::factory()->make([
        'check_in' => '09:15',
        'check_out' => '18:00',
    ]);

    expect($record->worked_hours)->toBe(8.75);

    $record->check_out = null;

    expect($record->worked_hours)->toBeNull();
});

it('shows employees only their own attendance records', function () {
    $firstUser = User::factory()->create();
    $firstEmployee = Employee::factory()->create(['user_id' => $firstUser->id]);
    $secondEmployee = Employee::factory()->create();

    AttendanceRecord::factory()->create([
        'employee_id' => $firstEmployee->id,
        'date' => today(),
        'notes' => 'Alpha record',
        'status' => AttendanceStatus::Present,
    ]);

    AttendanceRecord::factory()->create([
        'employee_id' => $secondEmployee->id,
        'date' => today(),
        'notes' => 'Beta record',
        'status' => AttendanceStatus::Present,
    ]);

    $this->actingAs($firstUser)
        ->get(route('attendance.index'))
        ->assertOk()
        ->assertSee('Alpha record')
        ->assertDontSee('Beta record');
});

it('shows HR the daily overview for all employees', function () {
    $hr = User::factory()->hrAdmin()->create();
    $firstEmployee = Employee::factory()->create(['first_name' => 'Iris', 'last_name' => 'Quinn']);
    $secondEmployee = Employee::factory()->create(['first_name' => 'Owen', 'last_name' => 'Park']);

    AttendanceRecord::factory()->create([
        'employee_id' => $firstEmployee->id,
        'date' => today(),
        'status' => AttendanceStatus::Present,
    ]);
    AttendanceRecord::factory()->create([
        'employee_id' => $secondEmployee->id,
        'date' => today(),
        'status' => AttendanceStatus::Late,
    ]);

    $this->actingAs($hr)
        ->get(route('attendance.index', ['date' => today()->toDateString()]))
        ->assertOk()
        ->assertSee('Iris Quinn')
        ->assertSee('Owen Park')
        ->assertSee('Attendance records');
});

it('only shows records for the selected date', function () {
    $hr = User::factory()->hrAdmin()->create();
    $todayEmployee = Employee::factory()->create(['first_name' => 'Today', 'last_name' => 'Person']);
    $yesterdayEmployee = Employee::factory()->create(['first_name' => 'Yesterday', 'last_name' => 'Person']);

    AttendanceRecord::factory()->create(['employee_id' => $todayEmployee->id, 'date' => today()]);
    AttendanceRecord::factory()->create(['employee_id' => $yesterdayEmployee->id, 'date' => today()->subDay()]);

    $this->actingAs($hr)
        ->get(route('attendance.index', ['date' => today()->toDateString()]))
        ->assertOk()
        ->assertSee('Today Person')
        ->assertDontSee('Yesterday Person');
});

it('prevents employees from updating or deleting attendance', function () {
    $user = User::factory()->create();
    Employee::factory()->create(['user_id' => $user->id]);
    $record = AttendanceRecord::factory()->create();

    $this->actingAs($user)->get(route('attendance.edit', $record))->assertForbidden();
    $this->actingAs($user)->put(route('attendance.update', $record), [
        'employee_id' => $record->employee_id,
        'date' => $record->date->toDateString(),
        'status' => 'present',
    ])->assertForbidden();
    $this->actingAs($user)->delete(route('attendance.destroy', $record))->assertForbidden();
});
