import FleetLayout from '@/fleet/fleet-layout';
import type { DeliveryDoc, Option, Summary, Transaction, TripDetail, TripEvent } from '@/fleet/types';
import { Avatar, Badge, Button, Card, EmptyState, Field, Input, Select, StatCard, dateTime, kes } from '@/fleet/ui';
import { Link, router, useForm } from '@inertiajs/react';
import {
    ArrowDownLeft,
    ArrowRight,
    ArrowUpRight,
    Banknote,
    Camera,
    Check,
    Clock,
    Copy,
    FileText,
    Fuel,
    Mail,
    MapPin,
    MessageSquare,
    Package,
    Route,
    Send,
    Smartphone,
    TrendingUp,
    Truck,
    Wallet,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';

const typeLabels: Record<string, string> = {
    client_payment: 'Client payment',
    driver_disbursement: 'Driver per-diem / advance',
    fuel: 'Fuel',
    expense: 'Other expense',
};

const steps = [
    { key: 'created', label: 'Created', icon: Package },
    { key: 'loaded', label: 'Loaded', icon: Truck },
    { key: 'in_transit', label: 'In transit', icon: Route },
    { key: 'delivered', label: 'Delivered', icon: MapPin },
    { key: 'closed', label: 'Closed', icon: Check },
];

export default function TripShow({
    trip,
    summary,
    events,
    transactions,
    nextStatuses,
    canManage,
    isMock,
    driverLink,
    documents,
}: {
    trip: TripDetail;
    summary: Summary;
    events: TripEvent[];
    transactions: Transaction[];
    nextStatuses: Option[];
    canManage: boolean;
    isMock: boolean;
    driverLink: string;
    documents: DeliveryDoc[];
}) {
    const [copied, setCopied] = useState(false);
    const copyLink = () => {
        navigator.clipboard?.writeText(driverLink).then(() => {
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        });
    };
    const sendLink = (channel: 'whatsapp' | 'sms') => router.post(`/trips/${trip.id}/send-link`, { channel }, { preserveScroll: true });

    const [docNote, setDocNote] = useState<{ ok: boolean; text: string } | null>(null);
    const sendDocs = (channel: 'email' | 'whatsapp' | 'sms') => {
        setDocNote(null);
        router.post(
            `/trips/${trip.id}/send-documents`,
            { channel },
            {
                preserveScroll: true,
                onSuccess: () => setDocNote({ ok: true, text: `Documents sent by ${channel}.` }),
                onError: (errors) => setDocNote({ ok: false, text: errors.channel ?? 'Could not send the documents.' }),
            },
        );
    };

    const outstandingKes = Math.max(summary.outstanding, 0) / 100;
    const stk = useForm({ phone: trip.client.phone, amount: outstandingKes ? String(outstandingKes) : '' });
    const expense = useForm({ type: 'fuel', amount: '', note: '', send_mpesa: false });
    const sim = useForm({ account_ref: trip.trip_code, amount: outstandingKes ? String(outstandingKes) : '' });

    const sendStk = (e: FormEvent) => {
        e.preventDefault();
        stk.post(`/trips/${trip.id}/stk`, { preserveScroll: true });
    };

    const addExpense = (e: FormEvent) => {
        e.preventDefault();
        expense.post(`/trips/${trip.id}/expenses`, { preserveScroll: true, onSuccess: () => expense.reset('amount', 'note') });
    };

    const simulate = (e: FormEvent) => {
        e.preventDefault();
        sim.post('/payments/simulate', { preserveScroll: true });
    };

    const moveTo = (status: string) => router.post(`/trips/${trip.id}/status`, { status }, { preserveScroll: true });

    const current = steps.findIndex((s) => s.key === trip.status);
    const cancelled = trip.status === 'cancelled';
    const collected = summary.agreed_fee > 0 ? Math.min(100, Math.round((summary.paid / summary.agreed_fee) * 100)) : 0;

    return (
        <FleetLayout title={trip.trip_code} subtitle="Trip details, progress and money" icon={Route}>
            {/* hero */}
            <section
                className="overflow-hidden rounded-3xl p-6 text-white shadow-lg md:p-8"
                style={{ background: 'linear-gradient(135deg, #0f172a 0%, #1e293b 55%, #b45309 130%)' }}
            >
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-[0.2em] text-amber-400">Trip {trip.trip_code}</p>
                        <h2 className="mt-2 flex flex-wrap items-center gap-3 text-3xl font-bold tracking-tight md:text-4xl">
                            {trip.origin}
                            <ArrowRight className="h-7 w-7 text-amber-400" />
                            {trip.destination}
                        </h2>
                        <div className="mt-4 flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-slate-300">
                            <span className="inline-flex items-center gap-2">
                                <Truck className="h-4 w-4 text-amber-400" />
                                <span className="font-mono font-bold tracking-wide text-white">{trip.truck.plate}</span>
                            </span>
                            <span className="inline-flex items-center gap-2">
                                <Avatar name={trip.driver.name} className="h-6 w-6 text-[10px]" />
                                {trip.driver.name}
                                {trip.driver.phone ? ` · ${trip.driver.phone}` : ''}
                            </span>
                            <span className="inline-flex items-center gap-2">
                                <Package className="h-4 w-4 text-amber-400" />
                                {trip.cargo_kg.toLocaleString()} kg for {trip.client.name}
                            </span>
                        </div>
                    </div>
                    <div className="flex flex-col items-end gap-3">
                        <Badge value={trip.status} label={trip.status.replace('_', ' ')} />
                        {canManage && nextStatuses.length > 0 && (
                            <div className="flex flex-wrap justify-end gap-2">
                                {nextStatuses.map((s) =>
                                    s.value === 'cancelled' ? (
                                        <Button key={s.value} variant="ghost" onClick={() => moveTo(s.value)} className="border-white/30 bg-transparent text-white hover:bg-white/10">
                                            Cancel trip
                                        </Button>
                                    ) : (
                                        <Button key={s.value} onClick={() => moveTo(s.value)}>
                                            <Check className="h-4 w-4" /> Mark {s.label.toLowerCase()}
                                        </Button>
                                    ),
                                )}
                            </div>
                        )}
                    </div>
                </div>

                {/* stepper */}
                {cancelled ? (
                    <p className="mt-8 rounded-xl bg-rose-500/20 px-4 py-3 text-sm font-semibold text-rose-200">This trip was cancelled.</p>
                ) : (
                    <ol className="mt-8 grid grid-cols-5 gap-2">
                        {steps.map((s, i) => {
                            const done = i < current;
                            const active = i === current;
                            return (
                                <li key={s.key} className="flex flex-col items-center gap-2 text-center">
                                    <div className="flex w-full items-center">
                                        <span className={`h-0.5 flex-1 ${i === 0 ? 'opacity-0' : done || active ? 'bg-amber-400' : 'bg-white/15'}`} />
                                        <span
                                            className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-full border-2 ${
                                                done
                                                    ? 'border-amber-400 bg-amber-400 text-slate-900'
                                                    : active
                                                      ? 'border-amber-400 bg-amber-400/20 text-amber-300 ring-4 ring-amber-400/20'
                                                      : 'border-white/20 text-white/40'
                                            }`}
                                        >
                                            {done ? <Check className="h-5 w-5" /> : <s.icon className="h-5 w-5" />}
                                        </span>
                                        <span className={`h-0.5 flex-1 ${i === steps.length - 1 ? 'opacity-0' : done ? 'bg-amber-400' : 'bg-white/15'}`} />
                                    </div>
                                    <span className={`text-xs font-semibold ${active ? 'text-amber-300' : done ? 'text-white' : 'text-white/40'}`}>{s.label}</span>
                                </li>
                            );
                        })}
                    </ol>
                )}
            </section>

            {/* money */}
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <StatCard label="Agreed fee" value={kes(summary.agreed_fee)} icon={Banknote} tone="slate" />
                <StatCard label="Paid by client" value={kes(summary.paid)} hint={`${collected}% collected`} icon={Wallet} tone="emerald" />
                <StatCard label="Outstanding" value={kes(summary.outstanding)} icon={Clock} tone={summary.outstanding > 0 ? 'amber' : 'emerald'} />
                <StatCard label="Expenses" value={kes(summary.expenses)} icon={Fuel} tone="rose" />
                <StatCard label="Profit (cash)" value={kes(summary.profit)} hint={`${kes(summary.projected_profit)} if fully paid`} icon={TrendingUp} tone={summary.profit >= 0 ? 'emerald' : 'rose'} />
            </div>

            <div className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Card title="Money in / out" icon={Wallet}>
                        {transactions.length === 0 ? (
                            <EmptyState title="No transactions yet" hint="Payments and expenses for this trip will appear here." icon={Wallet} />
                        ) : (
                            <ul className="divide-y divide-slate-100 dark:divide-slate-800">
                                {transactions.map((t) => {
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
                                                <p className="text-sm font-semibold">{typeLabels[t.type]}</p>
                                                <p className="truncate text-xs text-slate-500">
                                                    {[t.mpesa_receipt, t.payer_name, t.msisdn, t.note].filter(Boolean).join(' · ') || '—'} · {dateTime(t.created_at)}
                                                </p>
                                            </div>
                                            <div className="text-right">
                                                <p className={`text-sm font-bold ${incoming ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'}`}>
                                                    {incoming ? '+' : '−'}
                                                    {kes(t.amount)}
                                                </p>
                                                <div className="flex items-center justify-end gap-2">
                                                    {incoming && t.status === 'matched' && (
                                                        <a href={`/payments/${t.id}/receipt.pdf`} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1 text-xs font-semibold text-amber-700 hover:underline dark:text-amber-400">
                                                            <FileText className="h-3 w-3" /> Receipt
                                                        </a>
                                                    )}
                                                    <Badge value={t.status} />
                                                </div>
                                            </div>
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                    </Card>

                    <div className="grid gap-6 md:grid-cols-2">
                        <Card title="Request payment (STK push)" icon={Smartphone} tone="emerald">
                            <form onSubmit={sendStk} className="space-y-3">
                                <Field label="Client phone" error={stk.errors.phone}>
                                    <Input value={stk.data.phone} onChange={(e) => stk.setData('phone', e.target.value)} required />
                                </Field>
                                <Field label="Amount (KES)" error={stk.errors.amount}>
                                    <Input type="number" min={1} step="0.01" value={stk.data.amount} onChange={(e) => stk.setData('amount', e.target.value)} required />
                                </Field>
                                <Button type="submit" disabled={stk.processing} className="w-full">
                                    <Send className="h-4 w-4" /> Send payment prompt
                                </Button>
                            </form>
                        </Card>

                        <Card title="Record expense / per-diem" icon={Fuel} tone="rose">
                            <form onSubmit={addExpense} className="space-y-3">
                                <Field label="Type" error={expense.errors.type}>
                                    <Select value={expense.data.type} onChange={(e) => expense.setData('type', e.target.value)}>
                                        <option value="fuel">Fuel</option>
                                        <option value="driver_disbursement">Driver per-diem / advance</option>
                                        <option value="expense">Other expense</option>
                                    </Select>
                                </Field>
                                <Field label="Amount (KES)" error={expense.errors.amount}>
                                    <Input type="number" min={1} step="0.01" value={expense.data.amount} onChange={(e) => expense.setData('amount', e.target.value)} required />
                                </Field>
                                <Field label="Note" error={expense.errors.note}>
                                    <Input value={expense.data.note} onChange={(e) => expense.setData('note', e.target.value)} placeholder="e.g. Fuel at Nakuru" />
                                </Field>
                                {canManage && expense.data.type === 'driver_disbursement' && (
                                    <label className="flex items-center gap-2 text-sm font-medium">
                                        <input
                                            type="checkbox"
                                            checked={expense.data.send_mpesa}
                                            onChange={(e) => expense.setData('send_mpesa', e.target.checked)}
                                            className="h-4 w-4 rounded border-slate-300 accent-amber-500"
                                        />
                                        Send to the driver&apos;s M-Pesa now
                                    </label>
                                )}
                                <Button type="submit" disabled={expense.processing} className="w-full">
                                    {expense.data.send_mpesa ? 'Send & record' : 'Record expense'}
                                </Button>
                            </form>
                        </Card>
                    </div>

                    {isMock && (
                        <Card title="Test mode: simulate a customer paying your Paybill" icon={Smartphone} className="border-dashed">
                            <form onSubmit={simulate} className="flex flex-wrap items-end gap-3">
                                <Field label="Account number typed by payer">
                                    <Input value={sim.data.account_ref} onChange={(e) => sim.setData('account_ref', e.target.value)} />
                                </Field>
                                <Field label="Amount (KES)">
                                    <Input type="number" min={1} step="0.01" value={sim.data.amount} onChange={(e) => sim.setData('amount', e.target.value)} />
                                </Field>
                                <Button type="submit" variant="dark" disabled={sim.processing}>
                                    Simulate payment
                                </Button>
                            </form>
                        </Card>
                    )}
                </div>

                <div className="space-y-6">
                    <Card tone="amber" title="How the client pays" icon={Smartphone}>
                        <p className="text-sm text-slate-700 dark:text-slate-300">Pay via M-Pesa Paybill / Till with this account number:</p>
                        <p className="mt-3 rounded-xl bg-white px-4 py-3 text-center font-mono text-2xl font-bold tracking-wider text-slate-900 shadow-sm dark:bg-slate-950 dark:text-white">
                            {trip.trip_code}
                        </p>
                        <p className="mt-3 text-xs text-slate-600 dark:text-slate-400">The payment is matched to this trip automatically.</p>
                    </Card>

                    <Card title="Client" icon={Wallet}>
                        <div className="flex items-center gap-3">
                            <Avatar name={trip.client.name} className="h-10 w-10" />
                            <div>
                                <p className="font-semibold">{trip.client.name}</p>
                                <p className="text-xs text-slate-500">
                                    {trip.client.phone}
                                    {trip.client.email ? ` · ${trip.client.email}` : ''}
                                </p>
                            </div>
                        </div>
                        {trip.notes && <p className="mt-3 rounded-lg bg-slate-50 p-3 text-sm text-slate-600 dark:bg-slate-800 dark:text-slate-300">{trip.notes}</p>}
                    </Card>

                    <Card title="Client documents" icon={FileText}>
                        <a
                            href={`/trips/${trip.id}/waybill.pdf`}
                            target="_blank"
                            rel="noreferrer"
                            className="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold transition hover:border-amber-400 hover:bg-amber-50 dark:border-slate-700 dark:hover:bg-slate-800"
                        >
                            <span className="flex items-center gap-2">
                                <FileText className="h-4 w-4 text-amber-600" /> Waybill (PDF)
                            </span>
                            <span className="text-xs text-slate-500">Open</span>
                        </a>
                        <p className="mt-3 text-xs text-slate-500">Send the waybill and all payment receipts to {trip.client.name}:</p>
                        <div className="mt-2 grid grid-cols-3 gap-2">
                            <Button type="button" variant="dark" onClick={() => sendDocs('email')} className="px-2">
                                <Mail className="h-4 w-4" /> Email
                            </Button>
                            <Button type="button" variant="ghost" onClick={() => sendDocs('whatsapp')} className="px-2">
                                <MessageSquare className="h-4 w-4" /> WhatsApp
                            </Button>
                            <Button type="button" variant="ghost" onClick={() => sendDocs('sms')} className="px-2">
                                <Send className="h-4 w-4" /> SMS
                            </Button>
                        </div>
                        {docNote && (
                            <p className={`mt-3 rounded-lg px-3 py-2 text-xs font-semibold ${docNote.ok ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400'}`}>
                                {docNote.text}
                            </p>
                        )}
                    </Card>

                    <Card title="Driver link" icon={Smartphone} tone="sky">
                        <p className="text-xs text-slate-600 dark:text-slate-300">
                            The driver opens this on their phone to mark Loaded, On the road and Delivered, and to photograph the signed delivery note. No login, and it keeps working offline.
                        </p>
                        <div className="mt-3 flex gap-2">
                            <Input readOnly value={driverLink} onFocus={(e) => e.currentTarget.select()} className="text-xs" />
                            <Button type="button" variant="ghost" onClick={copyLink} className="px-3">
                                {copied ? <Check className="h-4 w-4" /> : <Copy className="h-4 w-4" />}
                            </Button>
                        </div>
                        {canManage && (
                            <div className="mt-3 grid grid-cols-2 gap-2">
                                <Button type="button" variant="dark" onClick={() => sendLink('whatsapp')}>
                                    <MessageSquare className="h-4 w-4" /> WhatsApp
                                </Button>
                                <Button type="button" variant="ghost" onClick={() => sendLink('sms')}>
                                    <Send className="h-4 w-4" /> SMS
                                </Button>
                            </div>
                        )}
                    </Card>

                    <Card title={`Delivery notes (${documents.length})`} icon={Camera}>
                        {documents.length === 0 ? (
                            <EmptyState title="No delivery note yet" hint="Photos from the driver appear here automatically." icon={Camera} />
                        ) : (
                            <div className="grid grid-cols-2 gap-3">
                                {documents.map((d) => (
                                    <a key={d.id} href={d.url} target="_blank" rel="noreferrer" className="group block overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
                                        <img src={d.url} alt="Delivery note" className="h-28 w-full object-cover transition group-hover:scale-105" />
                                        <p className="px-2 py-1 text-[11px] text-slate-500">
                                            {dateTime(d.created_at)} · {d.source}
                                        </p>
                                    </a>
                                ))}
                            </div>
                        )}
                    </Card>

                    <Card title="Activity" icon={Clock}>
                        <ol className="relative space-y-4 border-l-2 border-slate-200 pl-5 dark:border-slate-700">
                            {[...events].reverse().map((ev) => (
                                <li key={ev.id} className="relative">
                                    <span className="absolute -left-[1.7rem] top-1 h-3 w-3 rounded-full border-2 border-white bg-amber-500 dark:border-slate-900" />
                                    <Badge value={ev.status} label={ev.status.replace('_', ' ')} />
                                    <p className="mt-1 text-xs text-slate-500">
                                        {dateTime(ev.occurred_at)} · {ev.source}
                                        {ev.user ? ` · ${ev.user.name}` : ''}
                                    </p>
                                </li>
                            ))}
                        </ol>
                    </Card>

                    <Link href="/trips" className="block text-center text-sm font-semibold text-slate-500 hover:text-slate-900 dark:hover:text-white">
                        ← Back to all trips
                    </Link>
                </div>
            </div>
        </FleetLayout>
    );
}

TripShow.layout = {
    breadcrumbs: [
        { title: 'Fleet', href: '/trips' },
        { title: 'Trip details', href: '/trips' },
    ],
};
