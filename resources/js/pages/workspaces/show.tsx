import { Head, Link, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { FormEvent, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

type Board = {
    id: string;
    name: string;
    description: string | null;
    visibility: string;
    lists_count: number;
};
type Workspace = {
    id: string;
    name: string;
    description: string | null;
    boards: Board[];
};
export default function WorkspaceShow({
    workspace,
    canManage,
    canDelete,
    canCreateBoard,
}: {
    workspace: Workspace;
    canManage: boolean;
    canDelete: boolean;
    canCreateBoard: boolean;
}) {
    const [open, setOpen] = useState(false);
    const [editOpen, setEditOpen] = useState(false);
    const form = useForm({ name: '', description: '', visibility: 'private' });
    const workspaceForm = useForm({
        name: workspace.name,
        description: workspace.description ?? '',
    });
    function submit(event: FormEvent) {
        event.preventDefault();
        form.post(`/workspaces/${workspace.id}/boards`, {
            onSuccess: () => {
                setOpen(false);
                form.reset();
            },
        });
    }
    return (
        <>
            <Head title={workspace.name} />
            <main className="flex flex-1 flex-col gap-6 p-6 md:p-10">
                <Link
                    href="/workspaces"
                    className="text-sm text-muted-foreground hover:underline"
                >
                    ← Workspaces
                </Link>
                <header className="flex flex-wrap justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            {workspace.name}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {workspace.description || 'Workspace boards'}
                        </p>
                    </div>
                    <div className="flex gap-2">
                        {canManage && (
                            <Button
                                variant="outline"
                                onClick={() => setEditOpen(true)}
                            >
                                Edit workspace
                            </Button>
                        )}
                        {canDelete && (
                            <Button
                                variant="outline"
                                onClick={() => {
                                    if (
                                        window.confirm(
                                            'Delete this workspace? You can restore it later as an admin.',
                                        )
                                    )
                                        router.delete(
                                            `/workspaces/${workspace.id}`,
                                        );
                                }}
                            >
                                Delete workspace
                            </Button>
                        )}
                        {canCreateBoard && (
                            <Button onClick={() => setOpen(true)}>
                                <Plus /> New board
                            </Button>
                        )}
                    </div>
                </header>
                {workspace.boards.length ? (
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {workspace.boards.map((board) => (
                            <Link
                                href={`/boards/${board.id}`}
                                key={board.id}
                                className="rounded-xl border bg-card p-5 transition-colors hover:bg-accent"
                            >
                                <h2 className="font-semibold">{board.name}</h2>
                                <p className="mt-2 line-clamp-2 min-h-10 text-sm text-muted-foreground">
                                    {board.description || 'A workspace board'}
                                </p>
                                <div className="mt-4 flex justify-between text-xs text-muted-foreground">
                                    <span>
                                        {board.visibility === 'private'
                                            ? 'Private'
                                            : 'Workspace'}
                                    </span>
                                    <span>{board.lists_count} lists</span>
                                </div>
                            </Link>
                        ))}
                    </div>
                ) : (
                    <div className="rounded-xl border border-dashed p-10 text-center">
                        <h2 className="font-semibold">No boards yet</h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Create a board to get this workspace started.
                        </p>
                    </div>
                )}
            </main>
            <Dialog open={editOpen} onOpenChange={setEditOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Edit workspace</DialogTitle>
                        <DialogDescription>
                            Update workspace details.
                        </DialogDescription>
                    </DialogHeader>
                    <form
                        className="grid gap-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            workspaceForm.patch(`/workspaces/${workspace.id}`, {
                                onSuccess: () => setEditOpen(false),
                            });
                        }}
                    >
                        <label className="grid gap-2 text-sm">
                            Name
                            <Input
                                required
                                maxLength={150}
                                value={workspaceForm.data.name}
                                onChange={(e) =>
                                    workspaceForm.setData(
                                        'name',
                                        e.target.value,
                                    )
                                }
                            />
                            {workspaceForm.errors.name && (
                                <span className="text-destructive">
                                    {workspaceForm.errors.name}
                                </span>
                            )}
                        </label>
                        <label className="grid gap-2 text-sm">
                            Description
                            <textarea
                                className="min-h-20 rounded-md border bg-transparent p-3"
                                value={workspaceForm.data.description}
                                onChange={(e) =>
                                    workspaceForm.setData(
                                        'description',
                                        e.target.value,
                                    )
                                }
                            />
                        </label>
                        <Button disabled={workspaceForm.processing}>
                            Save workspace
                        </Button>
                    </form>
                </DialogContent>
            </Dialog>
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Create board</DialogTitle>
                        <DialogDescription>
                            Choose who can see this board.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submit} className="grid gap-4">
                        <label className="grid gap-2 text-sm">
                            Name
                            <Input
                                required
                                maxLength={150}
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                            />
                            {form.errors.name && (
                                <span className="text-destructive">
                                    {form.errors.name}
                                </span>
                            )}
                        </label>
                        <label className="grid gap-2 text-sm">
                            Description
                            <textarea
                                className="min-h-20 rounded-md border bg-transparent p-3"
                                value={form.data.description}
                                onChange={(e) =>
                                    form.setData('description', e.target.value)
                                }
                            />
                        </label>
                        <label className="grid gap-2 text-sm">
                            Visibility
                            <Select
                                value={form.data.visibility}
                                onValueChange={(value) =>
                                    form.setData('visibility', value)
                                }
                            >
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="private">
                                        Private
                                    </SelectItem>
                                    <SelectItem value="workspace">
                                        Everyone in workspace
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </label>
                        <Button disabled={form.processing}>
                            {form.processing ? 'Creating…' : 'Create board'}
                        </Button>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}
