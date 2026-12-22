import { Head, Link, useForm } from '@inertiajs/react';
import { FolderKanban, Plus } from 'lucide-react';
import { FormEvent, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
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
    color: string | null;
    boards: Board[];
};

export default function WorkspacesIndex({
    workspaces,
    canCreate,
}: {
    workspaces: Workspace[];
    canCreate: boolean;
}) {
    const [open, setOpen] = useState(false);
    const form = useForm({ name: '', description: '', color: '#2563EB' });
    function submit(event: FormEvent) {
        event.preventDefault();
        form.post('/workspaces', {
            onSuccess: () => {
                setOpen(false);
                form.reset();
            },
        });
    }
    return (
        <>
            <Head title="Workspaces" />
            <main className="flex flex-1 flex-col gap-6 p-6 md:p-10">
                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold">Workspaces</h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Your teams and boards in one place.
                        </p>
                    </div>
                    {canCreate && (
                        <Button onClick={() => setOpen(true)}>
                            <Plus /> New workspace
                        </Button>
                    )}
                </header>
                {workspaces.length ? (
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {workspaces.map((workspace) => (
                            <section
                                key={workspace.id}
                                className="rounded-xl border bg-card p-5"
                            >
                                <Link
                                    href={`/workspaces/${workspace.id}`}
                                    className="text-lg font-semibold hover:underline"
                                >
                                    {workspace.name}
                                </Link>
                                <p className="mt-2 line-clamp-2 min-h-10 text-sm text-muted-foreground">
                                    {workspace.description ||
                                        'No workspace description yet.'}
                                </p>
                                <div className="mt-5 grid gap-2">
                                    {workspace.boards.map((board) => (
                                        <Link
                                            key={board.id}
                                            href={`/boards/${board.id}`}
                                            className="flex items-center justify-between rounded-lg border px-3 py-2 text-sm hover:bg-accent"
                                        >
                                            <span>{board.name}</span>
                                            <span className="text-xs text-muted-foreground">
                                                {board.visibility}
                                            </span>
                                        </Link>
                                    ))}
                                    {workspace.boards.length === 0 && (
                                        <p className="text-sm text-muted-foreground">
                                            No boards yet
                                        </p>
                                    )}
                                </div>
                            </section>
                        ))}
                    </div>
                ) : (
                    <div className="flex min-h-72 flex-col items-center justify-center gap-3 rounded-xl border border-dashed p-8 text-center">
                        <FolderKanban className="size-7 text-muted-foreground" />
                        <h2 className="font-semibold">No workspaces yet</h2>
                        <p className="text-sm text-muted-foreground">
                            Workspaces and boards you can access will appear
                            here.
                        </p>
                    </div>
                )}
            </main>
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Create workspace</DialogTitle>
                        <DialogDescription>
                            Start a shared space for your boards.
                        </DialogDescription>
                    </DialogHeader>
                    <form className="grid gap-4" onSubmit={submit}>
                        <label className="grid gap-2 text-sm">
                            Name
                            <Input
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                                required
                                maxLength={150}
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
                            Color
                            <Input
                                type="color"
                                className="h-10"
                                value={form.data.color}
                                onChange={(e) =>
                                    form.setData('color', e.target.value)
                                }
                            />
                        </label>
                        <Button disabled={form.processing}>
                            {form.processing ? 'Creating…' : 'Create workspace'}
                        </Button>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}
