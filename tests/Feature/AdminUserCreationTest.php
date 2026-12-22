<?php

use App\Enums\SystemRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('public registration routes are unavailable', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [])->assertNotFound();
    $this->assertDatabaseCount('users', 0);
});

test('only an admin is allowed to create users', function () {
    $admin = User::factory()->create();
    $admin->role = SystemRole::Admin;
    $admin->save();
    $ordinaryUser = User::factory()->create();

    expect(Gate::forUser($admin)->allows('create', User::class))->toBeTrue()
        ->and(Gate::forUser($ordinaryUser)->allows('create', User::class))->toBeFalse();

    $this->actingAs($ordinaryUser)->get(route('admin.users.create'))->assertForbidden();
    $this->actingAs($ordinaryUser)->post(route('admin.users.store'), [])->assertForbidden();
    $this->assertDatabaseCount('users', 2);
});

test('guests must sign in before creating a user', function () {
    $this->get(route('admin.users.create'))->assertRedirect(route('login'));
    $this->post(route('admin.users.store'), [])->assertRedirect(route('login'));
    $this->assertDatabaseCount('users', 0);
});

test('admins can create an ordinary user without granting a submitted role', function () {
    $admin = User::factory()->create();
    $admin->role = SystemRole::Admin;
    $admin->save();

    $this->actingAs($admin)->get(route('admin.users.create'))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->component('admin/users/create'));

    $this->post(route('admin.users.store'), [
        'name' => 'New User',
        'email' => 'NEW@example.com',
        'password' => 'a-secure-password',
        'password_confirmation' => 'a-secure-password',
        'role' => 'admin',
        'email_verified_at' => now()->toDateTimeString(),
    ])->assertRedirect(route('admin.users.create'))->assertSessionHas('status');

    $created = User::where('email', 'new@example.com')->firstOrFail();
    expect($created->name)->toBe('New User')
        ->and($created->role)->toBe(SystemRole::User)
        ->and($created->email_verified_at)->toBeNull()
        ->and(Hash::check('a-secure-password', $created->password))->toBeTrue();
    $this->assertDatabaseCount('users', 2);
});

test('admin user creation rejects invalid input and duplicates', function () {
    $admin = User::factory()->create(['email' => 'existing@example.com']);
    $admin->role = SystemRole::Admin;
    $admin->save();

    $this->actingAs($admin)->from(route('admin.users.create'))->post(route('admin.users.store'), [
        'name' => '',
        'email' => 'EXISTING@example.com',
        'password' => 'password',
        'password_confirmation' => 'different',
    ])->assertRedirect(route('admin.users.create'))->assertSessionHasErrors(['name', 'email', 'password']);

    $this->assertDatabaseCount('users', 1);
});
