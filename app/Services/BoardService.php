<?php

namespace App\Services;

use App\Enums\BoardRole;
use App\Enums\BoardVisibility;
use App\Models\Board;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BoardService
{
    /** @param array{name: string, description?: string|null, color?: string|null, visibility?: BoardVisibility} $attributes */
    public function create(Workspace $workspace, array $attributes, bool $withDefaultLists = true): Board
    {
        return DB::transaction(function () use ($workspace, $attributes, $withDefaultLists): Board {
            $position = (float) ($workspace->boards()->max('position') ?? 0) + 1;
            $board = $workspace->boards()->create([
                ...$attributes,
                'visibility' => $attributes['visibility'] ?? BoardVisibility::Private,
                'position' => $position,
            ]);

            if ($withDefaultLists) {
                foreach ([['To Do', false], ['In Progress', false], ['Done', true]] as $index => [$name, $completed]) {
                    $board->lists()->create([
                        'name' => $name,
                        'position' => $index + 1,
                        'is_completed' => $completed,
                    ]);
                }
            }

            return $board;
        });
    }

    public function archive(Board $board): void
    {
        $board->forceFill(['archived_at' => now()])->save();
    }

    public function addMember(Board $board, User $user, BoardRole $role): void
    {
        if (! $board->workspace->members()->whereKey($user->id)->exists()) {
            throw ValidationException::withMessages(['user_id' => 'The user must belong to the workspace before joining a board.']);
        }

        if ($board->members()->whereKey($user->id)->exists()) {
            throw ValidationException::withMessages(['user_id' => 'This user is already a board member.']);
        }

        $board->members()->attach($user->id, ['role' => $role]);
    }

    public function removeMember(Board $board, User $user): void
    {
        if ($board->workspace->owner_id === $user->id) {
            throw ValidationException::withMessages(['user_id' => 'The workspace owner cannot be removed from a board.']);
        }

        $board->members()->detach($user->id);
    }
}
