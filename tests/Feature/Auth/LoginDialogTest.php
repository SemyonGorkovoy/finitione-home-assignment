<?php

use App\Models\User;

// The login dialog posts JSON to Fortify's login route. Two-factor
// authentication is off, so Fortify always answers `two_factor: false`.

test('a JSON login logs the user in', function () {
    $user = User::factory()->create();

    $this->postJson(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])
        ->assertOk()
        ->assertExactJson(['two_factor' => false]);

    $this->assertAuthenticatedAs($user);
});

test('a JSON login with a wrong password is a 422 on email', function () {
    $user = User::factory()->create();

    $this->postJson(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    $this->assertGuest();
});
