import { Link, usePage } from '@inertiajs/react';
import {
    CalendarDays,
    CheckSquare2,
    Clock3,
    FolderKanban,
    LayoutGrid,
    Settings,
    Sun,
    UserPlus,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { create as createUser } from '@/routes/admin/users';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Workspaces',
        href: '/workspaces',
        icon: FolderKanban,
    },
];

const upcomingItems = [
    { title: 'My Tasks', icon: CheckSquare2 },
    { title: 'Today', icon: Sun },
    { title: 'Upcoming', icon: Clock3 },
    { title: 'Calendar', icon: CalendarDays },
];

export function AppSidebar() {
    const { auth } = usePage().props;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
                <SidebarMenu className="px-2">
                    {auth.user?.role === 'admin' && (
                        <SidebarMenuItem>
                            <SidebarMenuButton asChild tooltip="Create user">
                                <Link href={createUser()}>
                                    <UserPlus />
                                    <span>Create user</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    )}
                    {upcomingItems.map(({ title, icon: Icon }) => (
                        <SidebarMenuItem key={title}>
                            <SidebarMenuButton
                                disabled
                                tooltip={`${title} — coming soon`}
                            >
                                <Icon />
                                <span>{title}</span>
                                <span className="ml-auto text-xs">Soon</span>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    ))}
                    <SidebarMenuItem>
                        <SidebarMenuButton asChild tooltip="Settings">
                            <Link href="/settings/profile">
                                <Settings />
                                <span>Settings</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
