<?php

namespace App\Services;

use App\Models\Board;
use App\Models\BoardList;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BoardListService
{
    /** @param array{name: string, is_completed?: bool} $attributes */
    public function create(Board $board, array $attributes): BoardList
    {
        return DB::transaction(function () use ($board, $attributes): BoardList {
            $list = $board->lists()->create([
                ...$attributes,
                'position' => (float) ($board->lists()->max('position') ?? 0) + 1,
            ]);

            if ($list->is_completed) {
                $this->syncTaskCompletion($list, true);
            }

            return $list;
        });
    }

    /** @param array{name: string, is_completed?: bool} $attributes */
    public function update(BoardList $list, array $attributes): void
    {
        DB::transaction(function () use ($list, $attributes): void {
            $wasCompleted = $list->is_completed;
            $list->update($attributes);
            if (array_key_exists('is_completed', $attributes) && $wasCompleted !== $list->is_completed) {
                $this->syncTaskCompletion($list, $list->is_completed);
            }
        });
    }

    /** @param list<string> $listIds */
    public function reorder(Board $board, array $listIds): void
    {
        DB::transaction(function () use ($board, $listIds): void {
            $lists = $board->lists()->whereNull('archived_at')->lockForUpdate()->get();
            if ($lists->count() !== count($listIds) || $lists->pluck('id')->sort()->values()->all() !== collect($listIds)->sort()->values()->all()) {
                throw ValidationException::withMessages(['lists' => 'Choose every active list on this board exactly once.']);
            }
            foreach ($listIds as $index => $id) {
                $lists->firstWhere('id', $id)->update(['position' => $index + 1]);
            }
        });
    }

    public function archive(BoardList $list): void
    {
        $list->forceFill(['archived_at' => now()])->save();
    }

    public function restore(BoardList $list): void
    {
        $list->forceFill(['archived_at' => null])->save();
    }

    private function syncTaskCompletion(BoardList $list, bool $completed): void
    {
        $tasks = $list->tasks()->whereNull('archived_at')->whereNull('deleted_at');
        if ($completed) {
            $tasks->whereNull('completed_at')->update(['completed_at' => now()]);

            return;
        }

        $tasks->update(['completed_at' => null]);
    }
}
