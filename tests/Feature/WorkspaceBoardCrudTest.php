<?php

use App\Enums\BoardRole;
use App\Enums\SystemRole;
use App\Enums\WorkspaceRole;
use App\Models\Board;
use App\Models\BoardList;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Services\BoardListService;
use App\Services\BoardService;
use App\Services\WorkspaceService;
use Illuminate\Validation\ValidationException;

test('admin workspace and board creation creates owner and default lists', function () {
    $admin = User::factory()->create(['role' => SystemRole::Admin]);
    $this->actingAs($admin)->post('/workspaces', ['name' => 'Product'])->assertRedirect();

    $workspace = Workspace::query()->where('name', 'Product')->firstOrFail();
    expect($workspace->owner_id)->toBe($admin->id)
        ->and($workspace->members()->whereKey($admin->id)->first()->pivot->role->value)->toBe('owner');

    $this->post("/workspaces/{$workspace->id}/boards", ['name' => 'Roadmap'])->assertRedirect();
    $board = Board::query()->where('workspace_id', $workspace->id)->firstOrFail();
    expect($board->visibility->value)->toBe('private')
        ->and($board->lists()->orderBy('position')->pluck('name')->all())->toBe(['To Do', 'In Progress', 'Done'])
        ->and($board->lists()->where('is_completed', true)->pluck('name')->all())->toBe(['Done']);
});

test('board creation rolls back when a default list fails to save', function () {
    $owner = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    BoardList::creating(fn () => throw new RuntimeException('List creation failed.'));

    expect(fn () => app(BoardService::class)->create($workspace, ['name' => 'Roadmap']))
        ->toThrow(RuntimeException::class);
    expect(Board::query()->where('workspace_id', $workspace->id)->exists())->toBeFalse();
});

test('ordinary users cannot create workspaces and private boards are hidden from workspace members', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($member, ['role' => WorkspaceRole::Member->value]);

    $this->actingAs($member)->post('/workspaces', ['name' => 'Blocked'])->assertForbidden();
    $board = app(BoardService::class)->create($workspace, ['name' => 'Private']);
    $this->get("/boards/{$board->id}")->assertForbidden();
    $this->get("/workspaces/{$workspace->id}")->assertInertia(fn ($page) => $page
        ->component('workspaces/show')
        ->has('workspace.boards', 0));
});

test('workspace owners can edit workspaces and boards and archive boards', function () {
    $owner = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($owner, ['role' => WorkspaceRole::Owner->value]);
    $board = Board::factory()->create(['workspace_id' => $workspace->id, 'visibility' => 'private']);

    $this->actingAs($owner)->patch("/workspaces/{$workspace->id}", ['name' => 'Renamed workspace', 'owner_id' => User::factory()->create()->id])->assertRedirect();
    $this->patch("/boards/{$board->id}", ['name' => 'Renamed board', 'visibility' => 'workspace'])->assertRedirect();
    $this->post("/boards/{$board->id}/archive")->assertRedirect();

    expect($workspace->fresh()->name)->toBe('Renamed workspace')
        ->and($workspace->fresh()->owner_id)->toBe($owner->id)
        ->and($board->fresh()->name)->toBe('Renamed board')
        ->and($board->fresh()->archived_at)->not->toBeNull();
});

test('only workspace owners or admins can soft-delete workspaces', function () {
    $owner = User::factory()->create();
    $manager = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($manager, ['role' => WorkspaceRole::Manager->value]);

    $this->actingAs($manager)->delete("/workspaces/{$workspace->id}")->assertForbidden();
    $this->actingAs($owner)->delete("/workspaces/{$workspace->id}")->assertRedirect('/workspaces');
    expect($workspace->fresh()->trashed())->toBeTrue();
});

test('workspace membership removal is blocked until board memberships are removed', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($member, ['role' => WorkspaceRole::Member->value]);
    $board = Board::factory()->create(['workspace_id' => $workspace->id]);
    $board->members()->attach($member, ['role' => 'viewer']);

    expect(fn () => app(WorkspaceService::class)->removeMember($workspace, $member))->toThrow(ValidationException::class);
    expect(fn () => app(WorkspaceService::class)->removeMember($workspace, $owner))->toThrow(ValidationException::class);
    expect(fn () => app(WorkspaceService::class)->addMember($workspace, $member, WorkspaceRole::Owner))->toThrow(ValidationException::class);
    $board->members()->detach($member->id);
    app(WorkspaceService::class)->removeMember($workspace, $member);
    expect($workspace->members()->whereKey($member->id)->exists())->toBeFalse();
});

test('board membership requires workspace membership and rejects duplicate memberships', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $outsider = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($owner, ['role' => WorkspaceRole::Owner->value]);
    $workspace->members()->attach($member, ['role' => WorkspaceRole::Member->value]);
    $board = Board::factory()->create(['workspace_id' => $workspace->id]);

    expect(fn () => app(BoardService::class)->addMember($board, $outsider, BoardRole::Viewer))->toThrow(ValidationException::class);
    app(BoardService::class)->addMember($board, $member, BoardRole::Viewer);
    expect(fn () => app(BoardService::class)->addMember($board, $member, BoardRole::Viewer))->toThrow(ValidationException::class);
});

test('workspace restoration preserves membership and prior board access', function () {
    $admin = User::factory()->create(['role' => SystemRole::Admin]);
    $owner = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($owner, ['role' => WorkspaceRole::Owner->value]);
    $board = Board::factory()->create(['workspace_id' => $workspace->id, 'visibility' => 'workspace']);
    $workspace->delete();

    $this->actingAs($admin)->post("/admin/workspaces/{$workspace->id}/restore")->assertRedirect();
    $workspace->refresh();
    expect($workspace->trashed())->toBeFalse()
        ->and($workspace->members()->whereKey($owner->id)->exists())->toBeTrue();
    $this->actingAs($owner)->get("/boards/{$board->id}")->assertOk();
});

test('board managers can reorder and restore lists while viewers cannot mutate them', function () {
    $owner = User::factory()->create();
    $viewer = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $board = Board::factory()->create(['workspace_id' => $workspace->id]);
    $board->members()->attach($viewer, ['role' => BoardRole::Viewer->value]);
    $first = BoardList::factory()->create(['board_id' => $board->id, 'position' => 1]);
    $second = BoardList::factory()->create(['board_id' => $board->id, 'position' => 2]);

    $this->actingAs($viewer)->patch("/lists/{$first->id}", ['name' => 'Blocked'])->assertForbidden();
    $this->actingAs($owner)->patch("/boards/{$board->id}/lists/order", ['lists' => [$second->id, $first->id]])->assertRedirect();
    expect($first->fresh()->position)->toBe('2.0000000000')
        ->and($second->fresh()->position)->toBe('1.0000000000');

    $this->post("/lists/{$first->id}/archive")->assertRedirect();
    $this->post("/boards/{$board->id}/lists/{$first->id}/restore")->assertRedirect();
    expect($first->fresh()->archived_at)->toBeNull();
});

test('lists on archived boards cannot be mutated', function () {
    $owner = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $board = Board::factory()->create(['workspace_id' => $workspace->id, 'archived_at' => now()]);
    $list = BoardList::factory()->create(['board_id' => $board->id]);

    $this->actingAs($owner)->patch("/lists/{$list->id}", ['name' => 'Blocked'])->assertForbidden();
    $this->post("/boards/{$board->id}/lists", ['name' => 'Blocked'])->assertForbidden();
});

test('list create rename and completion routes persist their changes', function () {
    $owner = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $board = Board::factory()->create(['workspace_id' => $workspace->id]);
    $this->actingAs($owner)->post("/boards/{$board->id}/lists", ['name' => 'Review'])->assertRedirect();
    $list = $board->lists()->where('name', 'Review')->firstOrFail();

    $this->patch("/lists/{$list->id}", ['name' => 'Ready', 'is_completed' => true])->assertRedirect();
    expect($list->fresh()->name)->toBe('Ready')->and($list->fresh()->is_completed)->toBeTrue();
});

test('archiving and restoring a list retains its tasks and soft-deleted tasks are not changed by completion', function () {
    $owner = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $board = Board::factory()->create(['workspace_id' => $workspace->id]);
    $list = BoardList::factory()->create(['board_id' => $board->id]);
    $task = Task::factory()->create(['board_list_id' => $list->id, 'completed_at' => null]);
    $deletedTask = Task::factory()->create(['board_list_id' => $list->id, 'completed_at' => null]);
    $deletedTask->delete();

    $this->actingAs($owner)->post("/lists/{$list->id}/archive")->assertRedirect();
    $this->post("/boards/{$board->id}/lists/{$list->id}/restore")->assertRedirect();
    expect($task->fresh()->board_list_id)->toBe($list->id);

    app(BoardListService::class)->update($list->fresh(), ['is_completed' => true]);
    expect(Task::withTrashed()->findOrFail($deletedTask->id)->completed_at)->toBeNull();
});

test('invalid list ordering does not change persisted positions and lists have no hard-delete route', function () {
    $owner = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $board = Board::factory()->create(['workspace_id' => $workspace->id]);
    $first = BoardList::factory()->create(['board_id' => $board->id, 'position' => 1]);
    $second = BoardList::factory()->create(['board_id' => $board->id, 'position' => 2]);
    $this->actingAs($owner)->patch("/boards/{$board->id}/lists/order", ['lists' => [$first->id, $first->id]])->assertSessionHasErrors('lists.0');
    expect($first->fresh()->position)->toBe('1.0000000000')->and($second->fresh()->position)->toBe('2.0000000000');
    expect(collect(app('router')->getRoutes())->contains(fn ($route) => in_array('DELETE', $route->methods()) && str_contains($route->uri(), 'lists')))->toBeFalse();
});

test('list completion updates only active task timestamps and preserves existing completions', function () {
    $owner = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $board = Board::factory()->create(['workspace_id' => $workspace->id]);
    $list = BoardList::factory()->create(['board_id' => $board->id, 'is_completed' => false]);
    $active = Task::factory()->create(['board_list_id' => $list->id, 'completed_at' => null]);
    $existing = Task::factory()->create(['board_list_id' => $list->id, 'completed_at' => now()->subDay()]);
    $archived = Task::factory()->create(['board_list_id' => $list->id, 'archived_at' => now(), 'completed_at' => null]);

    app(BoardListService::class)->update($list, ['is_completed' => true]);
    expect($active->fresh()->completed_at)->not->toBeNull()
        ->and($existing->fresh()->completed_at->toDateString())->toBe(now()->subDay()->toDateString())
        ->and($archived->fresh()->completed_at)->toBeNull();

    app(BoardListService::class)->update($list->fresh(), ['is_completed' => false]);
    expect($active->fresh()->completed_at)->toBeNull()
        ->and($existing->fresh()->completed_at)->toBeNull();
});
