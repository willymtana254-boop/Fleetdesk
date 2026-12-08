import Directory from '@/fleet/directory';
import { Avatar } from '@/fleet/ui';
import { BadgeCheck } from 'lucide-react';

interface BrokerRow {
    id: number;
    name: string;
    company: string | null;
    phone: string;
    email: string;
    loads_count: number;
}

export default function Brokers({ items }: { items: BrokerRow[] }) {
    return (
        <Directory<BrokerRow>
            title="Brokers"
            subtitle="Verified brokers and farmers who can post return loads. Creating the account is the verification."
            icon={BadgeCheck}
            baseUrl="/brokers"
            items={items}
            emptyText="No brokers yet"
            fields={[
                { name: 'name', label: 'Contact name', required: true },
                { name: 'company', label: 'Company / farm', placeholder: 'Rift Grain Ltd' },
                { name: 'phone', label: 'Phone', required: true, placeholder: '0712 345 678' },
                { name: 'email', label: 'Login email', type: 'email', required: true },
                { name: 'password', label: 'Starting password', type: 'password', required: true, placeholder: 'min. 8 characters' },
            ]}
            columns={[
                {
                    head: 'Broker',
                    cell: (r) => (
                        <span className="flex items-center gap-3">
                            <Avatar name={r.company || r.name} />
                            <span>
                                <span className="flex items-center gap-1.5 font-semibold">
                                    {r.company || r.name}
                                    <BadgeCheck className="h-4 w-4 text-sky-500" />
                                </span>
                                {r.company && <span className="block text-xs text-slate-500">{r.name}</span>}
                            </span>
                        </span>
                    ),
                },
                { head: 'Phone', cell: (r) => r.phone },
                { head: 'Login', cell: (r) => r.email },
                { head: 'Loads posted', cell: (r) => <span className="font-semibold">{r.loads_count}</span> },
            ]}
        />
    );
}

Brokers.layout = {
    breadcrumbs: [
        { title: 'Fleet', href: '/trips' },
        { title: 'Brokers', href: '/brokers' },
    ],
};
