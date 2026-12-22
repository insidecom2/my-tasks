<?php

namespace App\Models;

use App\Enums\BoardRole;
use Database\Factories\BoardMemberFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class BoardMember extends Pivot
{
    /** @use HasFactory<BoardMemberFactory> */
    use HasFactory, HasUuids;

    protected $table = 'board_members';

    protected function casts(): array
    {
        return ['role' => BoardRole::class];
    }

    /** @return BelongsTo<Board, $this> */
    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
