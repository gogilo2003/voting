<?php

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\Hash;

function identifierUser(array $attributes = []): User
{
    return User::forceCreate(array_merge([
        'name' => 'Test Voter',
        'email' => 'voter@example.com',
        'phone' => '0700000000',
        'email_verified_at' => now(),
        'password' => Hash::make('password'),
    ], $attributes));
}

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using their email address', function () {
    $user = identifierUser();

    $response = $this->post('/login', [
        'identifier' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(RouteServiceProvider::HOME);
});

test('users can authenticate using their phone number', function () {
    $user = identifierUser([
        'email' => null,
        'phone' => '0712345678',
    ]);

    $response = $this->post('/login', [
        'identifier' => '0712345678',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(RouteServiceProvider::HOME);

    $this->post('/logout');

    $response = $this->post('/login', [
        'identifier' => '+254712345678',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(RouteServiceProvider::HOME);
});

test('users cannot authenticate with invalid password', function () {
    $user = identifierUser();

    $this->post('/login', [
        'identifier' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});
