<?php

use App\Enums\LeaveStatus;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;

function leavePayload(array $overrides = []): array
{
    return array_merge([
        'leave_type' => 'annual',
        'start_date' => today()->addDays(5)->toDateString(),
        'end_date' => today()->addDays(7)->toDateString(),
        'reason' => 'Family trip booked several months ago.',
    ], $overrides);
}

it('lets an employee submit a leave request for themselves', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    $other = Employee::factory()->create();

    $this->actingAs($user)
        ->post(route('leaves.store'), leavePayload([
            'employee_id' => $other->id,
            'leave_type' => 'sick',
        ]))
        ->assertRedirect();

    $leave = LeaveRequest::firstOrFail();

    expect($leave->employee_id)->toBe($employee->id)
        ->and($leave->status)->toBe(LeaveStatus::Pending)
        ->and($leave->days_requested)->toBe(3);
});

it('lets HR submit leave on behalf of an employee', function () {
    $hr = User::factory()->hrAdmin()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($hr)
        ->post(route('leaves.store'), leavePayload(['employee_id' => $employee->id]))
        ->assertRedirect();

    expect(LeaveRequest::firstOrFail()->employee_id)->toBe($employee->id);
});

it('validates leave dates, reason, and leave type', function () {
    $user = User::factory()->create();
    Employee::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->post(route('leaves.store'), leavePayload([
            'leave_type' => 'holiday',
            'start_date' => today()->addDays(5)->toDateString(),
            'end_date' => today()->addDays(2)->toDateString(),
            'reason' => 'short',
        ]))
        ->assertSessionHasErrors(['leave_type', 'end_date', 'reason']);

    $this->actingAs($user)
        ->post(route('leaves.store'), leavePayload([
            'start_date' => today()->subDay()->toDateString(),
        ]))
        ->assertSessionHasErrors('start_date');
});

it('rejects overlapping leave requests', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);

    LeaveRequest::factory()->create([
        'employee_id' => $employee->id,
        'start_date' => today()->addDays(3),
        'end_date' => today()->addDays(8),
        'status' => LeaveStatus::Pending,
    ]);

    $this->actingAs($user)
        ->post(route('leaves.store'), leavePayload([
            'start_date' => today()->addDays(6)->toDateString(),
            'end_date' => today()->addDays(10)->toDateString(),
        ]))
        ->assertSessionHasErrors('start_date');

    expect(LeaveRequest::count())->toBe(1);
});

it('lets HR approve a pending request', function () {
    $hr = User::factory()->hrAdmin()->create();
    $leave = LeaveRequest::factory()->create(['status' => LeaveStatus::Pending]);

    $this->actingAs($hr)
        ->post(route('leaves.approve', $leave), ['review_note' => 'Enjoy the break.'])
        ->assertRedirect();

    $leave->refresh();

    expect($leave->status)->toBe(LeaveStatus::Approved)
        ->and($leave->reviewed_by)->toBe($hr->id)
        ->and($leave->reviewed_at)->not->toBeNull()
        ->and($leave->review_note)->toBe('Enjoy the break.');
});

it('lets HR reject a pending request', function () {
    $hr = User::factory()->hrAdmin()->create();
    $leave = LeaveRequest::factory()->create(['status' => LeaveStatus::Pending]);

    $this->actingAs($hr)
        ->post(route('leaves.reject', $leave))
        ->assertRedirect();

    expect($leave->refresh()->status)->toBe(LeaveStatus::Rejected);
});

it('does not allow review of an already reviewed request', function () {
    $hr = User::factory()->hrAdmin()->create();
    $leave = LeaveRequest::factory()->approved()->create();

    $this->actingAs($hr)
        ->post(route('leaves.approve', $leave))
        ->assertForbidden();
});

it('shows employees only their own leave requests', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    $other = Employee::factory()->create();

    LeaveRequest::factory()->create([
        'employee_id' => $employee->id,
        'reason' => 'My own private reason',
    ]);
    LeaveRequest::factory()->create([
        'employee_id' => $other->id,
        'reason' => 'Somebody else reason',
    ]);

    $this->actingAs($user)
        ->get(route('leaves.index'))
        ->assertOk()
        ->assertSee('My own private reason')
        ->assertDontSee('Somebody else reason');
});

it('lets an employee withdraw a pending request', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    $leave = LeaveRequest::factory()->create([
        'employee_id' => $employee->id,
        'status' => LeaveStatus::Pending,
    ]);

    $this->actingAs($user)
        ->delete(route('leaves.destroy', $leave))
        ->assertRedirect(route('leaves.index'));

    $this->assertDatabaseMissing('leave_requests', ['id' => $leave->id]);
});

it('does not let an employee withdraw an approved request', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    $leave = LeaveRequest::factory()->approved()->create(['employee_id' => $employee->id]);

    $this->actingAs($user)
        ->delete(route('leaves.destroy', $leave))
        ->assertForbidden();

    $this->assertDatabaseHas('leave_requests', ['id' => $leave->id]);
});

it('shows the leave request detail to its owner and HR', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    $leave = LeaveRequest::factory()->create([
        'employee_id' => $employee->id,
        'reason' => 'A detailed reason for the leave request.',
    ]);

    $this->actingAs($user)
        ->get(route('leaves.show', $leave))
        ->assertOk()
        ->assertSee('A detailed reason for the leave request.');

    $this->actingAs(User::factory()->hrAdmin()->create())
        ->get(route('leaves.show', $leave))
        ->assertOk();
});
