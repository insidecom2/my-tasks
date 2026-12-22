<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

test('UUID users can log in with database-backed sessions', function () {
    config(['session.driver' => 'database']);
    app()->forgetInstance('session');
    app()->forgetInstance('session.store');
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
    expect(DB::table('sessions')->where('user_id', $user->id)->exists())->toBeTrue();
});
