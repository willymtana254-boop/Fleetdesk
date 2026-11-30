import FleetLayout from '@/fleet/fleet-layout';
import type { Person } from '@/fleet/types';
import { Button, Card, Field, Input, Select } from '@/fleet/ui';
import { Link, useForm } from '@inertiajs/react';
import { Banknote, MapPin, Plus, TriangleAlert, Truck } from 'lucide-react';
import type { FormEvent } from 'react';

export default function CreateTrip({
    drivers,
    trucks,
    clients,
}: {
    drivers: Person[];
    trucks: { id: number; plate: string; capacity_kg: number | null }[];
    clients: { id: number; name: string; phone: string }[];
}) {
    const form = useForm({
        origin: '',
        destination: '',
        cargo_kg: '',
        agreed_fee: '',
        driver_id: '',
        truck_id: '',
        client_id: '',
        notes: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/trips');
    };

    const missing = drivers.length === 0 || trucks.length === 0 || clients.length === 0;

    return (
        <FleetLayout title="New trip" subtitle="Log a load and get a Trip ID clients can pay against" icon={Plus}>
            {missing && (
                <Card tone="amber" title="Set up your fleet first" icon={TriangleAlert}>
                    <p className="text-sm text-slate-700 dark:text-slate-300">
                        Add at least one{' '}
                        <Link href="/drivers" className="font-semibold underline">
                            driver
                        </Link>
                        ,{' '}
                        <Link href="/trucks" className="font-semibold underline">
                            truck
                        </Link>{' '}
                        and{' '}
                        <Link href="/clients" className="font-semibold underline">
                            client
                        </Link>{' '}
                        before creating a trip.
                    </p>
                </Card>
            )}

            <form onSubmit={submit} className="grid gap-6 lg:grid-cols-2">
                <Card title="Route & cargo" icon={MapPin}>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Origin" error={form.errors.origin}>
                            <Input required value={form.data.origin} onChange={(e) => form.setData('origin', e.target.value)} placeholder="Eldoret" />
                        </Field>
                        <Field label="Destination" error={form.errors.destination}>
                            <Input required value={form.data.destination} onChange={(e) => form.setData('destination', e.target.value)} placeholder="Nairobi" />
                        </Field>
                        <Field label="Cargo weight (kg)" error={form.errors.cargo_kg}>
                            <Input required type="number" min={1} value={form.data.cargo_kg} onChange={(e) => form.setData('cargo_kg', e.target.value)} />
                        </Field>
                        <Field label="Notes" error={form.errors.notes}>
                            <Input value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} placeholder="Optional" />
                        </Field>
                    </div>
                </Card>

                <Card title="Assignment & fee" icon={Truck}>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Truck" error={form.errors.truck_id}>
                            <Select required value={form.data.truck_id} onChange={(e) => form.setData('truck_id', e.target.value)}>
                                <option value="">Select truck…</option>
                                {trucks.map((t) => (
                                    <option key={t.id} value={t.id}>
                                        {t.plate}
                                        {t.capacity_kg ? ` (${t.capacity_kg.toLocaleString()} kg)` : ''}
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
                        <Field label="Client" error={form.errors.client_id}>
                            <Select required value={form.data.client_id} onChange={(e) => form.setData('client_id', e.target.value)}>
                                <option value="">Select client…</option>
                                {clients.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.name}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <Field label="Agreed fee (KES)" error={form.errors.agreed_fee}>
                            <div className="relative">
                                <Banknote className="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                <Input
                                    required
                                    type="number"
                                    min={1}
                                    step="0.01"
                                    className="pl-10"
                                    value={form.data.agreed_fee}
                                    onChange={(e) => form.setData('agreed_fee', e.target.value)}
                                />
                            </div>
                        </Field>
                    </div>
                </Card>

                <div className="flex gap-3 lg:col-span-2">
                    <Button type="submit" disabled={form.processing || missing}>
                        <Plus className="h-4 w-4" /> Create trip
                    </Button>
                    <Link href="/trips">
                        <Button type="button" variant="ghost">
                            Cancel
                        </Button>
                    </Link>
                </div>
            </form>
        </FleetLayout>
    );
}

CreateTrip.layout = {
    breadcrumbs: [
        { title: 'Fleet', href: '/trips' },
        { title: 'New trip', href: '/trips' },
    ],
};
