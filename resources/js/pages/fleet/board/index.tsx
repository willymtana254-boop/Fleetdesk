import FleetLayout from '@/fleet/fleet-layout';
import { Avatar, Badge, Button, Card, EmptyState, Field, Input, Select, StatCard, kes, shortDate } from '@/fleet/ui';
import { Link, router, useForm } from '@inertiajs/react';
import { ArrowRight, BadgeCheck, CalendarDays, Check, Package, Phone, Plus, Repeat, Search, Send, Truck, X } from 'lucide-react';
import { useState, type FormEvent } from 'react';

/* ------------------------------------------------------------------ */
/* types                                                               */
/* ------------------------------------------------------------------ */

interface LoadBase {
    id: number;
    origin: string;
    destination: string;
    cargo_kg: number;
    cargo_desc: string | null;
    offered_fee: number | null;
    available_from: string;
    available_until: string | null;
    notes: string | null;
}

interface ManagerLoad extends LoadBase {
    poster: { name: string; contact: string; phone: string | null };
    matches: { trip_code: string; plate: string }[];
    my_offer: { status: string; fee: number } | null;
}

interface Interest {
    id: number;
    status: string;
    fee: number;
    message: string | null;
    from: string;
    truck: string;
    driver: string;
}

interface BrokerLoad extends LoadBase {
    status: string;
    trip: { id: number; trip_code: string; status: string } | null;
    interests: Interest[];
}

interface MyOffer {
    id: number;
    status: string;
    fee: number;
    load: { origin: string; destination: string };
    truck: string;
    driver: string;
}

type Props =
    | { role: 'manager'; filters: { origin: string; destination: string }; loads: ManagerLoad[]; myOffers: MyOffer[]; trucks: { id: number; plate: string; capacity_kg: number | null }[]; drivers: { id: number; name: string }[] }
    | { role: 'broker'; myLoads: BrokerLoad[] };

const period = (l: LoadBase) => (l.available_until ? `${shortDate(l.available_from)} – ${shortDate(l.available_until)}` : `From ${shortDate(l.available_from)}`);

function RouteLine({ origin, destination }: { origin: string; destination: string }) {
    return (
        <div className="flex flex-wrap items-center gap-2 text-lg font-bold">
            <span className="h-2.5 w-2.5 rounded-full bg-amber-500" />
            {origin}
            <ArrowRight className="h-4 w-4 text-slate-400" />
            {destination}
        </div>
    );
}

export default function Board(props: Props) {
    return props.role === 'broker' ? <BrokerView loads={props.myLoads} /> : <ManagerView {...props} />;
}

/* ------------------------------------------------------------------ */
/* fleet manager: browse loads, offer a truck                          */
/* ------------------------------------------------------------------ */

function ManagerView({ filters, loads, myOffers, trucks, drivers }: Extract<Props, { role: 'manager' }>) {
    const [origin, setOrigin] = useState(filters.origin);
    const [destination, setDestination] = useState(filters.destination);

    const search = (e: FormEvent) => {
        e.preventDefault();
        router.get('/board', { origin, destination }, { preserveState: true, replace: true });
    };

    const withMatch = loads.filter((l) => l.matches.length > 0).length;
    const pending = myOffers.filter((o) => o.status === 'pending').length;

    return (
        <FleetLayout title="Return loads" subtitle="Fill the trip home: loads posted by verified brokers along your routes" icon={Repeat}>
            <div className="grid gap-4 sm:grid-cols-3">
                <StatCard label="Open loads" value={String(loads.length)} hint="Available right now" icon={Package} tone="sky" />
                <StatCard label="Match your trucks" value={String(withMatch)} hint="Start where a truck is arriving" icon={Truck} tone={withMatch ? 'amber' : 'slate'} />
                <StatCard label="Offers pending" value={String(pending)} hint="Waiting for the broker" icon={Send} tone="slate" />
            </div>

            <Card>
                <form onSubmit={search} className="flex flex-wrap gap-3">
                    <div className="relative min-w-[12rem] flex-1">
                        <Search className="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <Input className="pl-10" placeholder="Loading from… (e.g. Nairobi)" value={origin} onChange={(e) => setOrigin(e.target.value)} />
                    </div>
                    <div className="relative min-w-[12rem] flex-1">
                        <Search className="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <Input className="pl-10" placeholder="Going to… (e.g. Eldoret)" value={destination} onChange={(e) => setDestination(e.target.value)} />
                    </div>
                    <Button type="submit" variant="dark">
                        Search
                    </Button>
                </form>
            </Card>

            {loads.length === 0 ? (
                <Card>
                    <EmptyState title="No open loads" hint="Loads posted by your verified brokers appear here. Add brokers on the Brokers page." icon={Package} />
                </Card>
            ) : (
                <div className="grid gap-4 lg:grid-cols-2">
                    {loads.map((l) => (
                        <LoadCard key={l.id} load={l} trucks={trucks} drivers={drivers} />
                    ))}
                </div>
            )}

            {myOffers.length > 0 && (
                <Card title="My offers" icon={Send}>
                    <ul className="divide-y divide-slate-100 dark:divide-slate-800">
                        {myOffers.map((o) => (
                            <li key={o.id} className="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
                                <div>
                                    <p className="font-semibold">
                                        {o.load.origin} → {o.load.destination}
                                    </p>
                                    <p className="text-xs text-slate-500">
                                        {o.truck} · {o.driver}
                                    </p>
                                </div>
                                <div className="flex items-center gap-3">
                                    <span className="font-bold">{kes(o.fee)}</span>
                                    <Badge value={o.status} />
                                </div>
                            </li>
                        ))}
                    </ul>
                </Card>
            )}
        </FleetLayout>
    );
}

function LoadCard({ load, trucks, drivers }: { load: ManagerLoad; trucks: { id: number; plate: string; capacity_kg: number | null }[]; drivers: { id: number; name: string }[] }) {
    const [open, setOpen] = useState(false);
    const form = useForm({
        truck_id: '',
        driver_id: '',
        fee: load.offered_fee ? String(load.offered_fee / 100) : '',
        message: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(`/board/loads/${load.id}/interest`, { preserveScroll: true, onSuccess: () => setOpen(false) });
    };

    const tooHeavy = (capacity: number | null) => capacity !== null && capacity < load.cargo_kg;

    return (
        <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div className="flex items-start justify-between gap-3">
                <RouteLine origin={load.origin} destination={load.destination} />
                <div className="text-right">
                    <p className="text-lg font-bold text-emerald-600 dark:text-emerald-400">{load.offered_fee ? kes(load.offered_fee) : 'Negotiable'}</p>
                    <p className="text-[11px] uppercase tracking-wide text-slate-500">Offered fee</p>
                </div>
            </div>

            {load.matches.length > 0 && (
                <p className="mt-3 flex items-center gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800 dark:bg-amber-500/10 dark:text-amber-300">
                    <Truck className="h-4 w-4" />
                    Your truck {load.matches.map((m) => m.plate).join(', ')} is arriving at {load.origin} ({load.matches.map((m) => m.trip_code).join(', ')})
                </p>
            )}

            <div className="mt-3 flex flex-wrap gap-x-5 gap-y-1.5 text-sm text-slate-600 dark:text-slate-300">
                <span className="flex items-center gap-1.5">
                    <Package className="h-4 w-4 text-slate-400" />
                    {load.cargo_kg.toLocaleString()} kg{load.cargo_desc ? ` · ${load.cargo_desc}` : ''}
                </span>
                <span className="flex items-center gap-1.5">
                    <CalendarDays className="h-4 w-4 text-slate-400" />
                    {period(load)}
                </span>
            </div>
            {load.notes && <p className="mt-2 text-sm text-slate-500">{load.notes}</p>}

            <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4 dark:border-slate-800">
                <div className="flex items-center gap-2.5">
                    <Avatar name={load.poster.name} />
                    <div>
                        <p className="flex items-center gap-1 text-sm font-semibold">
                            {load.poster.name} <BadgeCheck className="h-4 w-4 text-sky-500" />
                        </p>
                        {load.poster.phone && (
                            <p className="flex items-center gap-1 text-xs text-slate-500">
                                <Phone className="h-3 w-3" /> {load.poster.phone}
                            </p>
                        )}
                    </div>
                </div>

                {load.my_offer ? (
                    <div className="flex items-center gap-2 text-sm">
                        <span className="text-slate-500">Your offer {kes(load.my_offer.fee)}</span>
                        <Badge value={load.my_offer.status} />
                    </div>
                ) : (
                    <Button onClick={() => setOpen((o) => !o)} variant={open ? 'ghost' : 'primary'}>
                        {open ? 'Close' : 'I can carry this'}
                    </Button>
                )}
            </div>

            {open && !load.my_offer && (
                <form onSubmit={submit} className="mt-4 grid gap-3 rounded-xl bg-slate-50 p-4 dark:bg-slate-800/50 sm:grid-cols-2">
                    <Field label="Truck" error={form.errors.truck_id}>
                        <Select required value={form.data.truck_id} onChange={(e) => form.setData('truck_id', e.target.value)}>
                            <option value="">Select truck…</option>
                            {trucks.map((t) => (
                                <option key={t.id} value={t.id}>
                                    {t.plate}
                                    {t.capacity_kg ? ` (${t.capacity_kg.toLocaleString()} kg)` : ''}
                                    {tooHeavy(t.capacity_kg) ? ' · too small' : ''}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    <Field label="Driver" error={form.errors.driver_id}>
                        <Select required value={form.data.driver_id} onChange={(e) => form.setData('driver_id', e.target.value)}>
                            <option value="">Select driver…</option>
                            {drivers.map((d) => (
                                <option key={d.id} value={d.id}>
                                    {d.name}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    <Field label="Your price (KES)" error={form.errors.fee}>
                        <Input required type="number" min={1} step="0.01" value={form.data.fee} onChange={(e) => form.setData('fee', e.target.value)} />
                    </Field>
                    <Field label="Message to broker" error={form.errors.message}>
                        <Input value={form.data.message} onChange={(e) => form.setData('message', e.target.value)} placeholder="e.g. Truck arrives Tuesday morning" />
                    </Field>
                    <div className="sm:col-span-2">
                        <Button type="submit" disabled={form.processing} className="w-full sm:w-auto">
                            <Send className="h-4 w-4" /> Send offer
                        </Button>
                    </div>
                </form>
            )}
        </section>
    );
}

/* ------------------------------------------------------------------ */
/* broker: post loads, review offers                                   */
/* ------------------------------------------------------------------ */

function BrokerView({ loads }: { loads: BrokerLoad[] }) {
    const today = new Date().toISOString().slice(0, 10);
    const form = useForm({
        origin: '',
        destination: '',
        cargo_kg: '',
        cargo_desc: '',
        offered_fee: '',
        available_from: today,
        available_until: '',
        contact_phone: '',
        notes: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/board/loads', { preserveScroll: true, onSuccess: () => form.reset('origin', 'destination', 'cargo_kg', 'cargo_desc', 'offered_fee', 'available_until', 'notes') });
    };

    const cancel = (id: number) => {
        if (confirm('Cancel this load? Pending offers will be declined.')) router.post(`/board/loads/${id}/cancel`, {}, { preserveScroll: true });
    };

    return (
        <FleetLayout title="Return loads" subtitle="Post a load and let fleet owners with an empty truck offer to carry it" icon={Repeat}>
            <Card title="Post a load" icon={Plus}>
                <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Field label="Loading from" error={form.errors.origin}>
                        <Input required value={form.data.origin} onChange={(e) => form.setData('origin', e.target.value)} placeholder="Nairobi" />
                    </Field>
                    <Field label="Going to" error={form.errors.destination}>
                        <Input required value={form.data.destination} onChange={(e) => form.setData('destination', e.target.value)} placeholder="Eldoret" />
                    </Field>
                    <Field label="Weight (kg)" error={form.errors.cargo_kg}>
                        <Input required type="number" min={1} value={form.data.cargo_kg} onChange={(e) => form.setData('cargo_kg', e.target.value)} />
                    </Field>
                    <Field label="What is it?" error={form.errors.cargo_desc}>
                        <Input value={form.data.cargo_desc} onChange={(e) => form.setData('cargo_desc', e.target.value)} placeholder="Fertilizer, 50kg bags" />
                    </Field>
                    <Field label="Offered fee (KES)" error={form.errors.offered_fee}>
                        <Input type="number" min={1} step="0.01" value={form.data.offered_fee} onChange={(e) => form.setData('offered_fee', e.target.value)} placeholder="Empty = negotiable" />
                    </Field>
                    <Field label="Ready from" error={form.errors.available_from}>
                        <Input required type="date" value={form.data.available_from} onChange={(e) => form.setData('available_from', e.target.value)} />
                    </Field>
                    <Field label="Ready until" error={form.errors.available_until}>
                        <Input type="date" value={form.data.available_until} onChange={(e) => form.setData('available_until', e.target.value)} />
                    </Field>
                    <Field label="Contact phone" error={form.errors.contact_phone}>
                        <Input value={form.data.contact_phone} onChange={(e) => form.setData('contact_phone', e.target.value)} placeholder="Defaults to your phone" />
                    </Field>
                    <div className="sm:col-span-2 lg:col-span-3">
                        <Field label="Notes" error={form.errors.notes}>
                            <Input value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} placeholder="Loading time, access, anything the driver should know" />
                        </Field>
                    </div>
                    <div className="flex items-end">
                        <Button type="submit" disabled={form.processing} className="w-full">
                            <Plus className="h-4 w-4" /> Post load
                        </Button>
                    </div>
                </form>
            </Card>

            <h2 className="text-sm font-semibold text-slate-500">My loads ({loads.length})</h2>
            {loads.length === 0 ? (
                <Card>
                    <EmptyState title="You have not posted any loads" hint="Post one above and fleet owners with an empty truck can offer to carry it." icon={Package} />
                </Card>
            ) : (
                <div className="space-y-4">
                    {loads.map((l) => (
                        <section key={l.id} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <RouteLine origin={l.origin} destination={l.destination} />
                                    <p className="mt-1.5 text-sm text-slate-500">
                                        {l.cargo_kg.toLocaleString()} kg{l.cargo_desc ? ` · ${l.cargo_desc}` : ''} · {period(l)} · {l.offered_fee ? kes(l.offered_fee) : 'Negotiable'}
                                    </p>
                                </div>
                                <div className="flex items-center gap-2">
                                    <Badge value={l.status} />
                                    {l.status === 'open' && (
                                        <Button variant="danger" onClick={() => cancel(l.id)} className="px-3 py-1.5">
                                            Cancel
                                        </Button>
                                    )}
                                </div>
                            </div>

                            {l.trip && (
                                <p className="mt-3 rounded-lg bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300">
                                    Booked as trip {l.trip.trip_code} ({l.trip.status.replace('_', ' ')})
                                </p>
                            )}

                            {l.interests.length > 0 && (
                                <ul className="mt-4 divide-y divide-slate-100 rounded-xl border border-slate-200 dark:divide-slate-800 dark:border-slate-800">
                                    {l.interests.map((i) => (
                                        <li key={i.id} className="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                                            <div className="min-w-0">
                                                <p className="flex items-center gap-2 text-sm font-semibold">
                                                    <Truck className="h-4 w-4 text-slate-400" /> {i.truck} · {i.driver}
                                                </p>
                                                <p className="text-xs text-slate-500">
                                                    from {i.from}
                                                    {i.message ? ` · "${i.message}"` : ''}
                                                </p>
                                            </div>
                                            <div className="flex items-center gap-3">
                                                <span className="text-sm font-bold">{kes(i.fee)}</span>
                                                {i.status === 'pending' && l.status === 'open' ? (
                                                    <>
                                                        <Button onClick={() => router.post(`/board/interests/${i.id}/accept`, {}, { preserveScroll: true })} className="px-3 py-1.5">
                                                            <Check className="h-4 w-4" /> Accept
                                                        </Button>
                                                        <Button variant="ghost" onClick={() => router.post(`/board/interests/${i.id}/decline`, {}, { preserveScroll: true })} className="px-3 py-1.5">
                                                            <X className="h-4 w-4" />
                                                        </Button>
                                                    </>
                                                ) : (
                                                    <Badge value={i.status} />
                                                )}
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}
                            {l.interests.length === 0 && l.status === 'open' && <p className="mt-3 text-xs text-slate-500">No offers yet. You will get an SMS when a fleet owner offers a truck.</p>}
                        </section>
                    ))}
                </div>
            )}
            <Link href="/dashboard" className="text-center text-sm font-semibold text-slate-500 hover:text-slate-900 dark:hover:text-white">
                ← Back to dashboard
            </Link>
        </FleetLayout>
    );
}

Board.layout = {
    breadcrumbs: [
        { title: 'Fleet', href: '/trips' },
        { title: 'Return loads', href: '/board' },
    ],
};
