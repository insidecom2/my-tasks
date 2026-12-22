<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\BoardListController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
    Route::get('workspaces', [WorkspaceController::class, 'index'])->name('workspaces.index');
    Route::post('workspaces', [WorkspaceController::class, 'store'])->name('workspaces.store');
    Route::get('workspaces/{workspace}', [WorkspaceController::class, 'show'])->name('workspaces.show');
    Route::patch('workspaces/{workspace}', [WorkspaceController::class, 'update'])->name('workspaces.update');
    Route::delete('workspaces/{workspace}', [WorkspaceController::class, 'destroy'])->name('workspaces.destroy');
    Route::post('workspaces/{workspace}/boards', [BoardController::class, 'store'])->name('boards.store');
    Route::get('boards/{board}', [BoardController::class, 'show'])->name('boards.show');
    Route::post('boards/{board}/lists', [BoardListController::class, 'store'])->name('boards.lists.store');
    Route::patch('boards/{board}/lists/order', [BoardListController::class, 'reorder'])->name('boards.lists.reorder');
    Route::patch('lists/{list}', [BoardListController::class, 'update'])->name('lists.update');
    Route::post('lists/{list}/archive', [BoardListController::class, 'archive'])->name('lists.archive');
    Route::post('boards/{board}/lists/{list}/restore', [BoardListController::class, 'restore'])->withTrashed()->name('lists.restore');
    Route::patch('boards/{board}', [BoardController::class, 'update'])->name('boards.update');
    Route::post('boards/{board}/archive', [BoardController::class, 'archive'])->name('boards.archive');
    Route::post('admin/workspaces/{workspace}/restore', [WorkspaceController::class, 'restore'])->withTrashed()->name('admin.workspaces.restore');
    Route::get('admin/users/create', [UserController::class, 'create'])->name('admin.users.create');
    Route::post('admin/users', [UserController::class, 'store'])->name('admin.users.store');
});

require __DIR__.'/settings.php';
