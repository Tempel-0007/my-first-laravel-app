<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function accountPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Casey Morgan',
        'email' => 'casey@example.com',
        'role' => Role::Employee->value,
        'password' => 'strong-password',
        'password_confirmation' => 'strong-password',
    ], $overrides);
}

it('shows the account list to HR and super admins', function () {
    $hr = User::factory()->hrAdmin()->create(['name' => 'HR Person']);
    User::factory()->create(['name' => 'Regular Employee']);

    $this->actingAs($hr)
        ->get(route('users.index'))
        ->assertOk()
        ->assertSee('User accounts')
        ->assertSee('HR Person')
        ->assertSee('Regular Employee');
});

it('prevents employees from managing accounts', function () {
    $employee = User::factory()->create();

    $this->actingAs($employee)->get(route('users.index'))->assertForbidden();
    $this->actingAs($employee)->get(route('users.create'))->assertForbidden();
    $this->actingAs($employee)->post(route('users.store'), accountPayload())->assertForbidden();
    $this->actingAs($employee)->patch(route('users.status', User::factory()->create()))->assertForbidden();
});

it('lets HR create employee accounts', function () {
    $hr = User::factory()->hrAdmin()->create();

    $this->actingAs($hr)
        ->post(route('users.store'), accountPayload())
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('success');

    $account = User::where('email', 'casey@example.com')->firstOrFail();

    expect($account->role)->toBe(Role::Employee)
        ->and($account->is_active)->toBeTrue()
        ->and(Hash::check('strong-password', $account->password))->toBeTrue();
});

it('does not let HR create privileged accounts', function () {
    $hr = User::factory()->hrAdmin()->create();

    $this->actingAs($hr)
        ->post(route('users.store'), accountPayload(['role' => Role::HrAdmin->value]))
        ->assertSessionHasErrors('role');

    $this->actingAs($hr)
        ->post(route('users.store'), accountPayload([
            'email' => 'admin2@example.com',
            'role' => Role::SuperAdmin->value,
        ]))
        ->assertSessionHasErrors('role');

    $this->actingAs($hr)
        ->get(route('users.create'))
        ->assertOk()
        ->assertSee('value="employee"', false)
        ->assertDontSee('value="hr_admin"', false)
        ->assertDontSee('value="super_admin"', false);
});

it('lets a super admin create HR and super admin accounts', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->post(route('users.store'), accountPayload([
            'name' => 'New HR',
            'email' => 'newhr@example.com',
            'role' => Role::HrAdmin->value,
        ]))
        ->assertRedirect(route('users.index'));

    $this->actingAs($admin)
        ->post(route('users.store'), accountPayload([
            'name' => 'New Admin',
            'email' => 'newadmin@example.com',
            'role' => Role::SuperAdmin->value,
        ]))
        ->assertRedirect(route('users.index'));

    expect(User::where('email', 'newhr@example.com')->firstOrFail()->role)->toBe(Role::HrAdmin)
        ->and(User::where('email', 'newadmin@example.com')->firstOrFail()->role)->toBe(Role::SuperAdmin);
});

it('validates new account details', function () {
    $hr = User::factory()->hrAdmin()->create();
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($hr)
        ->post(route('users.store'), [
            'name' => '',
            'email' => 'taken@example.com',
            'role' => 'owner',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])
        ->assertSessionHasErrors(['name', 'email', 'role', 'password']);
});

it('lets HR deactivate and reactivate an employee account', function () {
    $hr = User::factory()->hrAdmin()->create();
    $employee = User::factory()->create();

    $this->actingAs($hr)
        ->patch(route('users.status', $employee))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($employee->refresh()->is_active)->toBeFalse();

    $this->actingAs($hr)
        ->patch(route('users.status', $employee))
        ->assertRedirect();

    expect($employee->refresh()->is_active)->toBeTrue();
});

it('prevents HR from deactivating super admins', function () {
    $hr = User::factory()->hrAdmin()->create();
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($hr)
        ->patch(route('users.status', $admin))
        ->assertForbidden();

    expect($admin->refresh()->is_active)->toBeTrue();
});

it('prevents users from deactivating their own account', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->patch(route('users.status', $admin))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($admin->refresh()->is_active)->toBeTrue();
});

it('lets a super admin deactivate an HR account', function () {
    $admin = User::factory()->superAdmin()->create();
    $hr = User::factory()->hrAdmin()->create();

    $this->actingAs($admin)
        ->patch(route('users.status', $hr))
        ->assertRedirect();

    expect($hr->refresh()->is_active)->toBeFalse();
});

it('blocks deactivated accounts from signing in', function () {
    $user = User::factory()->deactivated()->create([
        'email' => 'inactive@example.com',
        'password' => 'password',
    ]);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => 'inactive@example.com',
            'password' => 'password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('signs out an account that was deactivated mid-session', function () {
    $user = User::factory()->deactivated()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
});

it('filters accounts by search and status', function () {
    $hr = User::factory()->hrAdmin()->create(['email' => 'current.hr@example.com']);
    User::factory()->create(['name' => 'Active Person', 'email' => 'active@example.com']);
    User::factory()->deactivated()->create(['name' => 'Hidden Person', 'email' => 'hidden@example.com']);

    $this->actingAs($hr)
        ->get(route('users.index', ['status' => 'inactive']))
        ->assertOk()
        ->assertSee('Hidden Person')
        ->assertDontSee('active@example.com');

    $this->actingAs($hr)
        ->get(route('users.index', ['q' => 'Active Person']))
        ->assertOk()
        ->assertSee('Active Person')
        ->assertDontSee('Hidden Person');
});
