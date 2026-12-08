import { Avatar, Badge, Card, EmptyState, ProgressBar, StatCard, kes } from '@/fleet/ui';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, BadgeCheck, Banknote, Building2, Clock, Plus, Repeat, Route, TriangleAlert, Truck, Users, Wallet } from 'lucide-react';
import { useEffect, useState } from 'react';

interface Summary {
    stats: {
        total: number;
        active: number;
        delivered: number;
        collected: number;
        outstanding: number;
        unmatched_count: number;
        unmatched_total: number;
    };
    recent: {
        id: number;
        trip_code: string;
        status: string;
        origin: string;
        destination: string;
        plate: string;
        client: string;
        agreed_fee: number;
        paid_cents: number;
    }[];
}

const actions = [
    { href: '/trips/create', label: 'New trip', hint: 'Log a load and get a Trip ID', icon: Plus, roles: ['manager'] },
    { href: '/trips', label: 'All trips', hint: 'Track every load', icon: Route, roles: ['manager', 'accountant'] },
    { href: '/payments', label: 'Payments', hint: 'M-Pesa in and out', icon: Wallet, roles: ['manager', 'accountant'] },
    { href: '/board', label: 'Return loads', hint: 'Fill empty trips home', icon: Repeat, roles: ['manager', 'broker'] },
    { href: '/trucks', label: 'Trucks', hint: 'Your fleet', icon: Truck, roles: ['manager'] },
    { href: '/drivers', label: 'Drivers', hint: 'Who is on the road', icon: Users, roles: ['manager'] },
    { href: '/clients', label: 'Clients', hint: 'Who you haul for', icon: Building2, roles: ['manager'] },
    { href: '/brokers', label: 'Brokers', hint: 'Verified load posters', icon: BadgeCheck, roles: ['manager'] },
];

export default function Dashboard() {
    const { auth } = usePage<{ auth: { user: { name: string; role?: string } } }>().props;
    const role = auth.user.role ?? '';
    const canSee = role === 'manager' || role === 'accountant';

    const [data, setData] = useState<Summary | null>(null);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        if (!canSee) return;
        fetch('/fleet/summary', { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then((r) => (r.ok ? r.json() : Promise.reject(r.status)))
            .then(setData)
            .catch(() => setFailed(true));
    }, [canSee]);

    const hour = new Date().getHours();
    const greeting = hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';
    const s = data?.stats;

    return (
        <>
            <Head title="Dashboard" />
            <div className="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 md:p-6">
                {/* welcome banner */}
                <section
                    className="overflow-hidden rounded-3xl p-6 text-white shadow-lg md:p-8"
                    style={{ background: 'linear-gradient(135deg, #0f172a 0%, #1e293b 55%, #b45309 130%)' }}
                >
                    <p className="text-xs font-semibold uppercase tracking-[0.2em] text-amber-400">FleetDesk</p>
                    <h1 className="mt-2 text-3xl font-bold tracking-tight">
                        {greeting}, {auth.user.name.split(' ')[0]}
                    </h1>
                    <p className="mt-1 max-w-xl text-sm text-slate-300">
                        {canSee
                            ? 'Here is where your fleet and your money stand today.'
                            : role === 'broker'
                              ? 'Post loads and review offers from fleet owners with empty trucks.'
                              : 'Your account is a driver account. Use the trip link or WhatsApp your manager sent you.'}
                    </p>
                </section>

                {canSee && (
                    <>
                        {s && s.unmatched_count > 0 && (
                            <Link
                                href="/payments"
                                className="flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm shadow-sm transition hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/10"
                            >
                                <TriangleAlert className="h-5 w-5 shrink-0 text-amber-600" />
                                <span className="flex-1">
                                    <strong>{s.unmatched_count}</strong> payment{s.unmatched_count > 1 ? 's' : ''} ({kes(s.unmatched_total)}) arrived without a valid Trip ID and need review.
                                </span>
                                <ArrowRight className="h-4 w-4" />
                            </Link>
                        )}

                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <StatCard label="Total trips" value={s ? String(s.total) : '…'} hint={s ? `${s.delivered} delivered` : undefined} icon={Route} tone="slate" />
                            <StatCard label="On the road" value={s ? String(s.active) : '…'} hint="Loaded or in transit" icon={Truck} tone="sky" />
                            <StatCard label="Collected" value={s ? kes(s.collected) : '…'} hint="Matched M-Pesa payments" icon={Banknote} tone="emerald" />
                            <StatCard label="Outstanding" value={s ? kes(s.outstanding) : '…'} hint="Still owed by clients" icon={Clock} tone={s && s.outstanding > 0 ? 'amber' : 'emerald'} />
                        </div>

                        <div className="grid gap-6 lg:grid-cols-3">
                            <Card title="Recent trips" icon={Route} className="lg:col-span-2" actions={<Link href="/trips" className="text-xs font-semibold text-amber-700 hover:underline dark:text-amber-400">View all</Link>}>
                                {failed && <EmptyState title="Could not load trips" hint="Refresh the page to try again." icon={Route} />}
                                {!failed && !data && <p className="py-8 text-center text-sm text-slate-500">Loading…</p>}
                                {data && data.recent.length === 0 && <EmptyState title="No trips yet" hint="Create your first trip to see it here." icon={Route} />}
                                {data && data.recent.length > 0 && (
                                    <ul className="divide-y divide-slate-100 dark:divide-slate-800">
                                        {data.recent.map((t) => (
                                            <li key={t.id}>
                                                <Link href={`/trips/${t.id}`} className="flex items-center gap-3 py-3 hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                                    <Avatar name={t.client} />
                                                    <div className="min-w-0 flex-1">
                                                        <p className="flex items-center gap-2 text-sm font-semibold">
                                                            <span className="font-mono">{t.trip_code}</span>
                                                            <span className="truncate text-slate-500">
                                                                {t.origin} → {t.destination}
                                                            </span>
                                                        </p>
                                                        <p className="text-xs text-slate-500">
                                                            {t.client} · {t.plate}
                                                        </p>
                                                        <div className="mt-1.5 max-w-xs">
                                                            <ProgressBar value={t.paid_cents} max={t.agreed_fee} />
                                                        </div>
                                                    </div>
                                                    <div className="text-right">
                                                        <p className="text-sm font-bold">{kes(t.agreed_fee)}</p>
                                                        <Badge value={t.status} />
                                                    </div>
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </Card>

                            <Card title="Quick actions" icon={Plus}>
                                <div className="grid gap-2">
                                    {actions
                                        .filter((a) => a.roles.includes(role))
                                        .map((a) => (
                                            <Link
                                                key={a.href}
                                                href={a.href}
                                                className="flex items-center gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-amber-400 hover:bg-amber-50 dark:border-slate-800 dark:hover:bg-slate-800"
                                            >
                                                <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">
                                                    <a.icon className="h-4 w-4" />
                                                </span>
                                                <span className="flex-1">
                                                    <span className="block text-sm font-semibold">{a.label}</span>
                                                    <span className="block text-xs text-slate-500">{a.hint}</span>
                                                </span>
                                                <ArrowRight className="h-4 w-4 text-slate-400" />
                                            </Link>
                                        ))}
                                </div>
                            </Card>
                        </div>
                    </>
                )}

                {role === 'broker' && (
                    <Card title="Quick actions" icon={Plus} className="max-w-md">
                        <Link
                            href="/board"
                            className="flex items-center gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-amber-400 hover:bg-amber-50 dark:border-slate-800 dark:hover:bg-slate-800"
                        >
                            <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">
                                <Repeat className="h-4 w-4" />
                            </span>
                            <span className="flex-1">
                                <span className="block text-sm font-semibold">Return loads</span>
                                <span className="block text-xs text-slate-500">Post a load and review offers</span>
                            </span>
                            <ArrowRight className="h-4 w-4 text-slate-400" />
                        </Link>
                    </Card>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: '/dashboard',
        },
    ],
};
