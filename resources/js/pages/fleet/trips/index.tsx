import FleetLayout from '@/fleet/fleet-layout';
import type { Option, Paginated, TripRow } from '@/fleet/types';
import { Avatar, Badge, Button, Card, EmptyState, Input, Pagination, ProgressBar, Select, StatCard, Table, Td, kes } from '@/fleet/ui';
import { Link, router } from '@inertiajs/react';
import { ArrowRight, Banknote, Clock, Plus, Route, Search, Truck } from 'lucide-react';
import { useState, type FormEvent } from 'react';

interface Stats {
    total: number;
    active: number;
    delivered: number;
    collected: number;
    outstanding: number;
}

export default function TripsIndex({
    stats,
    trips,
    filters,
    statuses,
    canManage,
}: {
    stats: Stats;
    trips: Paginated<TripRow>;
    filters: { q: string; status: string };
    statuses: Option[];
    canManage: boolean;
}) {
    const [q, setQ] = useState(filters.q);
    const [status, setStatus] = useState(filters.status);

    const apply = (e?: FormEvent) => {
        e?.preventDefault();
        router.get('/trips', { q, status }, { preserveState: true, replace: true });
    };

    return (
        <FleetLayout
            title="Trips"
            subtitle="Every load, from dispatch to delivery and payment"
            icon={Route}
            actions={
                canManage && (
                    <Link href="/trips/create">
                        <Button>
                            <Plus className="h-4 w-4" /> New trip
                        </Button>
                    </Link>
                )
            }
        >
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label="Total trips" value={String(stats.total)} hint={`${stats.delivered} delivered`} icon={Route} tone="slate" />
                <StatCard label="On the road" value={String(stats.active)} hint="Loaded or in transit" icon={Truck} tone="sky" />
                <StatCard label="Collected" value={kes(stats.collected)} hint="Matched M-Pesa payments" icon={Banknote} tone="emerald" />
                <StatCard label="Outstanding" value={kes(stats.outstanding)} hint="Still owed by clients" icon={Clock} tone={stats.outstanding > 0 ? 'amber' : 'emerald'} />
            </div>

            <Card>
                <form onSubmit={apply} className="mb-4 flex flex-wrap gap-3">
                    <div className="relative min-w-[16rem] flex-1">
                        <Search className="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <Input className="pl-10" placeholder="Search trip ID, route, plate or client…" value={q} onChange={(e) => setQ(e.target.value)} />
                    </div>
                    <Select
                        className="w-full sm:w-44"
                        value={status}
                        onChange={(e) => {
                            setStatus(e.target.value);
                            router.get('/trips', { q, status: e.target.value }, { preserveState: true, replace: true });
                        }}
                    >
                        <option value="">All statuses</option>
                        {statuses.map((s) => (
                            <option key={s.value} value={s.value}>
                                {s.label}
                            </option>
                        ))}
                    </Select>
                    <Button type="submit" variant="dark">
                        Search
                    </Button>
                </form>

                <Table
                    head={['Trip', 'Route', 'Truck & driver', 'Client', 'Payment', 'Status']}
                    empty={trips.data.length === 0 ? <EmptyState title="No trips found" hint="Try a different search, or create a new trip." icon={Route} /> : undefined}
                >
                    {trips.data.map((t) => {
                        const paid = t.paid_cents ?? 0;
                        return (
                            <tr
                                key={t.id}
                                onClick={() => router.visit(`/trips/${t.id}`)}
                                className="cursor-pointer transition hover:bg-amber-50/60 dark:hover:bg-slate-800/50"
                            >
                                <Td>
                                    <Link href={`/trips/${t.id}`} className="font-mono text-sm font-bold text-slate-900 hover:underline dark:text-white" onClick={(e) => e.stopPropagation()}>
                                        {t.trip_code}
                                    </Link>
                                </Td>
                                <Td>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span className="h-2 w-2 rounded-full bg-amber-500" />
                                        {t.origin}
                                        <ArrowRight className="h-3.5 w-3.5 text-slate-400" />
                                        {t.destination}
                                    </div>
                                    <div className="mt-0.5 pl-4 text-xs text-slate-500">{t.cargo_kg.toLocaleString()} kg</div>
                                </Td>
                                <Td>
                                    <div className="flex items-center gap-2.5">
                                        <Avatar name={t.driver.name} />
                                        <div>
                                            <div className="font-mono text-xs font-bold tracking-wide">{t.truck.plate}</div>
                                            <div className="text-xs text-slate-500">{t.driver.name}</div>
                                        </div>
                                    </div>
                                </Td>
                                <Td>{t.client.name}</Td>
                                <Td className="min-w-[10rem]">
                                    <div className="mb-1 flex justify-between text-xs">
                                        <span className="font-semibold">{kes(paid)}</span>
                                        <span className="text-slate-500">of {kes(t.agreed_fee)}</span>
                                    </div>
                                    <ProgressBar value={paid} max={t.agreed_fee} />
                                </Td>
                                <Td>
                                    <Badge value={t.status} label={statuses.find((s) => s.value === t.status)?.label} />
                                </Td>
                            </tr>
                        );
                    })}
                </Table>
                <Pagination links={trips.links} />
            </Card>
        </FleetLayout>
    );
}

TripsIndex.layout = {
    breadcrumbs: [
        { title: 'Fleet', href: '/trips' },
        { title: 'Trips', href: '/trips' },
    ],
};
