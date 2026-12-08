import { Link, usePage } from '@inertiajs/react';
import { BadgeCheck, Building2, LayoutGrid, MessageSquare, Repeat, Route, Truck, Users, Wallet } from 'lucide-react';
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
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

// Fleet pages, shown only to the roles allowed to open them.
const fleetNavItems: (NavItem & { roles: string[] })[] = [
    { title: 'Trips', href: '/trips', icon: Route, roles: ['manager', 'accountant'] },
    { title: 'Payments', href: '/payments', icon: Wallet, roles: ['manager', 'accountant'] },
    { title: 'Return loads', href: '/board', icon: Repeat, roles: ['manager', 'broker'] },
    { title: 'Messages', href: '/messages', icon: MessageSquare, roles: ['manager'] },
    { title: 'Trucks', href: '/trucks', icon: Truck, roles: ['manager'] },
    { title: 'Drivers', href: '/drivers', icon: Users, roles: ['manager'] },
    { title: 'Clients', href: '/clients', icon: Building2, roles: ['manager'] },
    { title: 'Brokers', href: '/brokers', icon: BadgeCheck, roles: ['manager'] },
];

export function AppSidebar() {
    const { auth } = usePage<{ auth: { user?: { role?: string } } }>().props;
    const role = auth?.user?.role ?? '';

    const navItems: NavItem[] = [
        ...mainNavItems,
        ...fleetNavItems.filter((item) => item.roles.includes(role)),
    ];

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
                <NavMain items={navItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
