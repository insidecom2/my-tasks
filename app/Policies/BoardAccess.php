<?php

namespace App\Policies;

use App\Enums\BoardRole;
use App\Enums\BoardVisibility;
use App\Enums\SystemRole;
use App\Enums\WorkspaceRole;
use App\Models\Board;
use App\Models\BoardMember;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Database\Eloquent\Builder;

class BoardAccess
{
    public function workspaceRole(User $user, Workspace $workspace): ?WorkspaceRole
    {
        if ($workspace->owner_id === $user->id) {
            return WorkspaceRole::Owner;
        }

        $role = WorkspaceMember::query()->where('workspace_id', $workspace->id)->where('user_id', $user->id)->value('role');

        $role = $role instanceof WorkspaceRole ? $role : (is_string($role) ? WorkspaceRole::tryFrom($role) : null);

        return $role === WorkspaceRole::Owner ? null : $role;
    }

    public function boardRole(User $user, Board $board): ?BoardRole
    {
        $role = BoardMember::query()->where('board_id', $board->id)->where('user_id', $user->id)->value('role');

        return $role instanceof BoardRole ? $role : (is_string($role) ? BoardRole::tryFrom($role) : null);
    }

    public function view(User $user, Board $board): bool
    {
        $workspace = $board->workspace;
        if ($board->trashed() || $board->archived_at || ! $workspace || $workspace->trashed()) {
            return false;
        }
        if ($user->role === SystemRole::Admin) {
            return true;
        }
        $role = $this->workspaceRole($user, $workspace);
        if ($role === null) {
            return false;
        }

        return in_array($role, [WorkspaceRole::Owner, WorkspaceRole::Manager], true)
            || $board->visibility === BoardVisibility::Workspace
            || $this->boardRole($user, $board) !== null;
    }

    public function manage(User $user, Board $board): bool
    {
        if (! $this->view($user, $board)) {
            return false;
        }
        if ($user->role === SystemRole::Admin) {
            return true;
        }
        $role = $this->workspaceRole($user, $board->workspace);
        if ($role === WorkspaceRole::Viewer) {
            return false;
        }

        return in_array($role, [WorkspaceRole::Owner, WorkspaceRole::Manager], true)
            || $this->boardRole($user, $board) === BoardRole::Manager;
    }

    public function editTasks(User $user, Board $board): bool
    {
        if (! $this->view($user, $board)) {
            return false;
        }
        if ($user->role === SystemRole::Admin) {
            return true;
        }
        $role = $this->workspaceRole($user, $board->workspace);
        if ($role === WorkspaceRole::Viewer) {
            return false;
        }
        if (in_array($role, [WorkspaceRole::Owner, WorkspaceRole::Manager], true)) {
            return true;
        }
        $boardRole = $this->boardRole($user, $board);

        return $boardRole !== BoardRole::Viewer && ($boardRole !== null || $board->visibility === BoardVisibility::Workspace);
    }

    /** @return Builder<Board> */
    public function visibleBoards(User $user): Builder
    {
        $query = Board::query()->whereNull('archived_at')->whereHas('workspace');
        if ($user->role === SystemRole::Admin) {
            return $query;
        }

        return $query->whereHas('workspace', function (Builder $query) use ($user) {
            $query->where('owner_id', $user->id)->orWhereHas('members', fn (Builder $query) => $query->where('users.id', $user->id)->where('workspace_members.role', '!=', WorkspaceRole::Owner->value));
        })->where(function (Builder $query) use ($user) {
            $query->where('visibility', BoardVisibility::Workspace->value)
                ->orWhereHas('members', fn (Builder $query) => $query->where('users.id', $user->id))
                ->orWhereHas('workspace', fn (Builder $query) => $query->where('owner_id', $user->id)
                    ->orWhereHas('members', fn (Builder $query) => $query->where('users.id', $user->id)->where('workspace_members.role', WorkspaceRole::Manager->value)));
        });
    }

    /** @return Builder<Workspace> */
    public function visibleWorkspaces(User $user): Builder
    {
        $query = Workspace::query();
        if ($user->role === SystemRole::Admin) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($user) {
            $query->where('owner_id', $user->id)
                ->orWhereHas('members', fn (Builder $query) => $query->where('users.id', $user->id)->where('workspace_members.role', '!=', WorkspaceRole::Owner->value));
        });
    }
}
