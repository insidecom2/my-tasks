import { Head, Link, router, useForm } from '@inertiajs/react';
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

type List = { id: string; name: string; is_completed: boolean };
type BoardData = {
    id: string;
    name: string;
    description: string | null;
    visibility: string;
    workspace: { id: string; name: string };
    lists: List[];
};
export default function BoardShow({
    board,
    archivedLists = [],
    canManage,
}: {
    board: BoardData;
    archivedLists?: { id: string; name: string }[];
    canManage: boolean;
}) {
    const [open, setOpen] = useState(false);
    const form = useForm({
        name: board.name,
        description: board.description ?? '',
        visibility: board.visibility,
    });
    function update(event: FormEvent) {
        event.preventDefault();
        form.patch(`/boards/${board.id}`, { onSuccess: () => setOpen(false) });
    }
    return (
        <>
            <Head title={board.name} />
            <main className="flex flex-1 flex-col gap-6 p-6 md:p-10">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <Link
                            href={`/workspaces/${board.workspace.id}`}
                            className="text-sm text-muted-foreground hover:underline"
                        >
                            {board.workspace.name}
                        </Link>
                        <h1 className="mt-2 text-2xl font-semibold">
                            {board.name}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {board.description || 'Board overview'}
                        </p>
                    </div>
                    {canManage && (
                        <div className="flex gap-2">
                            <Button
                                variant="outline"
                                onClick={() => setOpen(true)}
                            >
                                Board settings
                            </Button>
                            <Button
                                variant="outline"
                                onClick={() =>
                                    router.post(`/boards/${board.id}/archive`)
                                }
                            >
                                Archive board
                            </Button>
                        </div>
                    )}
                </div>
                {canManage && <div className="flex flex-wrap gap-2">
                    <Button onClick={() => { const name = window.prompt('List name'); if (name?.trim()) router.post(`/boards/${board.id}/lists`, { name: name.trim() }); }}>Add list</Button>
                    {board.lists.map((list, index) => <div key={list.id} className="flex gap-1">
                        <Button size="sm" variant="outline" disabled={index === 0} aria-label={`Move ${list.name} left`} onClick={() => { const ids = board.lists.map((item) => item.id); [ids[index - 1], ids[index]] = [ids[index], ids[index - 1]]; router.patch(`/boards/${board.id}/lists/order`, { lists: ids }); }}>←</Button>
                        <Button size="sm" variant="outline" disabled={index === board.lists.length - 1} aria-label={`Move ${list.name} right`} onClick={() => { const ids = board.lists.map((item) => item.id); [ids[index], ids[index + 1]] = [ids[index + 1], ids[index]]; router.patch(`/boards/${board.id}/lists/order`, { lists: ids }); }}>→</Button>
                    </div>)}
                    {archivedLists.map((list) => <Button key={list.id} size="sm" variant="outline" onClick={() => router.post(`/boards/${board.id}/lists/${list.id}/restore`)}>Restore {list.name}</Button>)}
                </div>}
                <section className="flex min-h-64 gap-4 overflow-x-auto pb-4">
                    {board.lists.map((list) => (
                        <div
                            key={list.id}
                            className="w-72 shrink-0 rounded-xl bg-muted/50 p-3"
                        >
                            <header className="mb-3 flex items-center justify-between px-1">
                                <div className="flex items-center gap-2"><h2 className="font-medium">{list.name}</h2>{canManage && <><Button size="sm" variant="ghost" onClick={() => { const name = window.prompt('Rename list', list.name); if (name?.trim()) router.patch(`/lists/${list.id}`, { name: name.trim() }); }}>Rename</Button><Button size="sm" variant="ghost" onClick={() => router.patch(`/lists/${list.id}`, { is_completed: !list.is_completed })}>{list.is_completed ? 'Reopen' : 'Complete'}</Button><Button size="sm" variant="ghost" onClick={() => router.post(`/lists/${list.id}/archive`)}>Archive</Button></>}</div>
                                {list.is_completed && (
                                    <span className="text-xs text-muted-foreground">
                                        Completed
                                    </span>
                                )}
                            </header>
                            <div className="min-h-32 rounded-lg border border-dashed bg-background/60 p-4 text-center text-sm text-muted-foreground">
                                No tasks yet
                            </div>
                        </div>
                    ))}
                </section>
            </main>
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Board settings</DialogTitle>
                        <DialogDescription>
                            Update the board name and visibility.
                        </DialogDescription>
                    </DialogHeader>
                    <form className="grid gap-4" onSubmit={update}>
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
                            {form.processing ? 'Saving…' : 'Save changes'}
                        </Button>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}
