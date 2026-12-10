<?php

use App\Models\User;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

// The live demo has one shared account. Nothing may create another one, or
// change or delete that one, or a visitor could lock everyone else out.

test('no route can create, change or delete an account', function (string $name) {
    expect(Route::has($name))->toBeFalse();
})->with([
    'sign up' => 'register.store',
    'forgot password' => 'password.email',
    'reset password' => 'password.update',
    'change password' => 'user-password.update',
    'change name or email' => 'profile.update',
    'delete account' => 'profile.destroy',
    'security settings' => 'security.edit',
    'enable two-factor' => 'two-factor.enable',
    'two-factor challenge' => 'two-factor.login',
]);

test('no passkey routes exist', function () {
    $passkeyRoutes = collect(Route::getRoutes()->getRoutes())
        ->map(fn (RouteDefinition $route) => $route->uri())
        ->filter(fn (string $uri) => str_contains($uri, 'passkey'));

    expect($passkeyRoutes)->toBeEmpty();
});

test('signing up creates no account', function () {
    $this->post('/register', [
        'name' => 'Stray Visitor',
        'email' => 'stray@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    expect(User::query()->count())->toBe(0);
});

test('the account can be neither changed nor deleted', function () {
    $user = User::factory()->create(['email' => 'test@example.com']);

    $this->actingAs($user)
        ->patch('/settings/profile', ['name' => 'Changed', 'email' => 'changed@example.com'])
        ->assertMethodNotAllowed();

    $this->actingAs($user)
        ->delete('/settings/profile', ['password' => 'password'])
        ->assertMethodNotAllowed();

    $this->actingAs($user)
        ->put('/settings/password', ['current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
        ->assertNotFound();

    expect($user->fresh())
        ->not->toBeNull()
        ->name->toBe($user->name)
        ->email->toBe('test@example.com');
});

test('the profile page shows the account read-only', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('settings/profile'));
});
