<?php

use App\Enums\BoardRole;
use App\Enums\BoardVisibility;
use App\Enums\SystemRole;
use App\Enums\WorkspaceRole;
use App\Models\Board;
use App\Models\BoardList;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Policies\BoardAccess;
use Illuminate\Support\Facades\Gate;

test('a regular workspace member needs explicit private board membership to view its board and task', function () {
    $owner = User::factory()->create();
    $withoutBoardAccess = User::factory()->create(['role' => SystemRole::User]);
    $withBoardAccess = User::factory()->create(['role' => SystemRole::User]);
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $board = Board::factory()->create([
        'workspace_id' => $workspace->id,
        'visibility' => BoardVisibility::Private,
    ]);
    $list = BoardList::factory()->create(['board_id' => $board->id]);
    $task = Task::factory()->create(['board_list_id' => $list->id, 'created_by' => $owner->id]);
    $workspace->members()->attach($withoutBoardAccess, ['role' => WorkspaceRole::Member->value]);
    $workspace->members()->attach($withBoardAccess, ['role' => WorkspaceRole::Member->value]);
    $board->members()->attach($withBoardAccess, ['role' => BoardRole::Viewer->value]);

    expect(Gate::forUser($withoutBoardAccess)->allows('view', $board))->toBeFalse()
        ->and(Gate::forUser($withoutBoardAccess)->allows('view', $task))->toBeFalse()
        ->and(Gate::forUser($withBoardAccess)->allows('view', $board))->toBeTrue()
        ->and(Gate::forUser($withBoardAccess)->allows('view', $task))->toBeTrue();
});

test('private board access requires workspace and board membership and viewers remain read only', function () {
    $owner = User::factory()->create();
    $viewer = User::factory()->create();
    $outsider = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $board = Board::factory()->create(['workspace_id' => $workspace->id, 'visibility' => 'private']);
    $list = BoardList::factory()->create(['board_id' => $board->id]);
    $task = Task::factory()->create(['board_list_id' => $list->id, 'created_by' => $owner->id]);
    $workspace->members()->attach($viewer, ['role' => 'viewer']);
    $board->members()->attach($viewer, ['role' => 'manager']);
    $board->members()->attach($outsider, ['role' => 'manager']);

    expect(Gate::forUser($owner)->allows('update', $board))->toBeTrue()
        ->and(Gate::forUser($viewer)->allows('view', $board))->toBeTrue()
        ->and(Gate::forUser($viewer)->allows('update', $list))->toBeFalse()
        ->and(Gate::forUser($viewer)->allows('update', $task))->toBeFalse()
        ->and(Gate::forUser($outsider)->allows('view', $board))->toBeFalse()
        ->and(app(BoardAccess::class)->visibleBoards($outsider)->count())->toBe(0);
});

test('board role overrides workspace member defaults and archived parents block access', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $admin = User::factory()->create();
    $admin->role = SystemRole::Admin;
    $admin->save();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $board = Board::factory()->create(['workspace_id' => $workspace->id, 'visibility' => 'workspace']);
    $list = BoardList::factory()->create(['board_id' => $board->id]);
    $task = Task::factory()->create(['board_list_id' => $list->id, 'created_by' => $owner->id]);
    $workspace->members()->attach($member, ['role' => 'member']);
    $board->members()->attach($member, ['role' => 'viewer']);

    expect(Gate::forUser($member)->allows('view', $task))->toBeTrue()
        ->and(Gate::forUser($member)->allows('update', $task))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('update', $task))->toBeTrue()
        ->and(app(BoardAccess::class)->visibleBoards($member)->count())->toBe(1);

    $board->update(['archived_at' => now()]);
    $task->unsetRelation('boardList');
    expect(Gate::forUser($admin)->allows('update', $task))->toBeFalse()
        ->and(app(BoardAccess::class)->visibleBoards($member)->count())->toBe(0);
});

test('a board manager can manage lists but not workspace or board settings', function () {
    $owner = User::factory()->create();
    $manager = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $board = Board::factory()->create(['workspace_id' => $workspace->id, 'visibility' => 'private']);
    $list = BoardList::factory()->create(['board_id' => $board->id]);
    $workspace->members()->attach($manager, ['role' => 'member']);
    $board->members()->attach($manager, ['role' => 'manager']);

    expect(Gate::forUser($manager)->allows('update', $list))->toBeTrue()
        ->and(Gate::forUser($manager)->allows('update', $board))->toBeFalse()
        ->and(Gate::forUser($manager)->allows('update', $workspace))->toBeFalse()
        ->and(app(BoardAccess::class)->visibleWorkspaces($manager)->count())->toBe(1);
});

test('an owner membership cannot grant access to someone who is not the workspace owner', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $board = Board::factory()->create(['workspace_id' => $workspace->id, 'visibility' => 'workspace']);
    $workspace->members()->attach($other, ['role' => 'owner']);

    expect(Gate::forUser($other)->allows('view', $workspace))->toBeFalse()
        ->and(Gate::forUser($other)->allows('view', $board))->toBeFalse()
        ->and(app(BoardAccess::class)->visibleWorkspaces($other)->count())->toBe(0)
        ->and(app(BoardAccess::class)->visibleBoards($other)->count())->toBe(0);
});
