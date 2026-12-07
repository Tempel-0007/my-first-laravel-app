<?php

use App\Models\User;

it('redirects guests to the login page', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('shows the login page', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Sign in to your workspace');
});

it('authenticates a user with valid credentials', function () {
    $user = User::factory()->hrAdmin()->create([
        'email' => 'hr@example.com',
        'password' => 'correct-password',
    ]);

    $this->post(route('login.store'), [
        'email' => 'hr@example.com',
        'password' => 'correct-password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('rejects invalid credentials', function () {
    User::factory()->create(['email' => 'user@example.com']);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => 'user@example.com',
            'password' => 'wrong-password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('validates the login form', function () {
    $this->post(route('login.store'), [])
        ->assertSessionHasErrors(['email', 'password']);
});

it('logs out the authenticated user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('redirects authenticated users away from the login page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('login'))->assertRedirect(route('dashboard'));
});
