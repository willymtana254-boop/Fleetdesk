import { Head, Link, usePage } from '@inertiajs/react';
import { BadgeCheck, Building2, MessageSquare, Repeat, Route, Truck, Users, Wallet, type LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

const tabs: { href: string; label: string; icon: LucideIcon; roles: string[] }[] = [
    { href: '/trips', label: 'Trips', icon: Route, roles: ['manager', 'accountant'] },
    { href: '/payments', label: 'Payments', icon: Wallet, roles: ['manager', 'accountant'] },
    { href: '/board', label: 'Return loads', icon: Repeat, roles: ['manager', 'broker'] },
    { href: '/messages', label: 'Messages', icon: MessageSquare, roles: ['manager'] },
    { href: '/trucks', label: 'Trucks', icon: Truck, roles: ['manager'] },
    { href: '/drivers', label: 'Drivers', icon: Users, roles: ['manager'] },
    { href: '/clients', label: 'Clients', icon: Building2, roles: ['manager'] },
    { href: '/brokers', label: 'Brokers', icon: BadgeCheck, roles: ['manager'] },
];

/**
 * Page chrome for the fleet screens: header + tabs.
 * The sidebar/app shell comes from the starter kit's default layout; each page
 * sets its breadcrumbs with `Page.layout = { breadcrumbs: [...] }`.
 */
export default function FleetLayout({
    title,
    subtitle,
    icon: Icon = Truck,
    actions,
    children,
}: {
    title: string;
    subtitle?: string;
    icon?: LucideIcon;
    actions?: ReactNode;
    children: ReactNode;
}) {
    const page = usePage<{ auth: { user?: { role?: string } } }>();
    const role = page.props.auth?.user?.role ?? '';
    const path = page.url.split('?')[0];

    return (
        <>
            <Head title={title} />
            <div className="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 md:p-6">
                {/* header */}
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <span
                            className="flex h-12 w-12 items-center justify-center rounded-2xl text-slate-900 shadow-md"
                            style={{ background: 'linear-gradient(135deg, #fbbf24, #f59e0b)' }}
                        >
                            <Icon className="h-6 w-6" />
                        </span>
                        <div>
                            <h1 className="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{title}</h1>
                            {subtitle && <p className="text-sm text-slate-500">{subtitle}</p>}
                        </div>
                    </div>
                    {actions}
                </div>

                {/* tabs */}
                <nav className="flex w-full gap-1 overflow-x-auto rounded-2xl border border-slate-200 bg-white p-1.5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:w-fit">
                    {tabs
                        .filter((t) => t.roles.includes(role))
                        .map((t) => {
                            const active = path.startsWith(t.href);
                            return (
                                <Link
                                    key={t.href}
                                    href={t.href}
                                    className={`flex items-center gap-2 whitespace-nowrap rounded-xl px-4 py-2 text-sm font-semibold transition ${
                                        active
                                            ? 'bg-slate-900 text-white shadow-sm dark:bg-amber-500 dark:text-slate-900'
                                            : 'text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800'
                                    }`}
                                >
                                    <t.icon className="h-4 w-4" />
                                    {t.label}
                                </Link>
                            );
                        })}
                </nav>

                {children}
            </div>
        </>
    );
}
