import FleetLayout from '@/fleet/fleet-layout';
import type { Transaction } from '@/fleet/types';
import { Badge, Button, Card, EmptyState, Field, Input, Select, StatCard, Table, Td, dateTime, kes } from '@/fleet/ui';
import { Link, router, useForm } from '@inertiajs/react';
import { ArrowDownLeft, ArrowUpRight, Check, Inbox, Smartphone, TriangleAlert, Wallet } from 'lucide-react';
import { useState, type FormEvent } from 'react';

interface OpenTrip {
    id: number;
    trip_code: string;
    origin: string;
    destination: string;
    client: { name: string };
}

export default function Payments({
    unmatched,
    recent,
    openTrips,
    isMock,
}: {
    unmatched: Transaction[];
    recent: Transaction[];
    openTrips: OpenTrip[];
    isMock: boolean;
}) {
    const [choice, setChoice] = useState<Record<number, string>>({});
    const sim = useForm({ account_ref: '', amount: '' });

    const unmatchedTotal = unmatched.reduce((sum, t) => sum + t.amount, 0);
    const received = recent.filter((t) => t.type === 'client_payment' && t.status === 'matched').reduce((sum, t) => sum + t.amount, 0);
    const paidOut = recent.filter((t) => t.type !== 'client_payment' && t.status === 'matched').reduce((sum, t) => sum + t.amount, 0);

    const assign = (tx: Transaction) => {
        const trip_id = choice[tx.id];
        if (trip_id) router.post(`/payments/${tx.id}/assign`, { trip_id }, { preserveScroll: true });
    };

    const simulate = (e: FormEvent) => {
        e.preventDefault();
        sim.post('/payments/simulate', { preserveScroll: true, onSuccess: () => sim.reset('amount') });
    };

    return (
        <FleetLayout title="Payments" subtitle="M-Pesa money in and out, matched to trips automatically" icon={Wallet}>
            <div className="grid gap-4 sm:grid-cols-3">
                <StatCard label="Needs review" value={String(unmatched.length)} hint={unmatched.length ? `${kes(unmatchedTotal)} waiting` : 'All payments matched'} icon={TriangleAlert} tone={unmatched.length ? 'amber' : 'emerald'} />
                <StatCard label="Received (recent)" value={kes(received)} hint="Matched client payments" icon={ArrowDownLeft} tone="emerald" />
                <StatCard label="Paid out (recent)" value={kes(paidOut)} hint="Fuel, per-diem, expenses" icon={ArrowUpRight} tone="rose" />
            </div>

            <Card
                title={`Needs review (${unmatched.length})`}
                icon={unmatched.length ? TriangleAlert : Check}
                tone={unmatched.length ? 'amber' : 'emerald'}
            >
                <p className="mb-4 text-sm text-slate-600 dark:text-slate-300">
                    Money that arrived without a valid Trip ID as the account number. Pick the right trip to count it in that trip&apos;s balance.
                </p>
                {unmatched.length === 0 ? (
                    <EmptyState title="Nothing to review" hint="Every payment so far carried a valid Trip ID." icon={Check} />
                ) : (
                    <Table head={['Received', 'Amount', 'Receipt', 'Typed account no.', 'Payer', 'Assign to trip']}>
                        {unmatched.map((t) => (
                            <tr key={t.id}>
                                <Td className="whitespace-nowrap text-xs">{dateTime(t.created_at)}</Td>
                                <Td className="font-bold text-amber-700 dark:text-amber-400">{kes(t.amount)}</Td>
                                <Td className="font-mono text-xs">{t.mpesa_receipt}</Td>
                                <Td>{t.account_ref || <span className="text-slate-400">(blank)</span>}</Td>
                                <Td className="text-xs">{[t.payer_name, t.msisdn].filter(Boolean).join(' · ') || '—'}</Td>
                                <Td>
                                    <div className="flex min-w-[18rem] gap-2">
                                        <Select value={choice[t.id] ?? ''} onChange={(e) => setChoice({ ...choice, [t.id]: e.target.value })}>
                                            <option value="">Select trip…</option>
                                            {openTrips.map((trip) => (
                                                <option key={trip.id} value={trip.id}>
                                                    {trip.trip_code} · {trip.client.name} · {trip.origin}→{trip.destination}
                                                </option>
                                            ))}
                                        </Select>
                                        <Button disabled={!choice[t.id]} onClick={() => assign(t)}>
                                            Assign
                                        </Button>
                                    </div>
                                </Td>
                            </tr>
                        ))}
                    </Table>
                )}
            </Card>

            {isMock && (
                <Card title="Test mode: simulate a customer paying your Paybill" icon={Smartphone} className="border-dashed">
                    <form onSubmit={simulate} className="flex flex-wrap items-end gap-3">
                        <Field label="Account number typed by payer (try TRP-000001, or something wrong)">
                            <Input value={sim.data.account_ref} onChange={(e) => sim.setData('account_ref', e.target.value)} className="min-w-[18rem]" />
                        </Field>
                        <Field label="Amount (KES)" error={sim.errors.amount}>
                            <Input type="number" min={1} step="0.01" required value={sim.data.amount} onChange={(e) => sim.setData('amount', e.target.value)} />
                        </Field>
                        <Button type="submit" variant="dark" disabled={sim.processing}>
                            Simulate payment
                        </Button>
                    </form>
                </Card>
            )}

            <Card title="Recent transactions" icon={Inbox}>
                {recent.length === 0 ? (
                    <EmptyState title="No transactions yet" hint="Payments and expenses will show up here." icon={Wallet} />
                ) : (
                    <ul className="divide-y divide-slate-100 dark:divide-slate-800">
                        {recent.map((t) => {
                            const incoming = t.type === 'client_payment';
                            return (
                                <li key={t.id} className="flex items-center gap-3 py-3">
                                    <span
                                        className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-full ${
                                            incoming ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400' : 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-400'
                                        }`}
                                    >
                                        {incoming ? <ArrowDownLeft className="h-5 w-5" /> : <ArrowUpRight className="h-5 w-5" />}
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <p className="text-sm font-semibold capitalize">
                                            {t.type.replace('_', ' ')}
                                            {t.trip && (
                                                <>
                                                    {' · '}
                                                    <Link href={`/trips/${t.trip.id}`} className="font-mono text-amber-700 hover:underline dark:text-amber-400">
                                                        {t.trip.trip_code}
                                                    </Link>
                                                </>
                                            )}
                                        </p>
                                        <p className="truncate text-xs text-slate-500">
                                            {[t.mpesa_receipt, t.payer_name].filter(Boolean).join(' · ') || '—'} · {dateTime(t.created_at)}
                                        </p>
                                    </div>
                                    <div className="text-right">
                                        <p className={`text-sm font-bold ${incoming ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'}`}>
                                            {incoming ? '+' : '−'}
                                            {kes(t.amount)}
                                        </p>
                                        <Badge value={t.status} />
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                )}
            </Card>
        </FleetLayout>
    );
}

Payments.layout = {
    breadcrumbs: [
        { title: 'Fleet', href: '/trips' },
        { title: 'Payments', href: '/trips' },
    ],
};
