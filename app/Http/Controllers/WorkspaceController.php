<?php

namespace App\Http\Controllers;

use App\Enums\SystemRole;
use App\Http\Requests\StoreWorkspaceRequest;
use App\Http\Requests\UpdateWorkspaceRequest;
use App\Models\Board;
use App\Models\Workspace;
use App\Policies\BoardAccess;
use App\Services\WorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function index(Request $request): Response
    {
        $workspaces = app(BoardAccess::class)->visibleWorkspaces($request->user())->with(['boards' => fn ($query) => $query->whereNull('archived_at')->withCount('lists')])->get();
        $workspaces->each(fn (Workspace $workspace) => $workspace->setRelation('boards', $workspace->boards->filter(fn (Board $board) => $request->user()->can('view', $board))->values()));

        return Inertia::render('workspaces/index', ['workspaces' => $workspaces, 'canCreate' => $request->user()->can('create', Workspace::class)]);
    }

    public function show(Workspace $workspace): Response
    {
        Gate::authorize('view', $workspace);
        $workspace->load(['boards' => fn ($query) => $query->whereNull('archived_at')->withCount('lists')]);
        $workspace->setRelation('boards', $workspace->boards->filter(fn (Board $board) => request()->user()->can('view', $board))->values());

        return Inertia::render('workspaces/show', ['workspace' => $workspace, 'canManage' => request()->user()->can('update', $workspace), 'canDelete' => request()->user()->can('delete', $workspace), 'canCreateBoard' => request()->user()->can('create', [Board::class, $workspace])]);
    }

    public function store(StoreWorkspaceRequest $request, WorkspaceService $service): RedirectResponse
    {
        $workspace = $service->create($request->user(), $request->validated());

        return to_route('workspaces.show', $workspace);
    }

    public function update(UpdateWorkspaceRequest $request, Workspace $workspace): RedirectResponse
    {
        $workspace->update($request->validated());

        return back();
    }

    public function destroy(Workspace $workspace): RedirectResponse
    {
        Gate::authorize('delete', $workspace);
        $workspace->delete();

        return to_route('workspaces.index');
    }

    public function restore(Workspace $workspace): RedirectResponse
    {
        abort_unless(request()->user()->role === SystemRole::Admin, 403);
        $workspace->restore();

        return to_route('workspaces.show', $workspace);
    }
}
