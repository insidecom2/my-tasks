<?php

namespace App\Policies;

use App\Enums\SystemRole;
use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;

class WorkspacePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role === SystemRole::Admin;
    }

    public function view(User $user, Workspace $workspace): bool
    {
        return ! $workspace->trashed() && ($user->role === SystemRole::Admin || app(BoardAccess::class)->workspaceRole($user, $workspace) !== null);
    }

    public function update(User $user, Workspace $workspace): bool
    {
        return $this->view($user, $workspace) && ($user->role === SystemRole::Admin || in_array(app(BoardAccess::class)->workspaceRole($user, $workspace), [WorkspaceRole::Owner, WorkspaceRole::Manager], true));
    }

    public function delete(User $user, Workspace $workspace): bool
    {
        return $this->view($user, $workspace) && ($user->role === SystemRole::Admin || $workspace->owner_id === $user->id);
    }
}
