import { Head } from '@inertiajs/react';
import { FolderKanban } from 'lucide-react';
import { dashboard } from '@/routes';

export default function Dashboard() {
    return (
        <>
            <Head title="Dashboard" />
            <div className="flex flex-1 flex-col gap-6 p-6 md:p-10">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Dashboard
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Your work, all in one place.
                    </p>
                </div>
                <div className="flex min-h-72 flex-col items-center justify-center gap-3 rounded-xl border border-dashed bg-card p-8 text-center">
                    <div className="rounded-full bg-blue-50 p-4 text-blue-600 dark:bg-blue-950 dark:text-blue-300">
                        <FolderKanban className="size-6" />
                    </div>
                    <h2 className="text-lg font-semibold">
                        Your workspace is coming soon
                    </h2>
                    <p className="max-w-sm text-sm text-muted-foreground">
                        Boards and tasks will appear here once workspace
                        management is available.
                    </p>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
