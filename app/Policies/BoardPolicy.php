<?php

namespace App\Policies;

use App\Enums\SystemRole;
use App\Enums\WorkspaceRole;
use App\Models\Board;
use App\Models\User;
use App\Models\Workspace;

class BoardPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Board $board): bool
    {
        return app(BoardAccess::class)->view($user, $board);
    }

    public function update(User $user, Board $board): bool
    {
        return $this->view($user, $board) && ($user->role === SystemRole::Admin || in_array(app(BoardAccess::class)->workspaceRole($user, $board->workspace), [WorkspaceRole::Owner, WorkspaceRole::Manager], true));
    }

    public function delete(User $user, Board $board): bool
    {
        return $this->update($user, $board);
    }

    public function create(User $user, Workspace $workspace): bool
    {
        return ! $workspace->trashed() && ($user->role === SystemRole::Admin || in_array(app(BoardAccess::class)->workspaceRole($user, $workspace), [WorkspaceRole::Owner, WorkspaceRole::Manager], true));
    }
}
