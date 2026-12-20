<?php

use App\Models\User;

test('login redirects to the cms login screen', function () {
    $this->get('/login')->assertRedirect(route('cms.login'));
    $this->get('/cms/login')->assertOk();
});

test('staff can sign in, customers cannot', function () {
    $customer = User::factory()->create(['role' => 'Customer']);
    $this->post('/cms/login', ['email' => $customer->email, 'password' => 'password'])->assertRedirect(route('cms.login'));
    $this->assertGuest();

    $staff = User::factory()->create(['role' => 'Admin']);
    $this->post('/cms/login', ['email' => $staff->email, 'password' => 'wrong-password'])->assertRedirect(route('cms.login'));
    $this->assertGuest();

    $this->post('/cms/login', ['email' => $staff->email, 'password' => 'password'])->assertRedirect(route('cms.dashboard'));
    $this->assertAuthenticated();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect(route('cms.login'));
});

test('guests are sent to the cms login by default', function () {
    $this->get('/cms/dashboard')->assertRedirect(route('cms.login'));
    $this->get('/confirm-password')->assertRedirect(route('cms.login'));
    $this->get('/verify-email')->assertRedirect(route('cms.login'));
});
