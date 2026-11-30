import Directory from '@/fleet/directory';
import { Avatar } from '@/fleet/ui';
import { Building2 } from 'lucide-react';

interface ClientRow {
    id: number;
    name: string;
    phone: string;
    email: string | null;
    trips_count: number;
}

export default function Clients({ items }: { items: ClientRow[] }) {
    return (
        <Directory<ClientRow>
            title="Clients"
            subtitle="Who you haul for, and where to send payment prompts"
            icon={Building2}
            baseUrl="/clients"
            items={items}
            emptyText="No clients yet"
            fields={[
                { name: 'name', label: 'Name', required: true },
                { name: 'phone', label: 'Phone (M-Pesa)', required: true, placeholder: '0712 345 678' },
                { name: 'email', label: 'Email', type: 'email' },
            ]}
            columns={[
                {
                    head: 'Client',
                    cell: (r) => (
                        <span className="flex items-center gap-3">
                            <Avatar name={r.name} />
                            <span className="font-semibold">{r.name}</span>
                        </span>
                    ),
                },
                { head: 'Phone', cell: (r) => r.phone },
                { head: 'Email', cell: (r) => r.email ?? '—' },
                { head: 'Trips', cell: (r) => <span className="font-semibold">{r.trips_count}</span> },
            ]}
        />
    );
}

Clients.layout = {
    breadcrumbs: [
        { title: 'Fleet', href: '/trips' },
        { title: 'Clients', href: '/trips' },
    ],
};
