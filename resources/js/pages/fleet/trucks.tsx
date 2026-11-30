import Directory from '@/fleet/directory';
import { Truck } from 'lucide-react';

interface TruckRow {
    id: number;
    plate: string;
    make: string | null;
    capacity_kg: number | null;
    trips_count: number;
}

export default function Trucks({ items }: { items: TruckRow[] }) {
    return (
        <Directory<TruckRow>
            title="Trucks"
            subtitle="Your fleet: plates, models and capacity"
            icon={Truck}
            baseUrl="/trucks"
            items={items}
            emptyText="No trucks yet"
            fields={[
                { name: 'plate', label: 'Plate', required: true, placeholder: 'KDG 123A' },
                { name: 'make', label: 'Make / model', placeholder: 'Isuzu FRR' },
                { name: 'capacity_kg', label: 'Capacity (kg)', type: 'number' },
            ]}
            columns={[
                {
                    head: 'Plate',
                    cell: (r) => (
                        <span className="inline-flex items-center gap-2 rounded-lg border-2 border-slate-800 bg-amber-300 px-2.5 py-1 font-mono text-xs font-bold tracking-wider text-slate-900">
                            {r.plate}
                        </span>
                    ),
                },
                { head: 'Make', cell: (r) => r.make ?? '—' },
                { head: 'Capacity', cell: (r) => (r.capacity_kg ? `${r.capacity_kg.toLocaleString()} kg` : '—') },
                { head: 'Trips', cell: (r) => <span className="font-semibold">{r.trips_count}</span> },
            ]}
        />
    );
}

Trucks.layout = {
    breadcrumbs: [
        { title: 'Fleet', href: '/trips' },
        { title: 'Trucks', href: '/trips' },
    ],
};
