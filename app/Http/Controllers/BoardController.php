<?php

namespace App\Http\Controllers;

use App\Enums\BoardVisibility;
use App\Http\Requests\StoreBoardRequest;
use App\Http\Requests\UpdateBoardRequest;
use App\Models\Board;
use App\Models\Workspace;
use App\Services\BoardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BoardController extends Controller
{
    public function show(Board $board): Response
    {
        Gate::authorize('view', $board);

        return Inertia::render('boards/show', ['board' => $board->load(['workspace', 'lists' => fn ($query) => $query->whereNull('archived_at')->orderBy('position')]), 'archivedLists' => $board->lists()->whereNotNull('archived_at')->orderBy('position')->get(['id', 'name']), 'canManage' => request()->user()->can('update', $board)]);
    }

    public function store(StoreBoardRequest $request, Workspace $workspace, BoardService $service): RedirectResponse
    {
        $data = $request->validated();
        $visibility = isset($data['visibility']) ? BoardVisibility::from($data['visibility']) : BoardVisibility::Private;
        unset($data['visibility']);
        $board = $service->create($workspace, [...$data, 'visibility' => $visibility]);

        return to_route('boards.show', $board);
    }

    public function update(UpdateBoardRequest $request, Board $board): RedirectResponse
    {
        $data = $request->validated();
        $data['visibility'] = BoardVisibility::from($data['visibility']);
        $board->update($data);

        return back();
    }

    public function archive(Board $board, BoardService $service): RedirectResponse
    {
        Gate::authorize('update', $board);
        $service->archive($board);

        return to_route('workspaces.show', $board->workspace);
    }
}
