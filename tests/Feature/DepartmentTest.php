<?php

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;

it('creates a department', function () {
    $hr = User::factory()->hrAdmin()->create();

    $this->actingAs($hr)
        ->post(route('departments.store'), [
            'name' => 'Engineering',
            'code' => 'eng',
            'description' => 'Product engineering.',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('departments', [
        'name' => 'Engineering',
        'code' => 'ENG',
    ]);
});

it('requires unique department names and codes', function () {
    $hr = User::factory()->hrAdmin()->create();
    $existing = Department::factory()->create(['name' => 'Design', 'code' => 'DES']);

    $this->actingAs($hr)
        ->post(route('departments.store'), [
            'name' => 'Design',
            'code' => 'DES',
        ])
        ->assertSessionHasErrors(['name', 'code']);

    $this->actingAs($hr)
        ->put(route('departments.update', $existing), [
            'name' => 'Design',
            'code' => 'DES',
            'description' => 'Updated description.',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('departments.show', $existing));

    expect($existing->refresh()->description)->toBe('Updated description.');
});

it('shows a department with its employee count', function () {
    $hr = User::factory()->hrAdmin()->create();
    $department = Department::factory()->create(['name' => 'Marketing']);
    Employee::factory()->count(3)->create(['department_id' => $department->id]);

    $this->actingAs($hr)
        ->get(route('departments.show', $department))
        ->assertOk()
        ->assertSee('Marketing')
        ->assertSee('3')
        ->assertSee('Employees in this department');
});

it('prevents deleting a department that still has employees', function () {
    $hr = User::factory()->hrAdmin()->create();
    $department = Department::factory()->create();
    Employee::factory()->create(['department_id' => $department->id]);

    $this->actingAs($hr)
        ->delete(route('departments.destroy', $department))
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->assertDatabaseHas('departments', ['id' => $department->id]);
});

it('deletes an empty department', function () {
    $hr = User::factory()->hrAdmin()->create();
    $department = Department::factory()->create();

    $this->actingAs($hr)
        ->delete(route('departments.destroy', $department))
        ->assertRedirect(route('departments.index'));

    $this->assertDatabaseMissing('departments', ['id' => $department->id]);
});

it('lists departments with headcounts', function () {
    $hr = User::factory()->hrAdmin()->create();
    $department = Department::factory()->create(['name' => 'Finance']);
    Employee::factory()->count(2)->create(['department_id' => $department->id]);

    $this->actingAs($hr)
        ->get(route('departments.index'))
        ->assertOk()
        ->assertSee('Finance')
        ->assertSee('2');
});
