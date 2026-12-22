<?php

namespace App\Policies;

use App\Models\BoardList;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function create(User $user, BoardList $list): bool
    {
        return app(BoardListPolicy::class)->view($user, $list) && app(BoardAccess::class)->editTasks($user, $list->board);
    }

    public function view(User $user, Task $task): bool
    {
        return ! $task->trashed() && ! $task->archived_at && $task->boardList !== null && app(BoardListPolicy::class)->view($user, $task->boardList);
    }

    public function update(User $user, Task $task): bool
    {
        return $this->view($user, $task) && app(BoardAccess::class)->editTasks($user, $task->boardList->board);
    }

    public function delete(User $user, Task $task): bool
    {
        return $this->update($user, $task);
    }
}
