<?php

use App\Enums\SystemRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('new users have a role column and default to the ordinary user role', function () {
    $user = User::factory()->create();

    expect(Schema::hasColumn('users', 'role'))->toBeTrue()
        ->and($user->fresh()->role)->toBe(SystemRole::User)
        ->and(DB::table('users')->where('id', $user->id)->value('role'))->toBe('user');
});
