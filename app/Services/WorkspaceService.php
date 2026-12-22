<?php

namespace App\Services;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkspaceService
{
    /** @param array{name: string, description?: string|null, color?: string|null} $attributes */
    public function create(User $owner, array $attributes): Workspace
    {
        return DB::transaction(function () use ($owner, $attributes): Workspace {
            $workspace = Workspace::query()->create([
                ...$attributes,
                'owner_id' => $owner->id,
            ]);

            $workspace->members()->attach($owner->id, ['role' => WorkspaceRole::Owner]);

            return $workspace;
        });
    }

    public function addMember(Workspace $workspace, User $user, WorkspaceRole $role): void
    {
        if ($role === WorkspaceRole::Owner) {
            throw ValidationException::withMessages(['role' => 'The workspace owner cannot be changed through membership operations.']);
        }

        if ($workspace->members()->whereKey($user->id)->exists()) {
            throw ValidationException::withMessages(['user_id' => 'This user is already a workspace member.']);
        }

        $workspace->members()->attach($user->id, ['role' => $role]);
    }

    public function removeMember(Workspace $workspace, User $user): void
    {
        if ($workspace->owner_id === $user->id) {
            throw ValidationException::withMessages(['user_id' => 'The workspace owner cannot be removed.']);
        }

        if ($user->boards()->whereHas('workspace', fn ($query) => $query->whereKey($workspace->id))->exists()) {
            throw ValidationException::withMessages(['user_id' => 'Remove this user from workspace boards before removing them from the workspace.']);
        }

        $workspace->members()->detach($user->id);
    }
}
