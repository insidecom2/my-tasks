<?php

use App\Enums\SystemRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('the interactive command creates an unverified ordinary user with a hashed password', function () {
    $this->artisan('app:create-local-user')
        ->expectsQuestion('Name', 'Example User')
        ->expectsQuestion('Email', 'USER@example.com')
        ->expectsQuestion('Initial password', 'a-secure-password')
        ->expectsQuestion('Confirm initial password', 'a-secure-password')
        ->assertSuccessful();

    $user = User::where('email', 'user@example.com')->firstOrFail();
    expect($user->role)->toBe(SystemRole::User)
        ->and($user->email_verified_at)->toBeNull()
        ->and(Hash::check('a-secure-password', $user->password))->toBeTrue();
});

test('the command rejects mismatched passwords without creating a user', function () {
    $this->artisan('app:create-local-user')
        ->expectsQuestion('Name', 'Example User')
        ->expectsQuestion('Email', 'user@example.com')
        ->expectsQuestion('Initial password', 'a-secure-password')
        ->expectsQuestion('Confirm initial password', 'different-password')
        ->assertFailed();

    $this->assertDatabaseCount('users', 0);
});
