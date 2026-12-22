<?php

namespace App\Policies;

use App\Models\Board;
use App\Models\BoardList;
use App\Models\User;

class BoardListPolicy
{
    public function create(User $user, Board $board): bool
    {
        return app(BoardAccess::class)->manage($user, $board);
    }

    public function view(User $user, BoardList $list): bool
    {
        return ! $list->trashed() && ! $list->archived_at && $list->board !== null && app(BoardAccess::class)->view($user, $list->board);
    }

    public function update(User $user, BoardList $list): bool
    {
        return $this->view($user, $list) && app(BoardAccess::class)->manage($user, $list->board);
    }

    public function delete(User $user, BoardList $list): bool
    {
        return $this->update($user, $list);
    }
}
