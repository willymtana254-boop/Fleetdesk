import Directory from '@/fleet/directory';
import { Avatar } from '@/fleet/ui';
import { Users } from 'lucide-react';

interface DriverRow {
    id: number;
    name: string;
    phone: string | null;
}

export default function Drivers({ items }: { items: DriverRow[] }) {
    return (
        <Directory<DriverRow>
            title="Drivers"
            subtitle="Phone numbers double as the WhatsApp ID and M-Pesa number"
            icon={Users}
            baseUrl="/drivers"
            items={items}
            emptyText="No drivers yet"
            fields={[
                { name: 'name', label: 'Full name', required: true },
                { name: 'phone', label: 'Phone (WhatsApp + M-Pesa)', required: true, placeholder: '0712 345 678' },
            ]}
            columns={[
                {
                    head: 'Driver',
                    cell: (r) => (
                        <span className="flex items-center gap-3">
                            <Avatar name={r.name} />
                            <span className="font-semibold">{r.name}</span>
                        </span>
                    ),
                },
                { head: 'Phone', cell: (r) => r.phone ?? '—' },
            ]}
        />
    );
}

Drivers.layout = {
    breadcrumbs: [
        { title: 'Fleet', href: '/trips' },
        { title: 'Drivers', href: '/trips' },
    ],
};
