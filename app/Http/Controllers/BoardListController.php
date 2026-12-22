<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBoardListRequest;
use App\Http\Requests\UpdateBoardListRequest;
use App\Models\Board;
use App\Models\BoardList;
use App\Services\BoardListService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BoardListController extends Controller
{
    public function store(StoreBoardListRequest $request, Board $board, BoardListService $service): RedirectResponse
    {
        $service->create($board, $request->validated());

        return back();
    }

    public function update(UpdateBoardListRequest $request, BoardList $list, BoardListService $service): RedirectResponse
    {
        $service->update($list, $request->validated());

        return back();
    }

    public function reorder(Request $request, Board $board, BoardListService $service): RedirectResponse
    {
        Gate::authorize('update', $board);
        $data = $request->validate(['lists' => ['required', 'array', 'min:1'], 'lists.*' => ['required', 'uuid', 'distinct']]);
        $service->reorder($board, $data['lists']);

        return back();
    }

    public function archive(BoardList $list, BoardListService $service): RedirectResponse
    {
        Gate::authorize('update', $list);
        $service->archive($list);

        return back();
    }

    public function restore(Request $request, Board $board, BoardList $list, BoardListService $service): RedirectResponse
    {
        Gate::authorize('update', $board);
        abort_unless($list->board_id === $board->id && $list->archived_at !== null && ! $list->trashed(), 404);
        $service->restore($list);

        return back();
    }
}
