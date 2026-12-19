<?php

use App\Models\User;

test('login redirects to the cms login screen', function () {
    $this->get('/login')->assertRedirect(route('cms.login'));
    $this->get('/cms/login')->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create(['role' => 'Customer']);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('home', absolute: false));
});

test('staff cannot sign in through the customer login', function () {
    $staff = User::factory()->create(['role' => 'Admin']);

    $this->post('/login', ['email' => $staff->email, 'password' => 'password'])->assertRedirect(route('login'));

    $this->assertGuest();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});

test('guests are sent to the cms login by default', function () {
    $this->get('/cms/dashboard')->assertRedirect(route('cms.login'));
    $this->get('/confirm-password')->assertRedirect(route('cms.login'));
    $this->get('/verify-email')->assertRedirect(route('cms.login'));
});
