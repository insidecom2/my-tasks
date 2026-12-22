<?php

use App\Enums\SystemRole;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

test('seeding creates an admin who can sign in and does not reset the password on repeat', function () {
    config(['auth.admin_seed.username' => 'ADMIN@example.com', 'auth.admin_seed.password' => 'a-secure-password']);

    $this->seed(AdminUserSeeder::class);
    config(['auth.admin_seed.password' => 'different-password']);
    $this->seed(AdminUserSeeder::class);

    $admin = User::where('email', 'admin@example.com')->firstOrFail();
    expect($admin->role)->toBe(SystemRole::Admin)
        ->and(Str::isUuid($admin->id))->toBeTrue()
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check('a-secure-password', $admin->password))->toBeTrue();
    $this->assertDatabaseCount('users', 1);
    $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'a-secure-password'])
        ->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($admin);
});

test('seeding does not promote an existing user', function () {
    $user = User::factory()->create(['email' => 'admin@example.com']);
    config(['auth.admin_seed.username' => $user->email, 'auth.admin_seed.password' => 'a-secure-password']);

    expect(fn () => $this->seed(AdminUserSeeder::class))->toThrow(RuntimeException::class);

    expect($user->fresh()->role)->toBe(SystemRole::User);
});

test('seeding requires a valid email and password', function ($username, $password) {
    config(['auth.admin_seed.username' => $username, 'auth.admin_seed.password' => $password]);

    expect(fn () => $this->seed(AdminUserSeeder::class))->toThrow(RuntimeException::class);

    $this->assertDatabaseCount('users', 0);
})->with([
    ['admin', 'a-secure-password'],
    ['admin@example.com', ''],
    [null, null],
]);

test('the default database seeder does not create a demo account', function () {
    config(['auth.admin_seed.username' => 'admin@example.com', 'auth.admin_seed.password' => 'a-secure-password']);

    $this->seed();

    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
});
