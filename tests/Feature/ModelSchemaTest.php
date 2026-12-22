<?php

use App\Enums\TaskPriority;
use App\Models\Board;
use App\Models\BoardList;
use App\Models\Checklist;
use App\Models\ChecklistItem;
use App\Models\Label;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Str;

test('workspace board list and task models use UUIDs, casts, relations and soft deletes', function () {
    $owner = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id, 'name' => 'Workspace']);
    $board = Board::factory()->create(['workspace_id' => $workspace->id, 'name' => 'Board']);
    $list = BoardList::factory()->create(['board_id' => $board->id, 'name' => 'List', 'is_completed' => true]);
    $task = Task::factory()->create(['board_list_id' => $list->id, 'created_by' => $owner->id, 'title' => 'Task', 'priority' => 'high', 'due_at' => '2026-12-21 12:00:00']);

    expect(Str::isUuid($workspace->id))->toBeTrue()
        ->and(Str::isUuid($board->id))->toBeTrue()
        ->and(Str::isUuid($list->id))->toBeTrue()
        ->and(Str::isUuid($task->id))->toBeTrue()
        ->and($list->fresh()->is_completed)->toBeTrue()
        ->and($task->fresh()->priority)->toBe(TaskPriority::HIGH)
        ->and($task->fresh()->due_at->format('Y-m-d H:i:s'))->toBe('2026-12-21 12:00:00')
        ->and($workspace->boards()->first()->id)->toBe($board->id)
        ->and($board->lists()->first()->id)->toBe($list->id)
        ->and($list->tasks()->first()->id)->toBe($task->id)
        ->and($task->creator->id)->toBe($owner->id);

    foreach ([$task, $list, $board, $workspace] as $model) {
        $model->delete();
        $this->assertSoftDeleted($model);
        expect($model::find($model->id))->toBeNull();
    }
});

test('labels and checklist records use UUIDs and retain their task relationships', function () {
    $task = Task::factory()->create();
    $board = $task->boardList->board;
    $label = Label::factory()->create(['board_id' => $board->id]);
    $checklist = Checklist::factory()->create(['task_id' => $task->id]);
    $item = ChecklistItem::factory()->create(['checklist_id' => $checklist->id, 'is_completed' => true]);

    $task->labels()->attach($label);

    expect(Str::isUuid($label->id))->toBeTrue()
        ->and(Str::isUuid($checklist->id))->toBeTrue()
        ->and(Str::isUuid($item->id))->toBeTrue()
        ->and($task->labels()->first()->id)->toBe($label->id)
        ->and($label->tasks()->first()->id)->toBe($task->id)
        ->and($checklist->items()->first()->id)->toBe($item->id)
        ->and($item->fresh()->is_completed)->toBeTrue();
});

test('membership relationships create UUID pivot records from either side', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id, 'name' => 'Workspace']);
    $board = Board::factory()->create(['workspace_id' => $workspace->id, 'name' => 'Board']);

    $workspace->members()->attach($member, ['role' => 'member']);
    $owner->workspaces()->attach($workspace, ['role' => 'owner']);
    $board->members()->attach($member, ['role' => 'member']);
    $owner->boards()->attach($board, ['role' => 'manager']);

    foreach ([$workspace->members, $owner->workspaces, $board->members, $owner->boards] as $related) {
        foreach ($related as $model) {
            expect(Str::isUuid($model->pivot->id))->toBeTrue();
        }
    }
    expect($member->workspaces()->first()->id)->toBe($workspace->id)
        ->and($member->boards()->first()->id)->toBe($board->id);
});
